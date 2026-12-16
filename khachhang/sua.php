<?php
declare(strict_types=1);

// 1. Lấy ID từ nút Sửa rồi đọc thông tin cũ để điền vào form.
$id = positive_int(input($_GET, 'id'));
$statement = $connection->prepare('SELECT * FROM khach_hang WHERE id = :id');
$statement->execute(['id' => $id]);
$customer = $statement->fetch();
if (!$customer) {
    customer_error(404, 'Không tìm thấy bản ghi.');
}

$version = record_version($module, $customer);
$state = ['values' => $customer, 'options' => load_options($module), 'errors' => []];

// 2. Khi bấm Lưu, kiểm tra dữ liệu mới và giữ phiên bản của form đã mở.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $version = input($_POST, 'record_version');
    [$values, $errors] = validate_record($module, $state['options'], $_POST);
    $state['values'] = $values;
    $status = 422;

    if (!$errors) {
        if ($values['ngay_sinh'] === '') {
            $values['ngay_sinh'] = null;
        }
        $values['id'] = $id;

        // 3. WHERE giới hạn cập nhật vào đúng khách được chọn.
        $sql = 'UPDATE khach_hang
                SET ho_ten = :ho_ten, email = :email, so_dien_thoai = :so_dien_thoai,
                    dia_chi = :dia_chi, ngay_sinh = :ngay_sinh, gioi_tinh = :gioi_tinh,
                    id_nhom = :id_nhom, trang_thai = :trang_thai
                WHERE id = :id';
        $connection->beginTransaction();
        try {
            // Không ghi đè nếu người khác đã sửa hồ sơ sau khi mở form.
            lock_record($connection, $module, $id, $version);
            $statement = $connection->prepare($sql);
            $statement->execute($values);
            $connection->commit();
            flash('Đã cập nhật khách hàng.');
            redirect(url('khachhang'));
        } catch (EditConflictException $exception) {
            $status = 409;
            $errors['general'] = $exception->getMessage();
        } catch (PDOException $exception) {
            $errors['general'] = customer_save_error($exception);
        } finally {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
        }
    }
    http_response_code($status);
    $state['errors'] = $errors;
}

// 4. Form Bootstrap gửi cả ID trên URL và phiên bản trong ô ẩn.
require __DIR__ . '/../includes/header.php';
?>
<section class="card content-card form-card">
    <div class="card-body p-lg-4">
        <div class="d-flex justify-content-between align-items-center mb-4 gap-2">
            <h2 class="h5 mb-0">Chỉnh sửa khách hàng</h2>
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

        <form method="post" action="<?= e(url('khachhang', 'edit', ['id' => $id])) ?>" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="record_version" value="<?= e($version) ?>">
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
