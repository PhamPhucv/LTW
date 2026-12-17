<?php
// Chỉ chạy từ chay_du_an.bat, không cho phép gọi qua website.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../../config/db.php';

function stopStartup(string $message): void
{
    echo "[!] $message\n";
    exit(1);
}

function listening(int $port): bool
{
    $socket = @fsockopen('127.0.0.1', $port, $errno, $error, 0.3);
    if (!$socket) return false;
    fclose($socket);
    return true;
}

if (PHP_VERSION_ID < 80000) stopStartup('Cần PHP 8 trở lên. Hãy cài XAMPP 8.2.');
foreach (['pdo_mysql', 'mbstring', 'fileinfo'] as $extension) {
    if (!extension_loaded($extension)) stopStartup("Hãy bật $extension trong php.ini của XAMPP.");
}

// Chỉ tự bật MySQL trên máy này và đúng cổng XAMPP.
$ini = getenv('XAMPP_HOME') . '/mysql/bin/my.ini';
$mysqlPort = 3306;
$inServer = false;
foreach (@file($ini) ?: [] as $line) {
    $line = trim($line);
    if (str_starts_with($line, '[')) $inServer = strtolower($line) === '[mysqld]';
    if ($inServer && preg_match('/^port\s*=\s*["\']?(\d+)/i', $line, $match)) {
        $mysqlPort = (int) $match[1];
    }
}
$port = (int) (getenv('DB_PORT') ?: $mysqlPort);
$host = getenv('DB_HOST') ?: '127.0.0.1';
$local = in_array($host, ['localhost', '127.0.0.1'], true);
$user = getenv('DB_USER') ?: 'root';
$name = getenv('DB_NAME') ?: 'quan_ly_khach_hang';
$private = in_array('--rieng', $argv, true);
if ($private) {
    require_once __DIR__ . '/private_db.php';
    [$port, $privatePass, $dataDir] = startPrivateDatabase();
    $local = true;
    $host = '127.0.0.1';
    $user = 'root';
    $name = 'quan_ly_khach_hang';
} elseif ($local && $port === $mysqlPort && !listening($port)) {
    if (!in_array('--wait', $argv, true)) exit(10);
    $deadline = time() + 25;
    while (!listening($port)) {
        if (time() >= $deadline) stopStartup("MySQL chưa mở cổng $port. Kiểm tra XAMPP Control Panel.");
        usleep(250000);
    }
}

// XAMPP mới dùng root không mật khẩu. Giữ cấu hình riêng nếu đã đặt DB_PASS.
$env = getenv();
$env['DB_PORT'] = (string) $port;
$env['DB_HOST'] = $host;
if ($private) {
    $env['DB_USER'] = $user;
    $env['DB_NAME'] = $name;
    $env['DB_PASS'] = $privatePass;
    $env['BTL_EMPTY_PASSWORD'] = '0';
}
$dsn = "mysql:host=$host;port=$port;charset=utf8mb4";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5];
try {
    $pdo = null;
    if ($private) {
        $pdo = new PDO($dsn, $user, $privatePass, $options);
        if (realpath($pdo->query('SELECT @@datadir')->fetchColumn()) !== realpath($dataDir)) {
            stopStartup('Sai thư mục dữ liệu MariaDB riêng. Đã dừng trước khi nhập SQL.');
        }
    } elseif ($local && $user === 'root' && getenv('DB_PASS') === false && db_password() !== '') {
        try {
            $pdo = new PDO($dsn, $user, '', $options);
            $env['BTL_EMPTY_PASSWORD'] = '1';
        } catch (PDOException $e) {
            if (!in_array($e->errorInfo[1] ?? 0, [1045, 1698], true)) throw $e;
        }
    }
    try {
        $pdo ??= new PDO($dsn, $user, db_password(), $options);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) !== 1045) throw $e;
        echo "[!] MySQL 1045. Không đăng nhập được với $user tại $host:$port.\n";
        exit(45); // BAT cho chọn nhập mật khẩu hoặc chạy database riêng.
    }

    // USE chỉ trả về 1049 nếu database không tồn tại. Không ghi đè khi chạy lại.
    try {
        $pdo->exec('USE `' . str_replace('`', '``', $name) . '`');
        echo "Đã tìm thấy $name. Giữ nguyên dữ liệu.\n";
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) !== 1049 || !$local || $name !== 'quan_ly_khach_hang') throw $e;
        $sql = @file_get_contents('database.sql');
        if (!$sql) stopStartup('Thiếu database.sql. Hãy sao chép đủ thư mục BTL.');
        echo "Đang tạo $name và nhập dữ liệu từ database.sql...\n";
        // CREATE phải thất bại nếu một cửa sổ khác vừa tạo database.
        $pdo->exec(str_replace('CREATE DATABASE IF NOT EXISTS', 'CREATE DATABASE', $sql));
    }
    $tables = ['tai_khoan', 'khach_hang', 'nhom_khach_hang', 'san_pham', 'don_hang',
               'so_dia_chi_khach_hang', 'dat_lai_mat_khau', 'xac_thuc_email'];
    $missing = array_diff($tables, $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    if ($missing) stopStartup('Không nhập đè. Database thiếu bảng ' . implode(', ', $missing));
    $pdo = null;
} catch (PDOException $e) {
    $code = $e->errorInfo[1] ?? $e->getCode();
    stopStartup("Lỗi MySQL $code tại $host:$port. Kiểm tra MySQL, DB_USER, DB_PASS và database $name.");
}

// Chọn cổng trống và đợi PHP sẵn sàng trước khi mở trình duyệt.
for ($web = 8088; $web <= 8100; $web++) {
    if (listening($web)) continue;
    $socket = @stream_socket_server("tcp://127.0.0.1:$web");
    if ($socket) {
        fclose($socket);
        break;
    }
}
if ($web > 8100) stopStartup('Các cổng 8088 đến 8100 đều bận.');
$address = "127.0.0.1:$web";
$server = proc_open([PHP_BINARY, '-S', $address, 'router.php'],
    [STDIN, STDOUT, STDERR], $pipes, null, $env);
if (!$server) stopStartup('Không khởi động được máy chủ PHP.');
for ($i = 0; $i < 30; $i++) {
    if (!proc_get_status($server)['running']) stopStartup('PHP đã dừng. Kiểm tra cổng web rồi chạy lại.');
    if (listening($web)) break;
    usleep(150000);
}
if ($i === 30) {
    proc_terminate($server);
    stopStartup('Máy chủ PHP chưa sẵn sàng.');
}
echo "Trang chủ http://$address/\nQuản trị http://$address/login.php\n";
echo "Tài khoản mẫu admin / DemoBTL@2026\nNhấn Ctrl+C để dừng web. Nếu dùng MySQL có sẵn, dịch vụ đó tiếp tục chạy.\n";
if (!getenv('BTL_NO_BROWSER')) {
    pclose(popen('start "" http://' . $address . '/', 'r'));
}
exit(proc_close($server));
