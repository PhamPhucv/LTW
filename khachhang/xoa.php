<?php
declare(strict_types=1);

// 1. Nhận ID từ URL và mã CSRF từ hộp thoại xác nhận xóa.
function handle_customer_delete(PDO $connection): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        customer_error(405, 'Hãy dùng nút Xóa trong danh sách.');
    }
    verify_csrf();
    $id = positive_int(input($_GET, 'id'));
    if (!$id) {
        customer_error(404, 'Không tìm thấy bản ghi.');
    }

    // Kiểm tra khách và đơn hàng trong cùng một giao dịch.
    $connection->beginTransaction();
    try {
        $lock = $connection->prepare('SELECT id FROM khach_hang WHERE id = :id FOR UPDATE');
        $lock->execute(['id' => $id]);
        if (!$lock->fetchColumn()) {
            $connection->rollBack();
            customer_error(404, 'Không tìm thấy bản ghi. Hãy tải lại danh sách.');
        }
        $message = delete_customer($connection, $id);
        $connection->commit();
    } catch (PDOException $exception) {
        $connection->rollBack();
        if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
            throw $exception;
        }
        $message = 'Không thể xóa vì bản ghi đang được sử dụng.';
        if (is_ajax()) {
            json_response(false, $message, [], 409);
        }
        flash($message, 'warning');
        redirect(url('khachhang'));
    }

    // AJAX nhận JSON để cập nhật riêng bảng. POST thường quay về danh sách.
    if (is_ajax()) {
        json_response(true, $message);
    }
    flash($message);
    redirect(url('khachhang'));
}

// 2. Cả trang quản trị và API đều đã khóa dòng khách trước khi gọi hàm này.
function delete_customer(PDO $connection, int $id): string
{
    $statement = $connection->prepare('SELECT COUNT(*) FROM don_hang WHERE id_khach_hang = :id');
    $statement->execute(['id' => $id]);
    $orderCount = (int) $statement->fetchColumn();

    // Chưa có đơn hàng thì xóa hẳn khách hàng.
    if ($orderCount === 0) {
        $statement = $connection->prepare('DELETE FROM khach_hang WHERE id = :id');
        $statement->execute(['id' => $id]);
        return 'Đã xóa khách hàng.';
    }

    // Đã có đơn hàng thì giữ ID để xem lịch sử và ẩn danh thông tin liên hệ.
    $sql = "UPDATE khach_hang
            SET ho_ten = :ho_ten, email = :email, so_dien_thoai = :so_dien_thoai,
                dia_chi = :dia_chi, mat_khau = NULL, trang_thai = 'da_xoa'
            WHERE id = :id";
    $statement = $connection->prepare($sql);
    $statement->execute([
        'ho_ten' => 'Khách hàng ẩn danh #' . $id,
        'email' => 'deleted_' . $id . '_' . bin2hex(random_bytes(4)) . '@khachhang360.local',
        'so_dien_thoai' => 'DEL' . str_pad((string) $id, 8, '0', STR_PAD_LEFT),
        'dia_chi' => '[Dữ liệu cá nhân đã xóa theo yêu cầu bảo mật]',
        'id' => $id,
    ]);
    audit_event('customer_anonymized_and_soft_deleted', ['id' => $id]);
    return 'Đã ẩn danh hồ sơ khách hàng và giữ lại liên kết với đơn hàng.';
}
