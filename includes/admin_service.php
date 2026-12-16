<?php
declare(strict_types=1);
require_once __DIR__ . '/crud.php';
require_once __DIR__ . '/commerce.php';

function admin_module(string $name): array
{
    if (!in_array($name, ['khachhang', 'nhomkh', 'sanpham', 'donhang'], true)) { throw new HttpError('Module không tồn tại.', 404); }
    if ($name === 'khachhang') {
        return require __DIR__ . '/../config/khachhang.php';
    }
    return require __DIR__ . '/../' . $name . '/index.php';
}

function admin_list(string $name, array $input, bool $export = false): array
{
    $module = admin_module($name); authorized($name === 'donhang' ? 'orders.read' : 'manage');
    $where = []; $params = [];
    $q = input($input, 'q');
    if ($q !== '') {
        $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
        if ($name === 'khachhang') { $where[] = "(t.ho_ten LIKE ? ESCAPE '!' OR t.email LIKE ? ESCAPE '!' OR t.so_dien_thoai LIKE ? ESCAPE '!')"; $params = [$term, $term, $term]; }
        elseif ($name === 'donhang') { $where[] = "(t.ma_don LIKE ? ESCAPE '!' OR k.ho_ten LIKE ? ESCAPE '!')"; $params = [$term, $term]; }
        else { $where[] = 't.`' . $module['name'] . "` LIKE ? ESCAPE '!'"; $params[] = $term; }
    }
    if ($name === 'khachhang') {
        if (input($input, 'group') !== '') { $where[] = 't.id_nhom=?'; $params[] = positive_int(input($input, 'group')) ?? 0; }
        if (input($input, 'status') !== '') { $where[] = 't.trang_thai=?'; $params[] = input($input, 'status'); }
        if (input($input, 'tier') !== '') { $where[] = 't.hang_thanh_vien=?'; $params[] = input($input, 'tier'); }
        if (input($input, 'from') !== '') {
            if (!valid_date(input($input, 'from'))) { throw new HttpError('Ngày bắt đầu không hợp lệ.'); }
            $where[] = 't.ngay_tao >= ?'; $params[] = input($input, 'from') . ' 00:00:00';
        }
        if (input($input, 'to') !== '') {
            if (!valid_date(input($input, 'to'))) { throw new HttpError('Ngày kết thúc không hợp lệ.'); }
            $where[] = 't.ngay_tao <= ?'; $params[] = input($input, 'to') . ' 23:59:59';
        }
    }
    if ($name === 'donhang') {
        if (input($input, 'status') !== '') { $where[] = 't.trang_thai=?'; $params[] = input($input, 'status'); }
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            if (input($input, $key) !== '') {
                if (!valid_date(input($input, $key))) { throw new HttpError('Ngày lọc không hợp lệ.'); }
                $where[] = "t.ngay_dat {$operator} ?"; $params[] = input($input, $key);
            }
        }
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $base = $module['select'] . $whereSql;
    $count = db()->prepare('SELECT COUNT(*) FROM (' . $base . ') filtered'); $count->execute($params); $total = (int) $count->fetchColumn();
    $allowed = array_merge(['id'], array_keys($module['columns'])); $sort = input($input, 'sort', 'id');
    if (!in_array($sort, $allowed, true)) { $sort = 'id'; }
    $direction = input($input, 'direction', 'desc') === 'asc' ? 'ASC' : 'DESC';
    $size = (int) input($input, 'size', '10'); if (!in_array($size, [10, 25, 50], true)) { $size = 10; }
    $page = min(positive_int(input($input, 'p')) ?? 1, max(1, (int) ceil($total / $size)));
    if ($export && $total > 50000) { throw new HttpError('Hãy lọc còn tối đa 50.000 dòng trước khi xuất.'); }
    $query = db()->prepare($base . " ORDER BY `{$sort}` {$direction}" . ($sort !== 'id' ? ', t.id DESC' : '') . ($export ? '' : ' LIMIT ' . $size . ' OFFSET ' . (($page - 1) * $size)));
    $query->execute($params); $rows = $query->fetchAll();
    foreach ($rows as &$row) { $row['version'] = record_version($module, $row); } unset($row);
    return ['items' => $rows, 'columns' => $module['columns'], 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / $size))];
}

