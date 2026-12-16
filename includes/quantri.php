<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/crud.php';

require_login();

$staff = ($_SESSION['user']['vai_tro'] ?? '') !== 'admin';
$page = input($_GET, 'page', $staff ? 'donhang' : 'dashboard');
$action = input($_GET, 'action', 'list');

// Chặn ngay nếu sai quyền, tránh áp dụng nhầm thao tác sang bảng đơn hàng.
if ($staff && !in_array($page, ['donhang', 'password'], true)) {
    http_response_code(403);
    exit('Bạn không có quyền quản lý mục này.');
}

$titles = [
    'dashboard' => 'Tổng quan hệ thống',
    'khachhang' => 'Quản lý Khách hàng',
    'nhomkh' => 'Quản lý Nhóm khách hàng',
    'sanpham' => 'Quản lý Sản phẩm',
    'donhang' => 'Quản lý Đơn hàng',
    'password' => 'Đổi mật khẩu',
];

$title = $titles[$page] ?? 'Không tìm thấy trang';

// 1. Quản lý khách hàng có trang riêng cho từng thao tác.
if ($page === 'khachhang') {
    require __DIR__ . '/../khachhang/index.php';
    exit;
}

// Ba mục còn lại dùng bộ xử lý chung.
if (in_array($page, ['nhomkh', 'sanpham', 'donhang'], true)) {
    // page chọn cấu hình SQL và các trường. action chọn thao tác trong crud_controller().
    $module = require __DIR__ . '/../' . $page . '/index.php';
    $state = crud_controller($page, $action, $module);

    // Khi tìm kiếm hoặc chuyển trang bằng fetch, chỉ trả HTML của bảng và phân trang.
    if (is_ajax() && $state['view'] === 'list') {
        require __DIR__ . '/views/table.php';
        exit;
    }

    require __DIR__ . '/header.php';
    require __DIR__ . '/views/' . $state['view'] . '.php';
    require __DIR__ . '/footer.php';
    exit;
}

// 2. Xử lý đổi mật khẩu
if ($page === 'password') {
    $passwordError = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $oldPass = input($_POST, 'old_password');
        $newPass = input($_POST, 'new_password');
        $confirmPass = input($_POST, 'confirm_password');

        $userStmt = db()->prepare('SELECT * FROM tai_khoan WHERE id = ?');
        $userStmt->execute([$_SESSION['user']['id']]);
        $row = $userStmt->fetch();

        if (!$row || !password_verify($oldPass, $row['mat_khau'])) {
            $passwordError = 'Mật khẩu hiện tại không đúng.';
        } elseif (strlen($newPass) < 6) {
            $passwordError = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($newPass !== $confirmPass) {
            $passwordError = 'Xác nhận mật khẩu mới không khớp.';
        } else {
            $update = db()->prepare('UPDATE tai_khoan SET mat_khau = ? WHERE id = ?');
            $update->execute([password_hash($newPass, PASSWORD_DEFAULT), $_SESSION['user']['id']]);
            flash('Đổi mật khẩu thành công!');
            redirect(url('password'));
        }
    }

    require __DIR__ . '/header.php';
    ?>
    <section class="card content-card form-card">
        <div class="card-body p-lg-4">
            <h2 class="h5 mb-3">Đổi mật khẩu tài khoản</h2>
            <?php if ($passwordError): ?>
                <div class="alert alert-danger"><?= e($passwordError) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= e(url('password')) ?>" class="needs-validation" novalidate style="max-width: 500px;">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu hiện tại *</label>
                    <input class="form-control" type="password" name="old_password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu mới (tối thiểu 6 ký tự) *</label>
                    <input class="form-control" type="password" name="new_password" required minlength="6">
                </div>
                <div class="mb-3">
                    <label class="form-label">Xác nhận mật khẩu mới *</label>
                    <input class="form-control" type="password" name="confirm_password" required minlength="6">
                </div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i>Lưu mật khẩu mới</button>
            </form>
        </div>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

// 3. Xử lý Dashboard
if ($page === 'dashboard') {
    $stats = [
        'customers' => db()->query('SELECT COUNT(*) FROM khach_hang')->fetchColumn(),
        'orders' => db()->query('SELECT COUNT(*) FROM don_hang')->fetchColumn(),
        'revenue' => db()->query("SELECT COALESCE(SUM(tong_tien), 0) FROM don_hang WHERE trang_thai = 'hoan_thanh'")->fetchColumn(),
        'products' => db()->query('SELECT COUNT(*) FROM san_pham')->fetchColumn(),
    ];
    $recentOrders = db()->query('SELECT d.*, k.ho_ten, s.ten_san_pham FROM don_hang d JOIN khach_hang k ON k.id = d.id_khach_hang JOIN san_pham s ON s.id = d.id_san_pham ORDER BY d.ngay_dat DESC, d.id DESC LIMIT 5')->fetchAll();
    $groups = db()->query('SELECT n.id, n.ten_nhom, COUNT(k.id) AS total FROM nhom_khach_hang n LEFT JOIN khach_hang k ON k.id_nhom = n.id GROUP BY n.id, n.ten_nhom ORDER BY total DESC')->fetchAll();

    require __DIR__ . '/header.php';
    require __DIR__ . '/views/dashboard.php';
    require __DIR__ . '/footer.php';
    exit;
}

// 4. Trang không tồn tại (404)
http_response_code(404);
require __DIR__ . '/header.php';
?>
<div class="card content-card text-center p-5">
    <h2 class="h4 text-danger mb-2">404 - Không tìm thấy trang</h2>
    <p class="text-secondary mb-4">Trang bạn yêu cầu không tồn tại trong hệ thống.</p>
    <div><a class="btn btn-primary" href="<?= e(url('dashboard')) ?>">Về trang tổng quan</a></div>
</div>
<?php
require __DIR__ . '/footer.php';
