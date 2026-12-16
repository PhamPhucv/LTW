<section class="card content-card form-card">
    <div class="card-body p-lg-4">
        <div class="d-flex justify-content-between align-items-center mb-4 gap-2">
            <h2 class="h5 mb-0"><?= $action === 'edit' ? 'Chỉnh sửa' : 'Thêm' ?> <?= e($module['singular']) ?></h2>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(url($page)) ?>"><i class="bi bi-arrow-left me-1"></i>Danh sách</a>
        </div>

        <?php if (!empty($state['errors'])): ?>
            <div class="alert alert-danger" role="alert">
                <strong>Chưa thể lưu dữ liệu:</strong>
                <ul class="mb-0 mt-1">
                    <?php foreach ($state['errors'] as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <p class="small text-secondary">Các trường có dấu <span class="text-danger">*</span> là bắt buộc.</p>

        <!-- Thêm và sửa dùng chung form. Khi sửa, URL có thêm id của dòng đang mở. -->
        <?php $formUrl = $action === 'edit' ? url($page, 'edit', ['id' => $state['record']['id']]) : url($page, 'create'); ?>
        <form method="post" action="<?= e($formUrl) ?>" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <?php if ($state['record']): ?>
                <input type="hidden" name="record_version" value="<?= e($state['version']) ?>">
            <?php endif; ?>

            <div class="row g-3">
            <?php require __DIR__ . '/fields.php'; ?>

            <?php if ($page === 'donhang'): ?>
                <div class="col-12">
                    <div class="order-total p-3 rounded-3" id="orderEstimate" data-product="<?= e($state['record']['id_san_pham'] ?? '') ?>" data-quantity="<?= e($state['record']['so_luong'] ?? '') ?>" data-total="<?= e($state['record']['tong_tien'] ?? '') ?>">
                        <span class="text-secondary">Tổng tiền dự kiến:</span>
                        <strong class="d-block fs-4 text-primary" id="orderTotal" aria-live="polite">—</strong>
                        <small class="text-secondary">Tổng tiền sẽ được hệ thống tự động tính bằng Đơn giá sản phẩm &times; Số lượng.</small>
                    </div>
                </div>
            <?php endif; ?>
            </div>

            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-2"></i>Lưu thông tin</button>
                <a class="btn btn-light" href="<?= e(url($page)) ?>">Hủy bỏ</a>
            </div>
        </form>
    </div>
</section>
