<?php
declare(strict_types=1);
define('CRM_API', true);
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../admin_service.php';
require_login();
$action = input($_GET, 'action', 'list'); $name = input($_GET, 'module', 'donhang');
try {
    if (in_array($action, ['list', 'detail', 'form', 'options', 'dashboard', 'logs'], true) && $_SERVER['REQUEST_METHOD'] !== 'GET') { throw new HttpError('Chỉ hỗ trợ GET.', 405); }
    switch ($action) {
        case 'list': json_response(true, 'Danh sách.', admin_list($name, $_GET));
        case 'detail':
        case 'form':
            authorized($name === 'donhang' ? 'orders.read' : 'manage'); $module = admin_module($name);
            $id = positive_int(input($_GET, 'id')); if (!$id) { authorized('manage'); }
            $record = $id ? find_record($module, $id) : null;
            if ($id && !$record) { throw new HttpError('Bản ghi không tồn tại.', 404); }
            $options = [];
            foreach ($module['fields'] as $key => $field) { if (isset($field['source'])) { $options[$key] = admin_options($field['source'], '', (int) ($record[$key] ?? 0)); } }
            $result = ['fields' => $module['fields'], 'record' => $record, 'version' => $record ? record_version($module, $record) : '', 'options' => $options];
            if ($name === 'khachhang' && $record) {
                $orders = db()->prepare('SELECT id,ma_don,ten_san_pham_snapshot,so_luong,tong_tien,trang_thai,ngay_dat FROM don_hang WHERE id_khach_hang=? ORDER BY id DESC LIMIT 50'); $orders->execute([$id]); $result['orders'] = $orders->fetchAll();
                $kpiStmt = db()->prepare('SELECT COUNT(*) AS total_orders,
                    COALESCE(SUM(CASE WHEN trang_thai = "hoan_thanh" THEN tong_tien ELSE 0 END), 0) AS total_spent,
                    COALESCE(SUM(CASE WHEN trang_thai = "hoan_thanh" THEN 1 ELSE 0 END), 0) AS completed_orders,
                    COALESCE(SUM(CASE WHEN trang_thai = "da_huy" THEN 1 ELSE 0 END), 0) AS cancelled_orders,
                    MAX(ngay_dat) AS last_order_date
                    FROM don_hang WHERE id_khach_hang = ?');
                $kpiStmt->execute([$id]);
                $result['kpi'] = $kpiStmt->fetch();
                $result['tier_info'] = customer_tier_info((float) ($record['tong_chi_tieu'] ?? 0));
                $addrStmt = db()->prepare('SELECT id, ten_nguoi_nhan, so_dien_thoai, dia_chi, nhan_dia_chi, is_default, ngay_tao FROM so_dia_chi_khach_hang WHERE id_khach_hang = ? ORDER BY is_default DESC, id DESC');
                $addrStmt->execute([$id]);
                $result['addresses'] = $addrStmt->fetchAll();
            }
            json_response(true, 'Thông tin bản ghi.', $result);
        case 'options':
            authorized('orders.read'); json_response(true, 'Lựa chọn.', ['items' => admin_options(input($_GET, 'source'), input($_GET, 'q'), positive_int(input($_GET, 'selected')) ?? 0)]);
        case 'save': json_response(true, 'Đã lưu thông tin.', ['id' => admin_save($name, request_post())]);
        case 'delete': case 'status': admin_batch($name, $action, request_post()); json_response(true, 'Đã cập nhật các bản ghi đã chọn.');
        case 'dashboard': json_response(true, 'Thống kê.', dashboard_data($_GET));
        case 'duplicate':
            authorized('manage'); $data = request_post();
            $query = db()->prepare('SELECT COUNT(*) FROM khach_hang WHERE (email=? OR so_dien_thoai=?) AND id<>?'); $query->execute([input($data, 'email'), normalize_phone(input($data, 'so_dien_thoai')), positive_int(input($data, 'id')) ?? 0]);
            json_response(true, 'Đã kiểm tra.', ['exists' => (bool) $query->fetchColumn()]);
        case 'password':
            authorized('password'); $data = request_post();
            $old = is_string($data['old_password'] ?? null) ? $data['old_password'] : ''; $new = is_string($data['new_password'] ?? null) ? $data['new_password'] : '';
            $query = db()->prepare('SELECT mat_khau FROM tai_khoan WHERE id=?'); $query->execute([$_SESSION['user']['id']]);
            if (!password_verify($old, (string) $query->fetchColumn())) { throw new HttpError('Mật khẩu hiện tại không đúng.'); }
            if (strlen($new) < 12 || strlen($new) > 72 || $new !== ($data['confirm_password'] ?? '')) { throw new HttpError('Mật khẩu mới 12–72 byte và xác nhận phải trùng.'); }
            $hash = password_hash($new, PASSWORD_DEFAULT); db()->prepare('UPDATE tai_khoan SET mat_khau=? WHERE id=?')->execute([$hash, $_SESSION['user']['id']]);
            session_regenerate_id(true); $_SESSION['auth_fingerprint'] = hash('sha256', $hash); audit_event('password_changed');
            json_response(true, 'Đã đổi mật khẩu. Các phiên đăng nhập cũ sẽ hết hiệu lực.');
        case 'logs':
            authorized('manage'); $files = glob(private_storage('logs') . '/*.jsonl') ?: []; rsort($files); $lines = [];
            foreach (array_slice($files, 0, 7) as $file) {
                $handle = fopen($file, 'rb'); fseek($handle, max(0, filesize($file) - 262144)); if (ftell($handle) > 0) { fgets($handle); }
                $contents = stream_get_contents($handle); fclose($handle);
                $lines = array_merge($lines, array_reverse(array_filter(explode("\n", $contents)))); if (count($lines) >= 100) { break; }
            }
            json_response(true, '100 dòng nhật ký gần nhất trong tối đa 7 ngày có file.', ['lines' => array_slice($lines, 0, 100)]);
        case 'csv':
            authorized('manage'); $data = request_post(); $result = admin_list($name, $data, true); $columns = $result['columns'];
            header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="' . $name . '-' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'wb'); fwrite($out, "\xEF\xBB\xBF"); fputcsv($out, array_merge(['ID'], array_values($columns)));
            foreach ($result['items'] as $row) {
                $values = [(string) $row['id']]; foreach ($columns as $key => $_) { $value = (string) ($row[$key] ?? ''); $values[] = preg_match('/\A[\s]*[=+@\-]/u', $value) || preg_match('/\A[\t\r\n]/', $value) ? "'" . $value : $value; } fputcsv($out, $values);
            }
            fclose($out); audit_event('csv_export', ['module' => $name]); exit;
        case 'backup':
            authorized('manage'); request_post(); require_once __DIR__ . '/backup_lib.php'; $sql = export_database(db()); audit_event('database_backup');
            header('Content-Type: application/sql; charset=UTF-8'); header('Content-Disposition: attachment; filename="crm-backup-' . date('Ymd-His') . '.sql"'); echo $sql; exit;
        case 'upload':
            authorized('manage'); $data = request_post(); $id = positive_int(input($data, 'id')); if (!$id) { throw new HttpError('Lưu sản phẩm trước khi tải ảnh.'); }
            $file = $_FILES['image'] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) { throw new HttpError('Ảnh tối đa 2 MB; tải lên chưa thành công.'); }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']); $size = getimagesize($file['tmp_name']);
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !$size || $size[0] > 4096 || $size[1] > 4096 || $size[0] * $size[1] > 12000000) { throw new HttpError('Chỉ nhận JPEG/PNG/WebP tối đa 4096px và 12MP.'); }
            $image = imagecreatefromstring(file_get_contents($file['tmp_name'])); if (!$image) { throw new HttpError('Không giải mã được ảnh.'); }
            $folder = __DIR__ . '/../../uploads/products'; if (!is_dir($folder)) { mkdir($folder, 0755, true); }
            $filename = bin2hex(random_bytes(16)) . '.png'; $path = $folder . '/' . $filename;
            if (!imagepng($image, $path)) { imagedestroy($image); throw new HttpError('Không lưu được ảnh.', 503); } imagedestroy($image);
            db()->beginTransaction();
            try {
                lock_admin_record(admin_module('sanpham'), $id, input($data, 'version'));
                db()->prepare('UPDATE san_pham SET hinh_anh=? WHERE id=?')->execute(['uploads/products/' . $filename, $id]); db()->commit();
            } catch (Throwable $error) { if (db()->inTransaction()) { db()->rollBack(); } unlink($path); throw $error; }
            audit_event('product_image', ['id' => $id]); json_response(true, 'Đã lưu ảnh.', ['path' => 'uploads/products/' . $filename]);
        default: throw new HttpError('Endpoint không tồn tại.', 404);
    }
} catch (PDOException $error) {
    $code = (int) ($error->errorInfo[1] ?? 0);
    if ($code === 1062) { throw new HttpError('Email, số điện thoại hoặc tên nhóm đã tồn tại.', 409); }
    if (in_array($code, [1451, 1452], true)) { throw new HttpError('Bản ghi đang được sử dụng hoặc dữ liệu liên quan đã thay đổi.', 409); }
    throw $error;
} catch (DomainException $error) { throw new HttpError($error->getMessage(), 409); }
