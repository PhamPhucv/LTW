<?php declare(strict_types=1); ?>
<!-- ==================== DANH SÁCH SẢN PHẨM ==================== -->
<h1 class="h3 fw-bold mb-4">Danh sách sản phẩm</h1>

<!-- Form Tìm kiếm & Lọc -->
<form method="get" action="index.php" class="card card-body shadow-sm border-0 mb-4">
    <input type="hidden" name="page" value="products">
    <div class="row g-3">
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Tìm theo tên sản phẩm</label>
            <input class="form-control" name="q" value="<?= e(input($_GET, 'q')) ?>" placeholder="Nhập tên sản phẩm...">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold">Giá từ (đ)</label>
            <input class="form-control" type="number" name="min_price" value="<?= e(input($_GET, 'min_price')) ?>" placeholder="0">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold">Đến (đ)</label>
            <input class="form-control" type="number" name="max_price" value="<?= e(input($_GET, 'max_price')) ?>" placeholder="Tối đa">
        </div>
        <div class="col-md-1 d-flex align-items-end">
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-search"></i></button>
        </div>
    </div>
</form>

<?php
$q = input($_GET, 'q');
$minPrice = input($_GET, 'min_price');
$maxPrice = input($_GET, 'max_price');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "ten_san_pham LIKE ?";
    $params[] = '%' . $q . '%';
}
if ($minPrice !== '' && is_numeric($minPrice)) {
    $where[] = "gia >= ?";
    $params[] = (float) $minPrice;
}
if ($maxPrice !== '' && is_numeric($maxPrice)) {
    $where[] = "gia <= ?";
    $params[] = (float) $maxPrice;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = db()->prepare("SELECT * FROM san_pham {$whereSql} ORDER BY id DESC");
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="row g-4">
    <?php foreach ($products as $prod): ?>
    <div class="col-sm-6 col-md-4 col-lg-3">
        <div class="card h-100 shadow-sm border-0 product-card">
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
                <p class="small text-secondary text-truncate mb-3"><?= e($prod['mo_ta'] ?: 'Phụ kiện máy tính') ?></p>
                <div class="mt-auto d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-danger fs-5"><?= e(money($prod['gia'])) ?></span>
                    <a class="btn btn-sm btn-primary" href="<?= e(base_url('index.php?page=cart&action=add&id=' . $prod['id'])) ?>" title="Thêm vào giỏ">
                        <i class="bi bi-cart-plus me-1"></i>Mua
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$products): ?>
        <div class="col-12 text-center py-5 text-secondary">
            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
            <p>Không tìm thấy sản phẩm nào phù hợp với yêu cầu tìm kiếm.</p>
            <a href="<?= e(base_url('index.php?page=products')) ?>" class="btn btn-outline-primary btn-sm">Xem tất cả sản phẩm</a>
        </div>
    <?php endif; ?>
</div>
