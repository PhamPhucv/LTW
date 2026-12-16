<?php
declare(strict_types=1);

function db_password(): string
{
    if (getenv('BTL_EMPTY_PASSWORD') === '1') {
        return '';
    }
    return getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
}

/**
 * Kết nối Cơ sở dữ liệu MySQL bằng PDO.
 * Cấu hình mặc định cho XAMPP (host: localhost, user: root, password: '').
 */
function db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = getenv('DB_HOST') ?: 'localhost';
    $port = getenv('DB_PORT') ?: '3306';
    $database = getenv('DB_NAME') ?: 'quan_ly_khach_hang';
    $username = getenv('DB_USER') ?: 'root';
    $password = db_password();

    $connection = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Đồng bộ múi giờ với PHP
    $connection->exec("SET time_zone = '+07:00'");

    return $connection;
}
