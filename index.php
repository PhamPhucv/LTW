<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

// Khởi tạo giỏ hàng trong session nếu chưa có
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$page = input($_GET, 'page', 'home');
$action = input($_GET, 'action');

// Giỏ hàng cần xử lý POST hoặc chuyển hướng trước khi hiển thị giao diện.
if ($page === 'cart') {
    require __DIR__ . '/donhang/xuly_giohang.php';
}

// Trang cửa hàng. Mỗi giá trị page ứng với một tiêu đề và một file giao diện.
$pages = [
    'home'     => ['Trang chủ · Khách Hàng 360', 'includes/views/trangchu.php'],
    'products' => ['Danh mục sản phẩm',          'sanpham/danhmuc.php'],
    'product'  => ['Chi tiết sản phẩm',          'sanpham/chitiet.php'],
    'cart'     => ['Giỏ hàng & Đặt hàng',       'donhang/giohang.php'],
    'lookup'   => ['Tra cứu tiến độ đơn hàng',   'donhang/tracuu.php'],
    'contact'  => ['Liên hệ & Hỗ trợ',           'includes/views/lienhe.php'],
];
$title = $pages[$page][0] ?? 'Không tìm thấy trang';

require __DIR__ . '/includes/site_header.php';
if (isset($pages[$page])) {
    require __DIR__ . '/' . $pages[$page][1];
} else {
    ?>
<!-- 404 -->
<div class="text-center py-5">
    <h1 class="display-4 fw-bold text-danger">404</h1>
    <p class="fs-5 text-secondary">Trang bạn tìm kiếm không tồn tại.</p>
    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-primary">Về trang chủ</a>
</div>
    <?php
}
require __DIR__ . '/includes/site_footer.php';
