<?php
declare(strict_types=1);

require_once __DIR__ . '/crud_read.php';
require_once __DIR__ . '/crud_validation.php';

// quantri.php đã kiểm tra đăng nhập và chọn module theo page.
function crud_controller(string $page, string $action, array $module): array
{
    if ($action === 'list') {
        return list_state($page, $module);
    }
    if ($action === 'create') {
        return form_action($page, $module, null);
    }

    // Sửa, xem và xóa đều cần một dòng có thật trong MySQL.
    $id = positive_int(input($_GET, 'id'));
    $record = $id ? find_record($module, $id) : null;
    if (!$record) {
        if (is_ajax()) {
            json_response(false, 'Không tìm thấy bản ghi. Hãy tải lại danh sách.', [], 404);
        }
        http_response_code(404);
        return ['view' => 'error', 'message' => 'Không tìm thấy bản ghi.'];
    }
    if ($action === 'edit') {
        return form_action($page, $module, $record);
    }
    if ($action === 'delete') {
        return delete_action($page, $module, $record);
    }
    if ($action === 'view') {
        return detail_state($page, $record);
    }
    http_response_code(404);
    return ['view' => 'error', 'message' => 'Thao tác không tồn tại.'];
}

// THÊM / SỬA. GET mở form, POST nhận dữ liệu từ nút Lưu thông tin.
function form_action(string $page, array $module, ?array $record): array
{
    $defaults = $page === 'donhang'
        ? ['so_luong' => '1', 'ngay_dat' => date('Y-m-d'), 'trang_thai' => 'cho_xac_nhan']
        : ['trang_thai' => 'hoat_dong'];
    $state = [
        'view' => 'form',
        'record' => $record,
        'values' => $record ?? $defaults,
        'options' => load_options($module),
        'errors' => [],
        'version' => $record ? record_version($module, $record) : '',
    ];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $state;
    }

    verify_csrf();
    $state['version'] = input($_POST, 'record_version');
    [$state['values'], $state['errors']] = validate_record($module, $state['options'], $_POST);
    if ($state['errors']) {
        http_response_code(422);
        return $state;
    }

    try {
        save_record($module, $state['values'], $record, $state['version']);
        flash(($record ? 'Đã cập nhật ' : 'Đã thêm ') . $module['singular'] . '.');
        redirect(url($page)); // Quay về danh sách bằng GET, F5 không gửi lại POST.
    } catch (DomainException $exception) {
        $state['errors']['general'] = $exception->getMessage();
        http_response_code($exception instanceof EditConflictException ? 409 : 422);
    } catch (PDOException $exception) {
        $state['errors']['general'] = match ((int) ($exception->errorInfo[1] ?? 0)) {
            1062 => 'Email, số điện thoại hoặc tên nhóm đã tồn tại.',
            1452 => 'Dữ liệu liên quan đã thay đổi. Vui lòng tải lại trang và chọn lại.',
            default => throw $exception,
        };
        http_response_code(422);
    }
    return $state;
}

// GHI MYSQL. Xem câu SQL cụ thể trong <tên module>/index.php.
function save_record(array $module, array $values, ?array $record, string $version): void
{
    $connection = db();
    $connection->beginTransaction();
    try {
        if ($record) {
            $record = lock_record($connection, $module, (int) $record['id'], $version);
            $sql = $module['update'];
            $values['id'] = $record['id']; // WHERE id = :id
        } else {
            $sql = $module['insert']; // MySQL tự tăng id
        }

        if ($module['table'] === 'don_hang') {
            $values['tong_tien'] = order_total($connection, $values, $record);
        }

        $statement = $connection->prepare($sql);
        $statement->execute($values);
        $connection->commit();
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

// XÓA. Chỉ nhận POST từ form xác nhận trong includes/footer.php.
function delete_action(string $page, array $module, array $record): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        return ['view' => 'error', 'message' => 'Hãy dùng nút Xóa trong danh sách.'];
    }
    verify_csrf();
    $success = false;
    try {
        if ($page === 'nhomkh' && !empty($record['is_default'])) {
            throw new DomainException('Không thể xóa nhóm mặc định của khách hàng mới.');
        }
        $message = delete_record($module, (int) $record['id']);
        $success = true;
    } catch (DomainException $exception) {
        $message = $exception->getMessage();
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
            throw $exception;
        }
        $message = 'Không thể xóa vì bản ghi đang được sử dụng.';
    }

    if (is_ajax()) {
        json_response($success, $message, [], $success ? 200 : 409);
    }
    flash($message, $success ? 'success' : 'warning');
    redirect(url($page));
}

function delete_record(array $module, int $id): string
{
    // API xóa hàng loạt cũng dùng đúng quy tắc xóa khách trên trang quản trị.
    if ($module['table'] === 'khach_hang') {
        require_once __DIR__ . '/../khachhang/xoa.php';
        return delete_customer(db(), $id);
    }

    // FK RESTRICT là lớp bảo vệ cuối cùng cho các bảng khác
    $dependencies = [
        'nhom_khach_hang' => ['khach_hang', 'id_nhom'],
        'san_pham' => ['don_hang', 'id_san_pham'],
    ];
    if (isset($dependencies[$module['table']])) {
        [$table, $column] = $dependencies[$module['table']];
        $statement = db()->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = :id");
        $statement->execute(['id' => $id]);
        if ((int) $statement->fetchColumn() > 0) {
            throw new DomainException('Không thể xóa vì còn dữ liệu liên quan. Hãy xử lý các bản ghi liên quan trước.');
        }
    }

    // Bản ghi không vướng ràng buộc thì xóa hẳn.
    $statement = db()->prepare($module['delete']);
    $statement->execute(['id' => $id]);
    if (!$statement->rowCount()) {
        throw new DomainException('Bản ghi đã được xóa trước đó.');
    }
    return 'Đã xóa ' . $module['singular'] . '.';
}
