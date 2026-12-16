<?php
declare(strict_types=1);
define('CRM_API', true);
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../commerce.php';
$action = input($_GET, 'action', 'products');
$read = ['products', 'product', 'cart', 'captcha', 'customer-profile', 'customer-orders', 'customer-addresses', 'verify-email'];
if (in_array($action, $read, true) && $_SERVER['REQUEST_METHOD'] !== 'GET') { throw new HttpError('Chỉ hỗ trợ GET.', 405); }

switch ($action) {
    case 'products': json_response(true, 'Danh sách sản phẩm.', product_list($_GET));
    case 'product':
        $query = db()->prepare('SELECT id,ten_san_pham,gia,mo_ta,hinh_anh FROM san_pham WHERE id=?'); $query->execute([positive_int(input($_GET, 'id')) ?? 0]);
        $product = $query->fetch(); if (!$product) { throw new HttpError('Không tìm thấy sản phẩm.', 404); }
        json_response(true, 'Chi tiết sản phẩm.', ['product' => $product]);
    case 'cart':
        $_SESSION['checkout_key'] ??= bin2hex(random_bytes(16));
        $_SESSION['cart_quote_expires'] = time() + 900;
        $quote = cart_quote();
        $customer = current_customer();
        json_response(true, 'Giỏ hàng.', array_merge($quote, ['checkout_key' => $_SESSION['checkout_key'], 'customer' => $customer]));
    case 'cart-sync': json_response(true, 'Đã xác thực bản nháp giỏ.', cart_sync(request_post()));
    case 'cart-update': json_response(true, 'Đã cập nhật giỏ.', cart_action(request_post()));
    case 'checkout':
        $data = request_post(); throttle('checkout', 20, 300);
        json_response(true, 'Đặt hàng thành công. Hãy lưu mã tra cứu.', checkout($data), 201);
    case 'lookup': json_response(true, 'Kết quả tra cứu.', lookup_orders(request_post()));
    case 'register':
        $data = request_post(); throttle('register', 10, 300);
        $values = customer_values($data);
        $password = is_string($data['mat_khau'] ?? null) ? $data['mat_khau'] : '';
        $confirm = is_string($data['mat_khau_xac_nhan'] ?? null) ? $data['mat_khau_xac_nhan'] : '';
        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new HttpError('Mật khẩu thành viên từ 8 đến 72 ký tự.', 422, ['errors' => ['mat_khau' => 'Mật khẩu từ 8 đến 72 ký tự.']]);
        }
        if ($password !== $confirm) {
            throw new HttpError('Mật khẩu xác nhận không khớp.', 422, ['errors' => ['mat_khau_xac_nhan' => 'Xác nhận mật khẩu không khớp.']]);
        }
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $checkStmt = $pdo->prepare('SELECT id, email, so_dien_thoai, mat_khau FROM khach_hang WHERE (email = ? OR so_dien_thoai = ?) AND trang_thai <> "da_xoa" FOR UPDATE');
            $checkStmt->execute([$values['email'], $values['so_dien_thoai']]);
            $existing = $checkStmt->fetch();
            if ($existing) {
                if (!empty($existing['mat_khau'])) {
                    throw new HttpError('Email hoặc số điện thoại này đã được đăng ký tài khoản. Vui lòng đăng nhập.', 409);
                }
                // Khách hàng trước đây mua hàng ẩn danh (chưa có mật khẩu).
                // YÊU CẦU XÁC THỰC EMAIL: Không gộp tài khoản trực tiếp để chống chiếm đoạt lịch sử đơn khi chỉ biết email.
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $expires = date('Y-m-d H:i:s', time() + 900); // Hạn 15 phút

                // Vô hiệu hóa các mã xác thực cũ của email này
                $pdo->prepare('UPDATE xac_thuc_email SET da_dung = 1 WHERE email = ?')->execute([$values['email']]);

                $insToken = $pdo->prepare('INSERT INTO xac_thuc_email (id_khach_hang, email, token_hash, mat_khau_hash, ho_ten, so_dien_thoai, dia_chi, ngay_sinh, gioi_tinh, het_han) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $insToken->execute([
                    $existing['id'],
                    $values['email'],
                    $tokenHash,
                    $passwordHash,
                    $values['ho_ten'],
                    $values['so_dien_thoai'],
                    $values['dia_chi'],
                    $values['ngay_sinh'],
                    $values['gioi_tinh'],
                    $expires
                ]);
                $pdo->commit();

                audit_event('customer_anonymous_upgrade_token_issued', ['customer_id' => $existing['id'], 'email' => $values['email']]);

                $resData = ['requires_verification' => true];
                if (demo_mode()) {
                    $resData['verify_link'] = base_url('index.php?page=verify-email&token=' . $token);
                }
                json_response(true, 'Email này đã có lịch sử đơn hàng trước đây. Để bảo vệ dữ liệu cá nhân, vui lòng bấm vào liên kết xác thực để hoàn tất kích hoạt tài khoản và gộp đơn hàng.', $resData);
            } else {
                $group = $pdo->query('SELECT id FROM nhom_khach_hang WHERE is_default = 1 ORDER BY id LIMIT 1 FOR UPDATE')->fetchColumn();
                if (!$group) { throw new HttpError('Chưa cấu hình nhóm khách mới. Vui lòng liên hệ quản trị.', 503); }
                $inStmt = $pdo->prepare('INSERT INTO khach_hang (ho_ten, email, mat_khau, so_dien_thoai, dia_chi, ngay_sinh, gioi_tinh, id_nhom, trang_thai) VALUES (?,?,?,?,?,?,?,?, "hoat_dong")');
                $inStmt->execute([$values['ho_ten'], $values['email'], $passwordHash, $values['so_dien_thoai'], $values['dia_chi'], $values['ngay_sinh'], $values['gioi_tinh'], $group]);
                $customerId = (int) $pdo->lastInsertId();
                $pdo->commit();
            }
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $error;
        }

        audit_event('customer_registered', ['id' => $customerId]);
        attempt_customer_login($values['email'], $password);
        json_response(true, 'Đăng ký tài khoản thành viên thành công!', ['customer' => current_customer()], 201);

    case 'verify-email':
        $data = $_SERVER['REQUEST_METHOD'] === 'POST' ? request_post() : $_GET;
        $token = input($data, 'token');
        if (strlen($token) !== 64 || !ctype_xdigit($token)) {
            throw new HttpError('Mã token xác thực không hợp lệ.', 422);
        }
        $tokenHash = hash('sha256', $token);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, id_khach_hang, email, mat_khau_hash, ho_ten, so_dien_thoai, dia_chi, ngay_sinh, gioi_tinh, het_han, da_dung FROM xac_thuc_email WHERE token_hash = ? AND da_dung = 0 FOR UPDATE');
            $stmt->execute([$tokenHash]);
            $row = $stmt->fetch();
            if (!$row || strtotime($row['het_han']) < time()) {
                throw new HttpError('Liên kết xác thực đã hết hạn hoặc đã được sử dụng. Vui lòng đăng ký lại để nhận mã mới.', 409);
            }

            // Cập nhật tài khoản khách hàng: gán mật khẩu, cập nhật thông tin và kích hoạt trạng thái
            $upCust = $pdo->prepare('UPDATE khach_hang SET ho_ten = ?, mat_khau = ?, so_dien_thoai = ?, dia_chi = ?, ngay_sinh = ?, gioi_tinh = ?, trang_thai = "hoat_dong" WHERE id = ?');
            $upCust->execute([
                $row['ho_ten'],
                $row['mat_khau_hash'],
                $row['so_dien_thoai'],
                $row['dia_chi'],
                $row['ngay_sinh'],
                $row['gioi_tinh'],
                $row['id_khach_hang']
            ]);

            // Vô hiệu hóa toàn bộ token xác thực và token reset còn lại của email này
            $pdo->prepare('UPDATE xac_thuc_email SET da_dung = 1 WHERE email = ?')->execute([$row['email']]);
            $pdo->prepare('UPDATE dat_lai_mat_khau SET da_dung = 1 WHERE email = ?')->execute([$row['email']]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }

        audit_event('customer_anonymous_upgrade_verified', ['customer_id' => $row['id_khach_hang'], 'email' => $row['email']]);

        // Tạo phiên đăng nhập trực tiếp sau khi xác thực thành công
        session_regenerate_id(true);
        $_SESSION['customer_fingerprint'] = hash('sha256', (string) $row['mat_khau_hash']);
        $cQuery = db()->prepare('SELECT id, ho_ten, email, so_dien_thoai, dia_chi, ngay_sinh, gioi_tinh, id_nhom, trang_thai FROM khach_hang WHERE id = ?');
        $cQuery->execute([$row['id_khach_hang']]);
        $_SESSION['customer'] = $cQuery->fetch();
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        json_response(true, 'Xác thực email thành công! Tài khoản của bạn đã được kích hoạt và gộp lịch sử đơn hàng.', ['customer' => current_customer()]);

    case 'customer-login':
        $data = request_post();
        $ident = input($data, 'identifier');
        $pass = is_string($data['mat_khau'] ?? null) ? $data['mat_khau'] : '';
        if ($ident === '' || $pass === '') {
            throw new HttpError('Vui lòng nhập email/SĐT và mật khẩu.', 422);
        }
        check_login_limits($ident);
        $res = attempt_customer_login($ident, $pass);
        if (!$res['success']) {
            failed_login($ident);
            throw new HttpError($res['message'], 422);
        }
        json_response(true, 'Đăng nhập thành công!', ['customer' => $res['customer']]);

    case 'customer-logout':
        request_post();
        customer_logout();
        json_response(true, 'Đã đăng xuất tài khoản thành công.');

    case 'customer-profile':
        $cust = require_customer_login();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = request_post();
            $name = input($data, 'ho_ten');
            $phone = normalize_phone(input($data, 'so_dien_thoai'));
            $address = input($data, 'dia_chi');
            $birth = input($data, 'ngay_sinh') ?: null;
            $gender = input($data, 'gioi_tinh', 'Khác');

            $errors = [];
            if ($name === '' || !preg_match('/^[\p{L}\s\.\-\']{2,100}$/u', $name)) {
                $errors['ho_ten'] = 'Họ tên từ 2–100 ký tự chữ cái tiếng Việt.';
            }
            if (!preg_match('/\A0[0-9]{9,10}\z/', $phone)) {
                $errors['so_dien_thoai'] = 'Số điện thoại 10–11 số, bắt đầu bằng 0 hoặc +84.';
            }
            if ($birth && (!valid_date($birth) || $birth > date('Y-m-d') || $birth < '1900-01-01')) {
                $errors['ngay_sinh'] = 'Ngày sinh hợp lệ từ năm 1900 đến nay.';
            }
            if (!in_array($gender, ['Nam', 'Nữ', 'Khác'], true)) {
                $errors['gioi_tinh'] = 'Giới tính không hợp lệ.';
            }
            if ($errors) { throw new HttpError('Thông tin chưa hợp lệ.', 422, ['errors' => $errors]); }

            $dupStmt = db()->prepare('SELECT id FROM khach_hang WHERE so_dien_thoai = ? AND id <> ? AND trang_thai <> "da_xoa"');
            $dupStmt->execute([$phone, $cust['id']]);
            if ($dupStmt->fetch()) {
                throw new HttpError('Số điện thoại này đã được tài khoản khác sử dụng.', 409, ['errors' => ['so_dien_thoai' => 'Số điện thoại đã tồn tại.']]);
            }

            $update = db()->prepare('UPDATE khach_hang SET ho_ten = ?, so_dien_thoai = ?, dia_chi = ?, ngay_sinh = ?, gioi_tinh = ? WHERE id = ?');
            $update->execute([$name, $phone, $address, $birth, $gender, $cust['id']]);
            audit_event('customer_update_profile', ['id' => $cust['id']]);
            json_response(true, 'Cập nhật thông tin thành công!', ['customer' => current_customer()]);
        }
        json_response(true, 'Thông tin cá nhân.', ['customer' => $cust]);

    case 'customer-password':
        $cust = require_customer_login();
        $data = request_post();
        throttle('customer-password', 5, 300);
        $old = is_string($data['old_password'] ?? null) ? $data['old_password'] : '';
        $new = is_string($data['new_password'] ?? null) ? $data['new_password'] : '';
        $cfm = is_string($data['confirm_password'] ?? null) ? $data['confirm_password'] : '';

        $pStmt = db()->prepare('SELECT mat_khau FROM khach_hang WHERE id = ?');
        $pStmt->execute([$cust['id']]);
        $currentHash = (string) $pStmt->fetchColumn();
        if ($currentHash !== '' && !password_verify($old, $currentHash)) {
            throw new HttpError('Mật khẩu hiện tại không đúng.', 422, ['errors' => ['old_password' => 'Mật khẩu hiện tại không đúng.']]);
        }
        if (strlen($new) < 8 || strlen($new) > 72 || $new !== $cfm) {
            throw new HttpError('Mật khẩu mới từ 8–72 ký tự và xác nhận phải trùng khớp.', 422, ['errors' => ['new_password' => 'Mật khẩu mới từ 8–72 ký tự.']]);
        }
        $newHash = password_hash($new, PASSWORD_DEFAULT);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE khach_hang SET mat_khau = ? WHERE id = ?')->execute([$newHash, $cust['id']]);
            // Vô hiệu hóa toàn bộ token reset mật khẩu và token xác thực còn lại của email này
            $pdo->prepare('UPDATE dat_lai_mat_khau SET da_dung = 1 WHERE email = ?')->execute([$cust['email']]);
            $pdo->prepare('UPDATE xac_thuc_email SET da_dung = 1 WHERE email = ?')->execute([$cust['email']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }

        session_regenerate_id(true);
        // Cập nhật fingerprint phiên hiện tại; các phiên đăng nhập khác của tài khoản này sẽ tự động bị vô hiệu hóa
        $_SESSION['customer_fingerprint'] = hash('sha256', $newHash);
        audit_event('customer_change_password', ['id' => $cust['id']]);
        json_response(true, 'Đổi mật khẩu thành công! Các phiên đăng nhập trên thiết bị khác đã hết hiệu lực.');

    case 'customer-orders':
        $cust = require_customer_login();
        $orders = db()->prepare('SELECT id, ma_don, ma_dot_dat, ten_san_pham_snapshot, so_luong, don_gia, tong_tien, trang_thai, dat_luc, giao_luc, hoan_thanh_luc, huy_luc FROM don_hang WHERE id_khach_hang = ? ORDER BY id DESC LIMIT 50');
        $orders->execute([$cust['id']]);
        json_response(true, 'Lịch sử đơn hàng cá nhân.', ['orders' => $orders->fetchAll(), 'customer' => $cust]);

    case 'customer-cancel-order':
        $cust = require_customer_login();
        $data = request_post();
        $orderId = positive_int(input($data, 'order_id'));
        if (!$orderId) { throw new HttpError('Mã đơn không hợp lệ.', 404); }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare('SELECT id, trang_thai, ma_don FROM don_hang WHERE id = ? AND id_khach_hang = ? FOR UPDATE');
            $chk->execute([$orderId, $cust['id']]);
            $ord = $chk->fetch();
            if (!$ord) { throw new HttpError('Không tìm thấy đơn hàng của bạn.', 404); }
            if ($ord['trang_thai'] !== 'cho_xac_nhan') {
                throw new HttpError('Chỉ có thể hủy đơn khi đơn hàng đang ở trạng thái Chờ xử lý.', 409);
            }
            $pdo->prepare('UPDATE don_hang SET trang_thai = "da_huy", huy_luc = NOW() WHERE id = ?')->execute([$orderId]);
            $pdo->commit();
            audit_event('customer_cancel_order', ['order_id' => $orderId, 'customer_id' => $cust['id']]);
            json_response(true, 'Đã hủy đơn hàng thành công.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }

    case 'customer-addresses':
        $cust = require_customer_login();
        $addrStmt = db()->prepare('SELECT id, ten_nguoi_nhan, so_dien_thoai, dia_chi, nhan_dia_chi, is_default, ngay_tao FROM so_dia_chi_khach_hang WHERE id_khach_hang = ? ORDER BY is_default DESC, id DESC');
        $addrStmt->execute([$cust['id']]);
        json_response(true, 'Danh sách sổ địa chỉ nhận hàng.', ['addresses' => $addrStmt->fetchAll()]);

    case 'customer-address-save':
        $cust = require_customer_login();
        $data = request_post();
        throttle('customer-address', 15, 60);
        $addrId = positive_int(input($data, 'id'));
        $name = input($data, 'ten_nguoi_nhan');
        $phone = normalize_phone(input($data, 'so_dien_thoai'));
        $address = input($data, 'dia_chi');
        $label = input($data, 'nhan_dia_chi', 'Nhà riêng');
        $isDefault = input($data, 'is_default') === '1' ? 1 : 0;

        $errors = [];
        if ($name === '' || !preg_match('/^[\p{L}\s\.\-\']{2,100}$/u', $name)) {
            $errors['ten_nguoi_nhan'] = 'Họ tên từ 2–100 ký tự chữ cái tiếng Việt.';
        }
        if (!preg_match('/\A0[0-9]{9,10}\z/', $phone)) {
            $errors['so_dien_thoai'] = 'Số điện thoại 10–11 số, bắt đầu bằng 0 hoặc +84.';
        }
        if ($address === '' || text_length($address) < 5 || text_length($address) > 255) {
            $errors['dia_chi'] = 'Địa chỉ từ 5 đến 255 ký tự.';
        }
        if (!in_array($label, ['Nhà riêng', 'Công ty', 'Khác'], true)) {
            $label = 'Nhà riêng';
        }
        if ($errors) {
            throw new HttpError('Thông tin địa chỉ chưa hợp lệ.', 422, ['errors' => $errors]);
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($addrId) {
                $check = $pdo->prepare('SELECT id FROM so_dia_chi_khach_hang WHERE id = ? AND id_khach_hang = ? FOR UPDATE');
                $check->execute([$addrId, $cust['id']]);
                if (!$check->fetch()) {
                    throw new HttpError('Không tìm thấy địa chỉ này.', 404);
                }
            } else {
                $count = (int) $pdo->query('SELECT COUNT(*) FROM so_dia_chi_khach_hang WHERE id_khach_hang = ' . (int)$cust['id'])->fetchColumn();
                if ($count === 0) {
                    $isDefault = 1;
                }
            }

            if ($isDefault === 1) {
                $pdo->prepare('UPDATE so_dia_chi_khach_hang SET is_default = 0 WHERE id_khach_hang = ?')->execute([$cust['id']]);
            }

            if ($addrId) {
                $up = $pdo->prepare('UPDATE so_dia_chi_khach_hang SET ten_nguoi_nhan = ?, so_dien_thoai = ?, dia_chi = ?, nhan_dia_chi = ?, is_default = ? WHERE id = ? AND id_khach_hang = ?');
                $up->execute([$name, $phone, $address, $label, $isDefault, $addrId, $cust['id']]);
            } else {
                $ins = $pdo->prepare('INSERT INTO so_dia_chi_khach_hang (id_khach_hang, ten_nguoi_nhan, so_dien_thoai, dia_chi, nhan_dia_chi, is_default) VALUES (?, ?, ?, ?, ?, ?)');
                $ins->execute([$cust['id'], $name, $phone, $address, $label, $isDefault]);
            }

            $pdo->commit();
            audit_event($addrId ? 'customer_address_updated' : 'customer_address_created', ['customer_id' => $cust['id']]);
            json_response(true, $addrId ? 'Đã cập nhật địa chỉ thành công!' : 'Đã thêm địa chỉ vào sổ địa chỉ!');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }

    case 'customer-address-delete':
        $cust = require_customer_login();
        $data = request_post();
        $addrId = positive_int(input($data, 'id'));
        if (!$addrId) { throw new HttpError('Mã địa chỉ không hợp lệ.', 404); }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare('SELECT id, is_default FROM so_dia_chi_khach_hang WHERE id = ? AND id_khach_hang = ? FOR UPDATE');
            $chk->execute([$addrId, $cust['id']]);
            $addr = $chk->fetch();
            if (!$addr) { throw new HttpError('Không tìm thấy địa chỉ.', 404); }

            $pdo->prepare('DELETE FROM so_dia_chi_khach_hang WHERE id = ?')->execute([$addrId]);
            if (!empty($addr['is_default'])) {
                $pdo->prepare('UPDATE so_dia_chi_khach_hang SET is_default = 1 WHERE id_khach_hang = ? ORDER BY id DESC LIMIT 1')->execute([$cust['id']]);
            }

            $pdo->commit();
            audit_event('customer_address_deleted', ['address_id' => $addrId, 'customer_id' => $cust['id']]);
            json_response(true, 'Đã xóa địa chỉ khỏi sổ thành công.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }

    case 'customer-address-default':
        $cust = require_customer_login();
        $data = request_post();
        $addrId = positive_int(input($data, 'id'));
        if (!$addrId) { throw new HttpError('Mã địa chỉ không hợp lệ.', 404); }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare('SELECT id FROM so_dia_chi_khach_hang WHERE id = ? AND id_khach_hang = ? FOR UPDATE');
            $chk->execute([$addrId, $cust['id']]);
            if (!$chk->fetch()) { throw new HttpError('Không tìm thấy địa chỉ.', 404); }

            $pdo->prepare('UPDATE so_dia_chi_khach_hang SET is_default = 0 WHERE id_khach_hang = ?')->execute([$cust['id']]);
            $pdo->prepare('UPDATE so_dia_chi_khach_hang SET is_default = 1 WHERE id = ? AND id_khach_hang = ?')->execute([$addrId, $cust['id']]);

            $pdo->commit();
            json_response(true, 'Đã đặt làm địa chỉ giao hàng mặc định thành công.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }

    case 'forgot-password':
        $data = request_post();
        throttle('forgot-password', 5, 300);
        $email = strtolower(input($data, 'email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new HttpError('Email không hợp lệ.', 422);
        }
        $cStmt = db()->prepare('SELECT id, ho_ten FROM khach_hang WHERE email = ? AND trang_thai = "hoat_dong" AND mat_khau IS NOT NULL');
        $cStmt->execute([$email]);
        $customer = $cStmt->fetch();
        $resData = [];
        if ($customer) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expires = date('Y-m-d H:i:s', time() + 900);
            db()->prepare('UPDATE dat_lai_mat_khau SET da_dung = 1 WHERE email = ?')->execute([$email]);
            $ins = db()->prepare('INSERT INTO dat_lai_mat_khau (email, token_hash, het_han) VALUES (?, ?, ?)');
            $ins->execute([$email, $tokenHash, $expires]);
            audit_event('forgot_password_requested', ['email' => $email]);
            // Link reset chỉ được trả về trực tiếp khi bật cờ demo, mặc định TẮT
            if (demo_mode()) {
                $resData['reset_link'] = base_url('index.php?page=reset-password&token=' . $token);
            }
        }
        json_response(true, 'Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được khởi tạo.', $resData);

    case 'reset-password':
        $data = request_post();
        throttle('reset-password', 5, 300);
        $token = input($data, 'token');
        $newPass = is_string($data['mat_khau'] ?? null) ? $data['mat_khau'] : '';
        $cfmPass = is_string($data['mat_khau_xac_nhan'] ?? null) ? $data['mat_khau_xac_nhan'] : '';
        if (strlen($token) !== 64 || !ctype_xdigit($token)) {
            throw new HttpError('Token không hợp lệ hoặc đã hết hạn.', 422);
        }
        if (strlen($newPass) < 8 || strlen($newPass) > 72 || $newPass !== $cfmPass) {
            throw new HttpError('Mật khẩu mới từ 8 đến 72 ký tự và phải trùng khớp xác nhận.', 422);
        }
        $tokenHash = hash('sha256', $token);
        $tStmt = db()->prepare('SELECT id, email, het_han, da_dung FROM dat_lai_mat_khau WHERE token_hash = ? AND da_dung = 0');
        $tStmt->execute([$tokenHash]);
        $resetRecord = $tStmt->fetch();
        if (!$resetRecord || strtotime($resetRecord['het_han']) < time()) {
            throw new HttpError('Liên kết đặt lại mật khẩu đã hết hạn hoặc đã được sử dụng. Vui lòng yêu cầu lại.', 409);
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE khach_hang SET mat_khau = ? WHERE email = ?')->execute([$newHash, $resetRecord['email']]);
            // Vô hiệu hóa TOÀN BỘ token reset của email này
            $pdo->prepare('UPDATE dat_lai_mat_khau SET da_dung = 1 WHERE email = ?')->execute([$resetRecord['email']]);
            // Vô hiệu hóa TOÀN BỘ token xác thực của email này
            $pdo->prepare('UPDATE xac_thuc_email SET da_dung = 1 WHERE email = ?')->execute([$resetRecord['email']]);
            $pdo->commit();
            audit_event('password_reset_success', ['email' => $resetRecord['email']]);
            json_response(true, 'Đặt lại mật khẩu thành công! Bây giờ bạn có thể đăng nhập với mật khẩu mới. Mọi phiên đăng nhập cũ đã hết hiệu lực.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }

    case 'duplicate':
        $data = request_post(); throttle('duplicate', 20, 300);
        $email = input($data, 'email'); $phone = normalize_phone(input($data, 'so_dien_thoai'));
        $query = db()->prepare('SELECT COUNT(*) FROM khach_hang WHERE (email=? OR so_dien_thoai=?) AND trang_thai <> "da_xoa"'); $query->execute([$email, $phone]);
        json_response(true, 'Đã kiểm tra.', ['exists' => (bool) $query->fetchColumn()]);
    case 'captcha':
        $a = random_int(1, 9); $b = random_int(1, 9);
        $_SESSION['captcha'] = ['answer' => $a + $b, 'until' => time() + 300];
        json_response(true, 'Captcha.', ['question' => "$a + $b = ?"]);
    case 'chatbot':
        $data = request_post(); throttle('chatbot', 60, 60);
        $message = input($data, 'message');
        json_response(true, 'Phản hồi từ trợ lý ảo.', chatbot_reply($message));
    case 'contact':
        $data = request_post(); throttle('contact', 5, 300);
        $captcha = $_SESSION['captcha'] ?? []; unset($_SESSION['captcha']);
        if (($captcha['until'] ?? 0) < time() || (string) ($captcha['answer'] ?? '') !== input($data, 'captcha')) { throw new HttpError('Captcha sai hoặc hết hạn. Hãy lấy phép tính mới.'); }
        $name = input($data, 'ho_ten'); $email = input($data, 'email'); $message = input($data, 'message');
        if ($name === '' || text_length($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || text_length($email) > 150 || $message === '' || text_length($message) > 3000) { throw new HttpError('Thông tin liên hệ không hợp lệ.'); }
        $line = json_encode(['time' => date(DATE_ATOM), 'name' => $name, 'email' => $email, 'message' => $message], JSON_UNESCAPED_UNICODE) . "\n";
        if (file_put_contents(private_storage('contacts') . '/' . date('Y-m-d') . '.jsonl', $line, FILE_APPEND | LOCK_EX) === false) { throw new HttpError('Chưa lưu được góp ý.', 503); }
        json_response(true, 'Đã lưu góp ý cho quản trị. Hệ thống chưa gửi email tự động.');
    default: throw new HttpError('Endpoint không tồn tại.', 404);
}
