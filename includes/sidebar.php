<?php
$isAdmin = ($_SESSION['user']['vai_tro'] ?? '') === 'admin';
$navigation = $isAdmin ? [
    'dashboard' => ['Tổng quan', 'grid-1x2'],
    'khachhang' => ['Khách hàng', 'people'],
    'nhomkh' => ['Nhóm khách hàng', 'collection'],
    'sanpham' => ['Sản phẩm', 'box-seam'],
    'donhang' => ['Đơn hàng', 'receipt'],
    'password' => ['Đổi mật khẩu', 'key'],
] : [
    'donhang' => ['Đơn hàng', 'receipt'],
    'password' => ['Đổi mật khẩu', 'key'],
];
?>
<aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
    <div class="offcanvas-header">
        <h2 class="offcanvas-title h5" id="sidebarLabel">Danh mục quản lý</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Đóng menu"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-3">
        <div class="eyebrow px-3 mt-2 mb-3">ĐIỀU HƯỚNG</div>
        <nav class="nav flex-column gap-2" aria-label="Menu chính">
            <?php foreach ($navigation as $key => [$label, $icon]): ?>
                <a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="<?= e(url($key)) ?>" <?= $page === $key ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-<?= e($icon) ?> me-3" aria-hidden="true"></i><?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-note mt-auto p-3">
            <i class="bi bi-shield-check me-2 text-success"></i>Hệ thống CRM 360
            <div class="small text-secondary mt-1">PHP thuần · MySQL · Bootstrap 5</div>
        </div>
    </div>
</aside>