function admin_options(string $source, string $search = '', int $selected = 0): array
{
    $sources = ['groups' => ['nhom_khach_hang', 'ten_nhom'], 'customers' => ['khach_hang', 'ho_ten'], 'products' => ['san_pham', 'ten_san_pham']];
    if (!isset($sources[$source])) { throw new HttpError('Danh mục không hợp lệ.'); }
    [$table, $label] = $sources[$source];
    $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
    $query = db()->prepare("SELECT id, `{$label}` AS label" . ($source === 'products' ? ', gia' : '') . " FROM `{$table}` WHERE (`{$label}` LIKE ? ESCAPE '!' OR id=?) ORDER BY (id=?) DESC, `{$label}` LIMIT 30");
    $query->execute([$term, $selected, $selected]); $items = $query->fetchAll();
    if ($source === 'products') { foreach ($items as &$item) { $item['quote'] = signed_value(['product', (string) $item['id'], (string) $item['gia']]); } unset($item); }
    return $items;
}

function transition_order(array $row, string $target): array
{
    $allowed = ['cho_xac_nhan' => ['dang_xu_ly', 'da_huy'], 'dang_xu_ly' => ['hoan_thanh', 'da_huy'], 'hoan_thanh' => [], 'da_huy' => []];
    if ($target === $row['trang_thai']) { return []; }
    if (!in_array($target, $allowed[$row['trang_thai']] ?? [], true)) { throw new HttpError('Chuyển trạng thái không hợp lệ hoặc đơn đã kết thúc.', 409); }
    $column = ['dang_xu_ly' => 'giao_luc', 'hoan_thanh' => 'hoan_thanh_luc', 'da_huy' => 'huy_luc'][$target];
    return ['trang_thai' => $target, $column => date('Y-m-d H:i:s')];
}

function lock_admin_record(array $module, int $id, string $version): array
{
    $query = db()->prepare('SELECT * FROM `' . $module['table'] . '` WHERE id=? FOR UPDATE'); $query->execute([$id]); $row = $query->fetch();
    if (!$row) { throw new HttpError('Bản ghi đã bị xóa.', 404); }
    if (!hash_equals(record_version($module, $row), $version)) { throw new HttpError('Bản ghi đã thay đổi. Hãy tải lại trước khi lưu.', 409); }
    return $row;
}

function write_admin_values(string $table, array $values, ?int $id): int
{
    $columns = array_keys($values);
    if ($id) {
        $sql = "UPDATE `{$table}` SET " . implode(',', array_map(static fn($column) => "`{$column}`=?", $columns)) . ' WHERE id=?';
        $parameters = array_merge(array_values($values), [$id]);
    } else {
        $sql = "INSERT INTO `{$table}` (`" . implode('`,`', $columns) . '`) VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')';
        $parameters = array_values($values);
    }
    db()->prepare($sql)->execute($parameters);
    return $id ?? (int) db()->lastInsertId();
}

