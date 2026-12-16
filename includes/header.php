<?php if (!defined('CRM_LAYOUT')) { define('CRM_LAYOUT', true); } ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Quản trị Khách Hàng 360</title>
    <link href="<?= e(base_url('assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main-content">Đến nội dung chính</a>
<nav class="navbar navbar-dark app-navbar sticky-top px-3 px-lg-4">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Mở menu"><i class="bi bi-list"></i></button>
        <a class="navbar-brand fw-bold m-0" href="<?= e(base_url('admin/index.php')) ?>"><i class="bi bi-intersect me-2"></i>Khách Hàng <span class="brand-accent">360</span></a>
    </div>
    <div class="d-flex align-items-center gap-2 text-white">
        <a class="btn btn-sm btn-outline-light" href="<?= e(base_url('index.php')) ?>" target="_blank" title="Xem trang bán hàng công khai"><i class="bi bi-shop me-1"></i>Xem cửa hàng</a>
        <span class="small d-none d-md-inline ms-2"><i class="bi bi-person-circle me-1"></i><?= e($_SESSION['user']['ho_ten'] ?? 'Quản trị viên') ?> (<?= ($_SESSION['user']['vai_tro'] ?? '') === 'admin' ? 'Admin' : 'Nhân viên' ?>)</span>
        <form method="post" action="<?= e(base_url('logout.php')) ?>" class="m-0 ms-2">
            <?= csrf_field() ?>
            <button class="btn btn-sm btn-outline-danger text-white border-light" type="submit"><i class="bi bi-box-arrow-right me-1"></i>Đăng xuất</button>
        </form>
    </div>
</nav>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main id="main-content" class="app-main">
        <div class="mb-4">
            <div class="eyebrow">KHÔNG GIAN QUẢN TRỊ</div>
            <h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1>
            <p class="text-secondary mb-0">Hệ thống quản lý khách hàng và đơn hàng trực tuyến.</p>
        </div>
        <?php if (isset($_SESSION['flash'])): $notification = $_SESSION['flash']; unset($_SESSION['flash']); ?>
            <div id="flashMessage" class="alert alert-<?= e($notification['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($notification['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        <?php endif; ?>
