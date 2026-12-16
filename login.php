<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

// Đã đăng nhập thì chuyển thẳng vào trang quản trị
if (!empty($_SESSION['user'])) {
    redirect(base_url('admin/index.php'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = input($_POST, 'ten_dang_nhap');
    $password = input($_POST, 'mat_khau');

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } elseif (attempt_login($username, $password)) {
        $target = ($_SESSION['user']['vai_tro'] ?? '') === 'admin'
            ? base_url('admin/index.php')
            : base_url('admin/index.php?page=donhang');
        redirect($target);
    } else {
        $error = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
    }
}

$title = 'Đăng nhập quản trị';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Khách Hàng 360</title>
    <link href="<?= e(base_url('assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">
<div class="login-page">
    <div class="login-shell">
        <div class="login-intro d-flex flex-column justify-content-between">
            <div>
                <div class="login-emblem mb-4"><i class="bi bi-intersect"></i></div>
                <h1 class="h3 fw-bold text-white mb-2">Khách Hàng 360</h1>
                <p class="text-white-50">Hệ thống quản lý khách hàng & đơn hàng trực tuyến. Đơn giản, tin cậy và hiệu quả.</p>
            </div>
            <div class="small text-white-50 border-top pt-3">
                <strong>Tài khoản demo:</strong><br>
                Quản trị viên: <code>admin</code> / <code>DemoBTL@2026</code><br>
                Nhân viên: <code>staff1</code> / <code>DemoBTL@2026</code>
            </div>
        </div>
        <div class="login-form-panel">
            <h2 class="h4 fw-bold mb-1">Đăng nhập Quản trị</h2>
            <p class="text-secondary small mb-4">Dành cho cán bộ quản lý và nhân viên vận hành</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="username">Tên đăng nhập</label>
                    <input id="username" class="form-control" name="ten_dang_nhap" value="<?= e(input($_POST, 'ten_dang_nhap')) ?>" required autofocus autocomplete="username">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Mật khẩu</label>
                    <input id="password" class="form-control" type="password" name="mat_khau" required autocomplete="current-password">
                </div>
                <button class="btn btn-primary w-100 py-2 mt-2" type="submit">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập
                </button>
            </form>
            <div class="text-center mt-4">
                <a class="small text-decoration-none" href="<?= e(base_url('index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Về trang chủ cửa hàng</a>
            </div>
        </div>
    </div>
</div>
<script src="<?= e(base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
