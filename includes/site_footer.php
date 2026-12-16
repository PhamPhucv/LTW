<?php if (!defined('CRM_ENTRY')) { http_response_code(404); exit; } ?>
</div> <!-- Đóng container từ site_header -->

<footer class="bg-light border-top pt-4 pb-3 mt-5 text-secondary">
    <div class="container">
        <div class="row g-4 mb-4">
            <div class="col-md-5">
                <h3 class="h6 fw-bold text-dark"><i class="bi bi-intersect text-primary me-2"></i>Khách Hàng 360</h3>
                <p class="small mb-2">Hệ thống phân phối phụ kiện công nghệ và quản lý bán hàng trực tuyến.</p>
                <div class="small mb-1"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Địa chỉ: 123 Cầu Giấy, Quan Hoa, Cầu Giấy, Hà Nội</div>
                <div class="small mb-1"><i class="bi bi-telephone-fill text-success me-2"></i>Hotline hỗ trợ: <strong>1900 6868</strong> · 0987 654 321</div>
                <div class="small"><i class="bi bi-envelope-fill text-primary me-2"></i>Email: lienhe@khachhang360.vn</div>
            </div>
            <div class="col-6 col-md-3">
                <h3 class="h6 fw-bold text-dark">Liên kết nhanh</h3>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-1">
                    <li><a class="text-secondary text-decoration-none" href="<?= e(base_url('index.php?page=home')) ?>">Trang chủ</a></li>
                    <li><a class="text-secondary text-decoration-none" href="<?= e(base_url('index.php?page=products')) ?>">Sản phẩm</a></li>
                    <li><a class="text-secondary text-decoration-none" href="<?= e(base_url('index.php?page=cart')) ?>">Giỏ hàng</a></li>
                    <li><a class="text-secondary text-decoration-none" href="<?= e(base_url('index.php?page=lookup')) ?>">Tra cứu đơn hàng</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <h3 class="h6 fw-bold text-dark">Khu vực Quản trị</h3>
                <p class="small mb-2">Dành riêng cho cán bộ quản lý và nhân viên hỗ trợ xử lý đơn hàng.</p>
                <div>
                    <a class="btn btn-outline-primary btn-sm" href="<?= e(base_url('login.php')) ?>">
                        <i class="bi bi-shield-lock me-1"></i>Đăng nhập Quản trị viên
                    </a>
                </div>
            </div>
        </div>
        <div class="border-top pt-3 small text-center text-muted">
            Khách Hàng 360 · Bài tập lớn môn Lập trình Web (PHP thuần &amp; MySQL chuẩn 5 bảng)
        </div>
    </div>
</footer>

<script src="<?= e(base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
