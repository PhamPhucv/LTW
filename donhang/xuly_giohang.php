<?php
declare(strict_types=1);

// Chỉ chạy khi index.php nhận page=cart. Xử lý trước khi xuất HTML để có thể chuyển trang.
// 1. Thêm vào giỏ hàng
if ($action === 'add') {
    $id = positive_int(input($_GET, 'id'));
    if ($id) {
        $stmt = db()->prepare('SELECT id FROM san_pham WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->fetch()) {
            $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
            flash('Đã thêm sản phẩm vào giỏ hàng!');
        }
    }
    redirect(base_url('index.php?page=cart'));
}

// 2. Xóa khỏi giỏ hàng
if ($action === 'remove') {
    $id = positive_int(input($_GET, 'id'));
    if ($id && isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
        flash('Đã xóa sản phẩm khỏi giỏ hàng.');
    }
    redirect(base_url('index.php?page=cart'));
}

// 3. Cập nhật số lượng
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $quantities = $_POST['quantities'] ?? [];
    if (is_array($quantities)) {
        foreach ($quantities as $pId => $qty) {
            $pId = (int) $pId;
            $qty = (int) $qty;
            if ($qty <= 0) {
                unset($_SESSION['cart'][$pId]);
            } elseif ($qty <= 100) {
                $_SESSION['cart'][$pId] = $qty;
            }
        }
        flash('Đã cập nhật giỏ hàng thành công.');
    }
    redirect(base_url('index.php?page=cart'));
}

// 4. Đặt hàng từ giỏ (Checkout)
$checkoutError = '';
if ($action === 'checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = input($_POST, 'ho_ten');
    $phone = input($_POST, 'so_dien_thoai');
    $email = input($_POST, 'email');
    $address = input($_POST, 'dia_chi');
    $gender = input($_POST, 'gioi_tinh', 'Khác');

    if ($name === '' || $phone === '' || $email === '' || $address === '') {
        $checkoutError = 'Vui lòng điền đầy đủ các thông tin bắt buộc (*).';
    } elseif (empty($_SESSION['cart'])) {
        $checkoutError = 'Giỏ hàng đang trống, không thể đặt hàng.';
    } else {
        $conn = db();
        $conn->beginTransaction();
        try {
            // Tìm hoặc tạo mới khách hàng theo Số điện thoại
            $checkCust = $conn->prepare('SELECT id FROM khach_hang WHERE so_dien_thoai = ?');
            $checkCust->execute([$phone]);
            $existingCust = $checkCust->fetch();

            if ($existingCust) {
                $customerId = (int) $existingCust['id'];
                // Cập nhật lại thông tin mới nhất
                $updateCust = $conn->prepare('UPDATE khach_hang SET ho_ten = ?, email = ?, dia_chi = ? WHERE id = ?');
                $updateCust->execute([$name, $email, $address, $customerId]);
            } else {
                // Nhóm mặc định: nhóm đầu tiên
                $groupId = 1;
                $grp = $conn->query('SELECT id FROM nhom_khach_hang ORDER BY id LIMIT 1')->fetch();
                if ($grp) {
                    $groupId = (int) $grp['id'];
                }
                $insCust = $conn->prepare('INSERT INTO khach_hang (ho_ten, email, so_dien_thoai, dia_chi, gioi_tinh, id_nhom, trang_thai, ngay_tao) VALUES (?, ?, ?, ?, ?, ?, "hoat_dong", NOW())');
                $insCust->execute([$name, $email, $phone, $address, $gender, $groupId]);
                $customerId = (int) $conn->lastInsertId();
            }

            // Tạo các đơn hàng
            $createdOrderIds = [];
            foreach ($_SESSION['cart'] as $pId => $qty) {
                $pStmt = $conn->prepare('SELECT gia FROM san_pham WHERE id = ?');
                $pStmt->execute([$pId]);
                $price = $pStmt->fetchColumn();
                if ($price === false) continue;

                $total = (float) $price * (int) $qty;
                $insOrder = $conn->prepare('INSERT INTO don_hang (id_khach_hang, id_san_pham, so_luong, tong_tien, ngay_dat, trang_thai) VALUES (?, ?, ?, ?, CURDATE(), "cho_xac_nhan")');
                $insOrder->execute([$customerId, $pId, $qty, $total]);
                $createdOrderIds[] = (int) $conn->lastInsertId();
            }

            $conn->commit();
            $_SESSION['cart'] = []; // Xóa giỏ hàng sau khi đặt thành công
            $_SESSION['checkout_success'] = [
                'name' => $name,
                'phone' => $phone,
                'order_ids' => $createdOrderIds,
            ];
            redirect(base_url('index.php?page=cart&success=1'));
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $checkoutError = 'Lỗi hệ thống khi đặt hàng: ' . $e->getMessage();
        }
    }
}
