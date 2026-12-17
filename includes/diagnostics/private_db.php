<?php
// MariaDB riêng cho bài tập. Chỉ dùng khi người chạy BAT chọn chế độ này.
if (PHP_SAPI !== 'cli') exit;

function startPrivateDatabase(): array
{
    $bin = getenv('XAMPP_HOME') . '/mysql/bin';
    $install = $bin . '/mysql_install_db.exe';
    $server = $bin . '/mysqld.exe';
    if (!is_file($install) || !is_file($server)) {
        stopStartup('Cần XAMPP có MariaDB. Hãy kiểm tra thư mục mysql/bin của XAMPP.');
    }
    $base = getenv('LOCALAPPDATA');
    if (!$base) stopStartup('Không tìm thấy LOCALAPPDATA của Windows.');
    $dir = $base . '/KhachHang360/' . substr(hash('sha256', __DIR__), 0, 12);
    $data = $dir . '/data';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) stopStartup("Không tạo được $dir.");
    echo "Database riêng tại $dir\n";
    $lock = @fopen($dir . '/run.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        stopStartup('Database riêng đang được sử dụng. Hãy kiểm tra cửa sổ BAT đã mở.');
    }
    $key = $dir . '/mysql.key';
    $log = $dir . '/mysql.log';
    $io = [['file', 'NUL', 'r'], ['file', $log, 'a'], ['redirect', 1]];
    if (!is_dir($data)) {
        echo "Đang tạo MariaDB riêng cho lần chạy đầu...\n";
        $pass = bin2hex(random_bytes(24));
        if (file_put_contents($key, $pass) !== strlen($pass)) stopStartup('Không tạo được khóa riêng.');
        $init = proc_open([$install, '--silent', "--datadir=$data", "--password=$pass"], $io, $pipes);
        if (!$init || proc_close($init) !== 0) stopStartup("Không tạo được MariaDB. Xem $log");
    }
    $pass = @file_get_contents($key);
    if (!$pass || !preg_match('/^[0-9a-f]{48}$/D', $pass)) stopStartup('Thiếu khóa cho database riêng.');

    // Windows cấp cổng trống. Không dùng cấu hình hoặc thư mục dữ liệu MySQL hiện có.
    $socket = @stream_socket_server('tcp://127.0.0.1:0');
    if (!$socket) stopStartup('Không tìm thấy cổng trống cho MariaDB.');
    $port = (int) explode(':', stream_socket_get_name($socket, false))[1];
    fclose($socket);
    if ($port < 1) stopStartup('Không xác định được cổng MariaDB.');
    $process = proc_open([$server, '--no-defaults', "--datadir=$data", "--port=$port",
        '--bind-address=127.0.0.1', '--console'], $io, $pipes);
    if (!$process) stopStartup("Không chạy được MariaDB. Xem $log");
    register_shutdown_function(static function () use ($process, $lock, $port, $pass) {
        if (proc_get_status($process)['running']) {
            try {
                $db = new PDO("mysql:host=127.0.0.1;port=$port", 'root', $pass);
                $db->exec('SHUTDOWN');
            } catch (PDOException $e) {
                if (proc_get_status($process)['running']) proc_terminate($process);
            }
        }
        proc_close($process);
        fclose($lock);
    });
    for ($i = 0; $i < 125; $i++) {
        if (!proc_get_status($process)['running']) break;
        if (listening($port)) {
            echo "Đang dùng MariaDB riêng tại 127.0.0.1:$port\n";
            return [$port, $pass, $data];
        }
        usleep(200000);
    }
    stopStartup("MariaDB riêng chưa sẵn sàng. Xem $log");
}
