<?php declare(strict_types=1); ?>
<!-- ==================== TRANG CHỦ ==================== -->
<section class="p-5 mb-5 rounded-4 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <span class="badge bg-warning text-dark px-3 py-2 mb-3 fw-semibold">Phụ kiện công nghệ chính hãng</span>
            <h1 class="display-5 fw-bold mb-3">Khách Hàng 360<br>Mua sắm đơn giản, phục vụ tận tâm</h1>
            <p class="fs-5 text-white-50 mb-4">Hệ thống cung cấp phụ kiện máy tính, laptop với chính sách bảo hành minh bạch và chăm sóc khách hàng chu đáo.</p>
            <div class="d-flex gap-3">
                <a class="btn btn-light btn-lg px-4 fw-semibold" href="<?= e(base_url('index.php?page=products')) ?>">
                    <i class="bi bi-grid me-2"></i>Xem sản phẩm
                </a>
                <a class="btn btn-outline-light btn-lg px-4" href="<?= e(base_url('index.php?page=lookup')) ?>">
                    <i class="bi bi-search me-2"></i>Tra cứu đơn
                </a>
            </div>
        </div>
        <div class="col-lg-4 d-none d-lg-block text-center">
            <i class="bi bi-laptop display-1 text-white opacity-75"></i>
        </div>
    </div>
</section>

<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4 text-center">
                <div class="text-primary fs-1 mb-2"><i class="bi bi-shield-check"></i></div>
                <h3 class="h5 fw-bold">Sản phẩm chính hãng</h3>
                <p class="text-secondary small mb-0">Cam kết 100% linh kiện &amp; phụ kiện đúng chuẩn chất lượng công bố.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4 text-center">
                <div class="text-success fs-1 mb-2"><i class="bi bi-truck"></i></div>
                <h3 class="h5 fw-bold">Giao hàng nhanh chóng</h3>
                <p class="text-secondary small mb-0">Hỗ trợ giao hàng toàn quốc, theo dõi trạng thái đơn hàng trực tiếp qua SĐT.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4 text-center">
                <div class="text-warning fs-1 mb-2"><i class="bi bi-headset"></i></div>
                <h3 class="h5 fw-bold">Hỗ trợ tận tình</h3>
                <p class="text-secondary small mb-0">Đội ngũ kỹ thuật viên và chăm sóc khách hàng hỗ trợ giải đáp 24/7.</p>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h4 fw-bold mb-0"><i class="bi bi-stars text-warning me-2"></i>Sản phẩm nổi bật</h2>
    <a class="text-decoration-none fw-semibold" href="<?= e(base_url('index.php?page=products')) ?>">Xem tất cả <i class="bi bi-arrow-right"></i></a>
</div>

<div class="row g-4">
    <?php
    $featured = db()->query('SELECT * FROM san_pham ORDER BY id DESC LIMIT 8')->fetchAll();
    foreach ($featured as $prod):
    ?>
    <div class="col-sm-6 col-md-4 col-lg-3">
        <div class="card h-100 shadow-sm product-card border-0">
            <?php if (!empty($prod['hinh_anh'])): ?>
                <img src="<?= e(base_url($prod['hinh_anh'])) ?>" class="card-img-top p-3" alt="<?= e($prod['ten_san_pham']) ?>" style="height: 180px; object-fit: contain;">
            <?php else: ?>
                <div class="bg-light d-flex align-items-center justify-content-center text-secondary" style="height: 180px;">
                    <i class="bi bi-image fs-1"></i>
                </div>
            <?php endif; ?>
            <div class="card-body d-flex flex-column">
                <h3 class="h6 fw-bold mb-2">
                    <a href="<?= e(base_url('index.php?page=product&id=' . $prod['id'])) ?>" class="text-dark text-decoration-none">
                        <?= e($prod['ten_san_pham']) ?>
                    </a>
                </h3>
                <p class="small text-secondary text-truncate mb-3"><?= e($prod['mo_ta'] ?: 'Phụ kiện chất lượng cao.') ?></p>
                <div class="mt-auto d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-danger fs-5"><?= e(money($prod['gia'])) ?></span>
                    <a class="btn btn-sm btn-primary" href="<?= e(base_url('index.php?page=cart&action=add&id=' . $prod['id'])) ?>" title="Thêm vào giỏ">
                        <i class="bi bi-cart-plus"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
