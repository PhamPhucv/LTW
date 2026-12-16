<?php
declare(strict_types=1);

// 1. Mở form bằng GET. Mặc định khách mới ở trạng thái hoạt động.
$state = [
    'values' => ['trang_thai' => 'hoat_dong'],
    'options' => load_options($module),
    'errors' => [],
];

// 2. Bấm Lưu thông tin. PHP lấy 8 trường từ POST và kiểm tra trước khi ghi.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$values, $errors] = validate_record($module, $state['options'], $_POST);
    $state['values'] = $values; // Giữ nội dung đã nhập nếu cần sửa lỗi.

    if (!$errors) {
        if ($values['ngay_sinh'] === '') {
            $values['ngay_sinh'] = null;
        }

        // 3. Thêm một dòng. MySQL tự tạo id và ngày tạo.
        $sql = 'INSERT INTO khach_hang
                (ho_ten, email, so_dien_thoai, dia_chi, ngay_sinh, gioi_tinh, id_nhom, trang_thai)
                VALUES (:ho_ten, :email, :so_dien_thoai, :dia_chi, :ngay_sinh, :gioi_tinh, :id_nhom, :trang_thai)';
        try {
            $statement = $connection->prepare($sql);
            $statement->execute($values);
            flash('Đã thêm khách hàng.');
            redirect(url('khachhang'));
        } catch (PDOException $exception) {
            $errors['general'] = customer_save_error($exception);
        }
    }
    http_response_code(422);
    $state['errors'] = $errors;
}

// 4. Form Bootstrap gửi POST về chính action=create.
require __DIR__ . '/../includes/header.php';
?>
<section class="card content-card form-card">
    <div class="card-body p-lg-4">
        <div class="d-flex justify-content-between align-items-center mb-4 gap-2">
            <h2 class="h5 mb-0">Thêm khách hàng</h2>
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

        <form method="post" action="<?= e(url('khachhang', 'create')) ?>" class="needs-validation" novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <?php require __DIR__ . '/../includes/views/fields.php'; ?>
            </div>

            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-2"></i>Lưu thông tin</button>
                <a class="btn btn-light" href="<?= e(url($page)) ?>">Hủy bỏ</a>
            </div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
