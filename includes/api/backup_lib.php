<?php
declare(strict_types=1);

// Xuất đúng năm bảng vào một database trống đã được người dùng lựa chọn.
function export_database(PDO $connection): string
{
    $tables = ['tai_khoan', 'nhom_khach_hang', 'khach_hang', 'san_pham', 'don_hang'];
    if ($connection->inTransaction()) {
        throw new RuntimeException('Không thể backup bên trong transaction đang mở.');
    }
    $connection->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $connection->beginTransaction();
    try {
        $sql = "-- Backup Khách Hàng 360. Chứa dữ liệu riêng tư: không chia sẻ công khai.\nSET NAMES utf8mb4;\nSET time_zone = '+07:00';\n";
        foreach ($tables as $table) {
            $definition = $connection->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
            $sql .= $definition[1] . ";\n\n";
        }
        $sql .= "START TRANSACTION;\n";
        foreach ($tables as $table) {
            $statement = $connection->query("SELECT * FROM `{$table}` ORDER BY id");
            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                $columns = implode('`, `', array_keys($row));
                $values = array_map(static fn($value) => $value === null ? 'NULL' : $connection->quote((string) $value), array_values($row));
                $sql .= "INSERT INTO `{$table}` (`{$columns}`) VALUES (" . implode(', ', $values) . ");\n";
            }
        }
        $connection->commit();
        return $sql . "COMMIT;\n";
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}