function validated_admin_values(string $name, array $data): array
{
    $module = admin_module($name); $values = []; $errors = [];
    foreach ($module['fields'] as $key => $field) {
        $value = input($data, $key); $values[$key] = $value;
        if ($value === '' && !empty($field['required'])) { $errors[$key] = 'Trường bắt buộc.'; continue; }
        if (isset($field['max']) && text_length($value) > $field['max']) { $errors[$key] = 'Vượt độ dài cho phép.'; }
        if ($field['type'] === 'select' && isset($field['options']) && !array_key_exists($value, $field['options'])) { $errors[$key] = 'Lựa chọn không hợp lệ.'; }
        if ($field['type'] === 'date' && $value !== '' && (!valid_date($value) || $value > date('Y-m-d'))) { $errors[$key] = 'Ngày không hợp lệ.'; }
        if (isset($field['source'])) {
            $tables = ['groups' => 'nhom_khach_hang', 'customers' => 'khach_hang', 'products' => 'san_pham'];
            $query = db()->prepare('SELECT id FROM `' . $tables[$field['source']] . '` WHERE id=?'); $query->execute([positive_int($value) ?? 0]);
            if (!$query->fetchColumn()) { $errors[$key] = 'Bản ghi liên quan không tồn tại.'; }
        }
    }
    if ($name === 'khachhang') {
        $customer = customer_values($data); $values = array_merge($values, $customer);
    }
    if ($name === 'sanpham' && (($price = money_cents($values['gia'])) === null || $price < 1 || $price > 99999999999)) { $errors['gia'] = 'Giá phải từ 0,01 đến 999.999.999,99.'; }
    if ($name === 'donhang' && (positive_int($values['so_luong']) === null || (int) $values['so_luong'] > 100000)) { $errors['so_luong'] = 'Số lượng từ 1–100.000.'; }
    if ($errors) { throw new HttpError('Dữ liệu chưa hợp lệ.', 422, ['errors' => $errors]); }
    return $values;
}

function admin_save(string $name, array $data): int
{
    $id = positive_int(input($data, 'id')); $module = admin_module($name);
    authorized($name === 'donhang' && $id ? 'orders.update' : 'manage');
    $values = validated_admin_values($name, $data);
    db()->beginTransaction();
    try {
        $old = $id ? lock_admin_record($module, $id, input($data, 'version')) : null;
        if ($name === 'donhang') {
            if ($old && in_array($old['trang_thai'], ['hoan_thanh', 'da_huy'], true)) { throw new HttpError('Đơn đã kết thúc, không thể sửa.', 409); }
            $target = $values['trang_thai']; unset($values['trang_thai']);
            $reprice = !$old || (int) $old['id_san_pham'] !== (int) $values['id_san_pham'] || (int) $old['so_luong'] !== (int) $values['so_luong'];
            if ($reprice) {
                $query = db()->prepare('SELECT id,gia,ten_san_pham FROM san_pham WHERE id=? FOR UPDATE'); $query->execute([$values['id_san_pham']]); $product = $query->fetch();
                if (!$product || !hash_equals(signed_value(['product', (string) $product['id'], (string) $product['gia']]), input($data, 'price_quote'))) { throw new HttpError('Giá sản phẩm đã thay đổi. Hãy chọn lại và xác nhận giá mới.', 409); }
                $price = money_cents($product['gia']); $quantity = (int) $values['so_luong'];
                if ($price === null || $price > intdiv(999999999999999, $quantity)) { throw new HttpError('Tổng tiền vượt giới hạn.'); }
                $values['tong_tien'] = decimal_money($price * $quantity); $values['don_gia'] = $product['gia']; $values['ten_san_pham_snapshot'] = $product['ten_san_pham'];
            }
            if (!$old || (int) $old['id_khach_hang'] !== (int) $values['id_khach_hang']) {
                $query = db()->prepare('SELECT * FROM khach_hang WHERE id=? FOR UPDATE'); $query->execute([$values['id_khach_hang']]); $customer = $query->fetch();
                if (!$customer) { throw new HttpError('Khách hàng đã bị xóa.', 409); }
                foreach (['ho_ten', 'email', 'so_dien_thoai', 'dia_chi'] as $field) { $values[$field . '_snapshot'] = $customer[$field]; }
            }
            if (!$old) {
                if ($target !== 'cho_xac_nhan') { throw new HttpError('Đơn mới bắt đầu ở Chờ xử lý.'); }
                $values += ['ma_don' => bin2hex(random_bytes(16)), 'ma_dot_dat' => bin2hex(random_bytes(16)), 'dat_luc' => date('Y-m-d H:i:s'), 'trang_thai' => 'cho_xac_nhan'];
            } else { $values = array_merge($values, transition_order($old, $target)); }
        }
        $saved = write_admin_values($module['table'], $values, $id); db()->commit();
        audit_event($id ? 'update' : 'create', ['module' => $name, 'id' => $saved]); return $saved;
    } catch (Throwable $error) { if (db()->inTransaction()) { db()->rollBack(); } throw $error; }
}

