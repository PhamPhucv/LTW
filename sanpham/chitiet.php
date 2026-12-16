<?php declare(strict_types=1); ?>
<!-- ==================== CHI TIẾT SẢN PHẨM ==================== -->
<?php
$id = positive_int(input($_GET, 'id'));
$stmt = db()->prepare('SELECT * FROM san_pham WHERE id = ?');
$stmt->execute([$id]);
$prod = $stmt->fetch();
if (!$prod):
?>
    <div class="alert alert-warning">Sản phẩm không tồn tại hoặc đã ngừng kinh doanh. <a href="<?= e(base_url('index.php?page=products')) ?>">Quay lại danh mục</a></div>
<?php else: ?>
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="<?= e(base_url('index.php?page=products')) ?>">Sản phẩm</a></li>
            <li class="breadcrumb-item active"><?= e($prod['ten_san_pham']) ?></li>
        </ol>
    </nav>
    <div class="card card-body border-0 shadow-sm p-4 p-lg-5">
        <div class="row g-4 align-items-center">
            <div class="col-md-5 text-center">
                <?php if (!empty($prod['hinh_anh'])): ?>
                    <img src="<?= e(base_url($prod['hinh_anh'])) ?>" class="img-fluid rounded" alt="<?= e($prod['ten_san_pham']) ?>" style="max-height: 320px; object-fit: contain;">
                <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center text-secondary rounded" style="height: 280px;">
                        <i class="bi bi-image display-1"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-7">
                <span class="badge bg-primary mb-2">Mã SP: #<?= e($prod['id']) ?></span>
                <h1 class="h3 fw-bold mb-3"><?= e($prod['ten_san_pham']) ?></h1>
                <div class="h3 text-danger fw-bold mb-4"><?= e(money($prod['gia'])) ?></div>
                <div class="mb-4">
                    <h2 class="h6 fw-bold text-uppercase text-secondary small">Mô tả sản phẩm:</h2>
                    <p class="text-body"><?= nl2br(e($prod['mo_ta'] ?: 'Thông tin sản phẩm đang được cập nhật.')) ?></p>
                </div>
                <div class="d-flex gap-3">
                    <a class="btn btn-primary btn-lg px-4" href="<?= e(base_url('index.php?page=cart&action=add&id=' . $prod['id'])) ?>">
                        <i class="bi bi-cart-plus me-2"></i>Thêm vào giỏ hàng
                    </a>
                    <a class="btn btn-outline-secondary btn-lg" href="<?= e(base_url('index.php?page=products')) ?>">
                        Tiếp tục mua sắm
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
