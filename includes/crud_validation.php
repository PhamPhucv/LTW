<?php
declare(strict_types=1);

function validate_record(array $module, array $options, array $data): array
{
    $values = [];
    $errors = [];
    foreach ($module['fields'] as $name => $field) {
        $value = input($data, $name);
        $values[$name] = $value;
        if ($value === '') {
            if (!empty($field['required'])) {
                $errors[$name] = 'Vui lòng nhập/chọn ' . mb_strtolower($field['label'], 'UTF-8') . '.';
            }
            continue;
        }
        if (isset($field['max']) && text_length($value) > $field['max']) {
            $errors[$name] = 'Tối đa ' . $field['max'] . ' ký tự.';
        }
        if ($field['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[$name] = 'Email không hợp lệ.';
        }
        if ($field['type'] === 'tel' && !preg_match('/^\+?[0-9][0-9 .\-]{7,18}[0-9]$/D', $value)) {
            $errors[$name] = 'Điện thoại gồm 9–20 ký tự, chỉ dùng số, dấu + đầu chuỗi, dấu cách, chấm hoặc gạch ngang.';
        }
        if ($field['type'] === 'date' && (!valid_date($value) || (!empty($field['past']) && $value > date('Y-m-d')))) {
            $errors[$name] = 'Ngày không hợp lệ hoặc nằm trong tương lai.';
        }
        if ($field['type'] === 'select') {
            $allowed = isset($field['source']) ? array_map('strval', array_column($options[$name], 'id')) : array_map('strval', array_keys($field['options']));
            if (!in_array($value, $allowed, true)) {
                $errors[$name] = 'Lựa chọn không tồn tại. Vui lòng chọn lại.';
            }
        }
        if ($name === 'gia') {
            $cents = money_cents($value);
            if ($cents === null || $cents < 1 || $cents > 99999999999) {
                $errors[$name] = 'Giá phải từ 0,01 đến 999.999.999,99 đồng, tối đa 2 số lẻ.';
            }
        }
        if ($name === 'so_luong' && (positive_int($value) === null || (int) $value > 100000)) {
            $errors[$name] = 'Số lượng phải là số nguyên từ 1 đến 100.000.';
        }
    }
    return [$values, $errors];
}

class EditConflictException extends DomainException {}

// Chữ ký snapshot gắn với phiên đăng nhập, bảng và toàn bộ dữ liệu có thể sửa.
// Không cần thêm cột/bảng; mỗi tab giữ chữ ký riêng trong biểu mẫu.
function record_version(array $module, array $record): string
{
    $columns = array_merge(['id'], array_keys($module['fields']), ['tong_tien', 'ngay_tao']);
    $snapshot = ['table' => $module['table']];
    foreach ($columns as $column) {
        $snapshot[$column] = isset($record[$column]) ? (string) $record[$column] : null;
    }
    return hash_hmac('sha256', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), csrf_token());
}

// Khi sửa, đọc lại dòng trong giao dịch để tránh ghi đè thay đổi từ tab khác.
function lock_record(PDO $connection, array $module, int $id, string $version): array
{
    $lock = $connection->prepare('SELECT * FROM `' . $module['table'] . '` WHERE id = :id FOR UPDATE');
    $lock->execute(['id' => $id]);
    $current = $lock->fetch();
    if (!$current) {
        throw new EditConflictException('Bản ghi đã bị xóa bởi một phiên khác. Vui lòng trở về danh sách.');
    }
    if (!hash_equals(record_version($module, $current), $version)) {
        throw new EditConflictException('Bản ghi đã thay đổi hoặc biểu mẫu đã hết hiệu lực. Vui lòng tải lại bản mới nhất trước khi sửa; chưa có dữ liệu nào bị ghi đè.');
    }
    return $current;
}

// Đơn hàng do PHP tính tiền, không nhận tổng tiền do trình duyệt gửi lên.
function order_total(PDO $connection, array $values, ?array $existing): string
{
    if ($existing && (int) $existing['id_san_pham'] === (int) $values['id_san_pham'] && (int) $existing['so_luong'] === (int) $values['so_luong']) {
        return $existing['tong_tien'];
    }
    $statement = $connection->prepare('SELECT gia FROM san_pham WHERE id = :id FOR UPDATE');
    $statement->execute(['id' => $values['id_san_pham']]);
    $price = $statement->fetchColumn();
    if ($price === false) {
        throw new DomainException('Sản phẩm không còn tồn tại.');
    }
    $cents = money_cents((string) $price);
    $quantity = (int) $values['so_luong'];
    if ($cents === null || $cents < 1 || $cents > intdiv(999999999999999, $quantity)) {
        throw new DomainException('Tổng tiền vượt giới hạn 9.999.999.999.999,99 đồng. Hãy giảm số lượng.');
    }
    return decimal_money($cents * $quantity);
}