function admin_batch(string $name, string $operation, array $data): void
{
    $module = admin_module($name);
    $rows = $data['rows'] ?? [];
    if (!is_array($rows) || count($rows) < 1 || count($rows) > 50) { throw new HttpError('Chọn từ 1–50 bản ghi.'); }
    authorized($name === 'donhang' && $operation === 'status' && count($rows) === 1 ? 'orders.update' : 'manage');
    usort($rows, static fn($a, $b) => (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
    db()->beginTransaction();
    try {
        foreach ($rows as $input) {
            if (!is_array($input)) { throw new HttpError('Danh sách không hợp lệ.'); }
            $id = positive_int((string) ($input['id'] ?? ''));
            if (!$id) { throw new HttpError('Mã bản ghi không hợp lệ.'); }
            $record = lock_admin_record($module, $id, (string) ($input['version'] ?? ''));
            if ($operation === 'delete') {
                if ($name === 'nhomkh' && !empty($record['is_default'])) { throw new HttpError('Không xóa nhóm mặc định dành cho khách đăng ký.', 409); }
                delete_record($module, $id);
            } elseif ($operation === 'status' && $name === 'donhang') {
                $targetStatus = input($data, 'status');
                $values = transition_order($record, $targetStatus);
                if ($values) {
                    write_admin_values($module['table'], $values, $id);
                    if ($targetStatus === 'hoan_thanh' || $record['trang_thai'] === 'hoan_thanh') {
                        customer_refresh_tier((int) $record['id_khach_hang']);
                    }
                }
            } elseif ($operation === 'status' && $name === 'khachhang') {
                $newStatus = input($data, 'status');
                if (!in_array($newStatus, ['hoat_dong', 'bi_khoa'], true)) {
                    throw new HttpError('Trạng thái khách hàng chỉ có thể là Hoạt động hoặc Bị khóa.', 422);
                }
                if ($record['trang_thai'] === 'da_xoa') {
                    throw new HttpError('Khách hàng đã ẩn danh/xóa dữ liệu, không thể đổi trạng thái.', 409);
                }
                write_admin_values($module['table'], ['trang_thai' => $newStatus], $id);
                audit_event('customer_status_changed', ['id' => $id, 'status' => $newStatus]);
            } else { throw new HttpError('Thao tác không hợp lệ.'); }
        }
        db()->commit(); audit_event('batch_' . $operation, ['module' => $name, 'ids' => array_column($rows, 'id')]);
    } catch (Throwable $error) { if (db()->inTransaction()) { db()->rollBack(); } throw $error; }
}

function dashboard_data(array $input): array
{
    authorized('manage');
    $from = input($input, 'from', date('Y-01-01')); $to = input($input, 'to', date('Y-m-d'));
    if (!valid_date($from) || !valid_date($to) || $from > $to || (strtotime($to) - strtotime($from)) > 366 * 86400 * 3) { throw new HttpError('Khoảng ngày không hợp lệ (tối đa 3 năm).'); }
    $end = date('Y-m-d', strtotime($to . ' +1 day'));
    $revenue = db()->prepare("SELECT DATE_FORMAT(hoan_thanh_luc,'%Y-%m') AS label, SUM(tong_tien) AS value FROM don_hang WHERE trang_thai='hoan_thanh' AND hoan_thanh_luc>=? AND hoan_thanh_luc<? GROUP BY label ORDER BY label"); $revenue->execute([$from, $end]);
    $status = db()->prepare('SELECT trang_thai AS label,COUNT(*) AS value FROM don_hang WHERE ngay_dat>=? AND ngay_dat<=? GROUP BY trang_thai'); $status->execute([$from, $to]);
    $groups = db()->prepare('SELECT n.id,n.ten_nhom AS label,COUNT(k.id) AS value FROM nhom_khach_hang n LEFT JOIN khach_hang k ON k.id_nhom=n.id AND k.ngay_tao>=? AND k.ngay_tao<? GROUP BY n.id,n.ten_nhom ORDER BY n.id'); $groups->execute([$from, $end]);

    // Giai đoạn 3: Phân bố Hạng thành viên (Tier Distribution)
    $tiers = db()->query("SELECT hang_thanh_vien AS label, COUNT(*) AS value FROM khach_hang WHERE trang_thai <> 'da_xoa' GROUP BY hang_thanh_vien ORDER BY FIELD(hang_thanh_vien, 'dong', 'bac', 'vang', 'vip')")->fetchAll();

    // Giai đoạn 3: Tỷ lệ trạng thái khách hàng (Hoạt động, Bị khóa, Đã xóa)
    $customerStatuses = db()->query("SELECT trang_thai AS label, COUNT(*) AS value FROM khach_hang GROUP BY trang_thai ORDER BY FIELD(trang_thai, 'hoat_dong', 'bi_khoa', 'da_xoa')")->fetchAll();

    // Giai đoạn 3: Top 5 khách hàng VIP có tổng chi tiêu cao nhất
    $topCustomers = db()->query("SELECT k.id, k.ho_ten, k.email, k.so_dien_thoai, k.hang_thanh_vien, k.tong_chi_tieu,
        (SELECT COUNT(*) FROM don_hang d WHERE d.id_khach_hang = k.id AND d.trang_thai = 'hoan_thanh') AS completed_orders,
        (SELECT MAX(ngay_dat) FROM don_hang d WHERE d.id_khach_hang = k.id) AS last_order_date
        FROM khach_hang k
        WHERE k.trang_thai <> 'da_xoa'
        ORDER BY k.tong_chi_tieu DESC, k.id ASC
        LIMIT 5")->fetchAll();

    // Tăng trưởng khách hàng theo tháng
    $customerGrowth = db()->prepare("SELECT DATE_FORMAT(ngay_tao, '%Y-%m') AS label, COUNT(*) AS value FROM khach_hang WHERE ngay_tao >= ? AND ngay_tao < ? GROUP BY label ORDER BY label");
    $customerGrowth->execute([$from, $end]);

    $summary = db()->query("SELECT
        (SELECT COUNT(*) FROM khach_hang) AS customers,
        (SELECT COUNT(*) FROM khach_hang WHERE trang_thai = 'hoat_dong') AS active_customers,
        (SELECT COUNT(*) FROM khach_hang WHERE hang_thanh_vien IN ('vang', 'vip')) AS vip_customers,
        (SELECT COUNT(*) FROM don_hang) AS orders,
        (SELECT COALESCE(SUM(tong_tien),0) FROM don_hang WHERE trang_thai='hoan_thanh') AS revenue,
        (SELECT COUNT(*) FROM don_hang WHERE trang_thai='hoan_thanh') AS completed_orders,
        (SELECT COUNT(*) FROM san_pham) AS products")->fetch();

    $completedCount = (int) ($summary['completed_orders'] ?? 0);
    $totalRev = (float) ($summary['revenue'] ?? 0);
    $summary['avg_order_value'] = $completedCount > 0 ? decimal_money((int) round(($totalRev * 100) / $completedCount)) : '0.00';

    return [
        'summary' => $summary,
        'revenue' => $revenue->fetchAll(),
        'statuses' => $status->fetchAll(),
        'groups' => $groups->fetchAll(),
        'tiers' => $tiers,
        'customer_statuses' => $customerStatuses,
        'top_customers' => $topCustomers,
        'customer_growth' => $customerGrowth->fetchAll(),
        'from' => $from,
        'to' => $to
    ];
}
