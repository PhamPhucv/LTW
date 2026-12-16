<?php if (!defined('CRM_ENTRY')) { http_response_code(404); exit; } ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Khách Hàng 360</title>
    <link rel="icon" href="<?= e(base_url('assets/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(base_url('assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/site.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg border-bottom sticky-top bg-white shadow-sm">
    <div class="container px-3 px-lg-4">
        <a class="navbar-brand fw-bold text-primary" href="<?= e(base_url('index.php')) ?>">
            <i class="bi bi-intersect me-2"></i>Khách Hàng <span class="text-dark">360</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="topNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= ($page ?? '') === 'home' ? 'active fw-bold text-primary' : '' ?>" href="<?= e(base_url('index.php?page=home')) ?>">Trang chủ</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($page ?? '') === 'products' || ($page ?? '') === 'product' ? 'active fw-bold text-primary' : '' ?>" href="<?= e(base_url('index.php?page=products')) ?>">Sản phẩm</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($page ?? '') === 'lookup' ? 'active fw-bold text-primary' : '' ?>" href="<?= e(base_url('index.php?page=lookup')) ?>">Tra cứu đơn hàng</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($page ?? '') === 'contact' ? 'active fw-bold text-primary' : '' ?>" href="<?= e(base_url('index.php?page=contact')) ?>">Liên hệ</a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php $cartCount = !empty($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?>
                <a class="btn btn-outline-primary position-relative me-2" href="<?= e(base_url('index.php?page=cart')) ?>">
                    <i class="bi bi-cart3 me-1"></i>Giỏ hàng
                    <?php if ($cartCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?= $cartCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <?php if (!empty($_SESSION['user'])): ?>
                    <a class="btn btn-warning btn-sm fw-semibold" href="<?= e(base_url('admin/index.php')) ?>">
                        <i class="bi bi-speedometer2 me-1"></i>Trang Quản trị (<?= e($_SESSION['user']['ho_ten']) ?>)
                    </a>
                <?php else: ?>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('login.php')) ?>">
                        <i class="bi bi-lock me-1"></i>Đăng nhập Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4">
    <?php if (isset($_SESSION['flash'])): $notification = $_SESSION['flash']; unset($_SESSION['flash']); ?>
        <div class="alert alert-<?= e($notification['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($notification['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    <?php endif; ?>
