<?php
declare(strict_types=1);

class HttpError extends RuntimeException
{
    public int $status;
    public array $details;
    public function __construct(string $message, int $status = 422, array $details = [])
    {
        parent::__construct($message); $this->status = $status; $this->details = $details;
    }
}

function base_url(string $path = ''): string
{
    $configured = getenv('APP_BASE_PATH');
    if ($configured !== false) { return rtrim($configured, '/') . '/' . ltrim($path, '/'); }
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $base = preg_replace('~/(?:admin|api/public|api/admin|includes|includes/api|includes/diagnostics|donhang)/[^/]+$~', '', $script, -1, $count);
    if (!$count) {
        $dir = str_replace('\\', '/', dirname($script));
        $base = ($dir === '/' || $dir === '.') ? '' : $dir;
    }
    $base = str_replace('\\', '/', $base);
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function demo_mode(): bool
{
    static $mode = null;
    if ($mode !== null) { return $mode; }
    $env = getenv('CRM_DEMO_MODE');
    if ($env !== false && $env !== '') {
        return $mode = in_array(strtolower(trim((string) $env)), ['1', 'true', 'yes', 'on'], true);
    }
    if (defined('CRM_DEMO_MODE')) {
        return $mode = (bool) CRM_DEMO_MODE;
    }
    $cfgFile = dirname(__DIR__) . '/config/demo.php';
    if (is_file($cfgFile)) {
        try {
            $cfg = include $cfgFile;
            if (is_array($cfg) && isset($cfg['demo_mode'])) {
                return $mode = (bool) $cfg['demo_mode'];
            }
        } catch (Throwable $e) {}
    }
    return $mode = false;
}

function private_storage(string $folder = ''): string
{
    $project = realpath(dirname(__DIR__));
    if ($project === false) { throw new RuntimeException('Không thể xác định thư mục dự án.'); }
    $project = rtrim($project, DIRECTORY_SEPARATOR);
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $configured = getenv('CRM_STORAGE');
    $root = $configured !== false && trim($configured) !== '' ? $configured : dirname($project) . DIRECTORY_SEPARATOR . 'crm-private';
    $inside = static function (string $path, string $parent): bool {
        $path = strtolower(rtrim(str_replace('\\', '/', $path), '/'));
        $parent = strtolower(rtrim(str_replace('\\', '/', $parent), '/'));
        return $path === $parent || str_starts_with($path . '/', $parent . '/');
    };
    $explicit = $configured !== false && trim($configured) !== '';
    if ($explicit) {
        $root = rtrim($root, DIRECTORY_SEPARATOR);
        if (!is_dir($root) && !@mkdir($root, 0700, true) && !is_dir($root)) {
            throw new RuntimeException('CRM_STORAGE is unavailable; configure a writable private storage directory.');
        }
    }
    $resolved = realpath($root);
    if ($resolved === false) {
        $parent = realpath(dirname($root));
        $resolved = $parent === false ? false : $parent . DIRECTORY_SEPARATOR . basename($root);
    }
    $unsafe = $resolved === false || $inside($resolved, $project) || ($docRoot !== false && $inside($resolved, $docRoot));
    if ($unsafe && $explicit) { throw new RuntimeException('CRM_STORAGE must be outside the project and web document root.'); }
    if (!$unsafe && !is_dir($root) && !@mkdir($root, 0700, true) && !is_dir($root)) { $unsafe = true; }
    if (!$unsafe) {
        $probe = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.crm-write-check-' . bin2hex(random_bytes(8));
        $writable = @file_put_contents($probe, 'ok', LOCK_EX) !== false;
        if ($writable) { @unlink($probe); } else { $unsafe = true; }
    }
    if ($unsafe) {
        if ($explicit) { throw new RuntimeException('CRM_STORAGE is not writable; configure a writable private storage directory.'); }
        error_log('CRM private storage fallback selected: verify that the project-local storage is denied by Apache and the PHP router.');
        if (PHP_SAPI !== 'cli' && !defined('CRM_ROUTER') && !(str_starts_with(PHP_SAPI, 'apache') && getenv('CRM_ALLOW_PROTECTED_STORAGE') === '1')) {
            error_log('CRM private storage fallback refused: use protected php -S router or set CRM_ALLOW_PROTECTED_STORAGE=1 after verifying Apache access-deny rules.');
            throw new RuntimeException('Private storage fallback is not enabled for this web server. Configure external CRM_STORAGE.');
        }
        $root = $project . DIRECTORY_SEPARATOR . '.private-storage';
        if (!is_dir($root) && !@mkdir($root, 0700, true) && !is_dir($root)) {
            throw new RuntimeException('Không thể tạo storage riêng.');
        }
    }
    $resolvedRoot = realpath($root);
    if ($resolvedRoot === false) { throw new RuntimeException('Không thể xác định storage riêng.'); }
    if ($inside($resolvedRoot, $project)) {
        $deny = "Options -Indexes\nRequire all denied\n";
        $router = "<?php\nhttp_response_code(404);\nexit;\n";
        foreach (['.htaccess' => $deny, 'index.php' => $router] as $name => $contents) {
            $target = $resolvedRoot . DIRECTORY_SEPARATOR . $name;
            if ((!is_file($target) || file_get_contents($target) !== $contents) && @file_put_contents($target, $contents, LOCK_EX) === false) {
                throw new RuntimeException('Không thể bảo vệ storage riêng.');
            }
        }
    }
    if ($folder !== '' && (str_contains($folder, '..') || str_contains($folder, '/') || str_contains($folder, chr(92)) || str_contains($folder, chr(0)))) {
        throw new RuntimeException('Tên thư mục storage không hợp lệ.');
    }
    $path = $folder === '' ? $resolvedRoot : $resolvedRoot . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($path) && !@mkdir($path, 0700, true) && !is_dir($path)) { throw new RuntimeException('Không thể tạo storage riêng.'); }
    $resolvedPath = realpath($path);
    if ($resolvedPath === false || !$inside($resolvedPath, $resolvedRoot)) {
        throw new RuntimeException('Storage subdirectory resolves outside private storage.');
    }
    return $resolvedPath;
}

function audit_event(string $action, array $context = []): void
{
    $record = ['time' => date(DATE_ATOM), 'actor' => $_SESSION['user']['id'] ?? null, 'action' => $action, 'context' => $context];
    $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
    if (file_put_contents(private_storage('logs') . '/' . date('Y-m-d') . '.jsonl', $line, FILE_APPEND | LOCK_EX) === false) {
        error_log('Không thể ghi audit log: ' . $action);
    }
}

// Bộ đếm IP và tài khoản dùng flock; kết hợp chặn theo IP và theo định danh tài khoản để chống brute-force phân tán.
function throttle(string $scope, int $limit, int $seconds, bool $consume = true, string $identifier = ''): void
{
    $keys = [$scope . '|ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'cli')];
    if ($identifier !== '') {
        $keys[] = $scope . '|id:' . mb_strtolower(trim($identifier), 'UTF-8');
    }
    foreach ($keys as $rawKey) {
        $key = hash('sha256', $rawKey);
        $file = fopen(private_storage('limits') . '/' . $key . '.json', 'c+');
        if (!$file || !flock($file, LOCK_EX)) { throw new HttpError('Không kiểm tra được giới hạn truy cập.', 503); }
        try {
            $state = json_decode(stream_get_contents($file) ?: '{}', true) ?: [];
            $now = time();
            if (($state['until'] ?? 0) <= $now) { $state = ['count' => 0, 'until' => $now + $seconds]; }
            if ($state['count'] >= $limit) {
                header('Retry-After: ' . max(1, $state['until'] - $now));
                throw new HttpError('Quá nhiều yêu cầu thử sai. Vui lòng thử lại sau ' . max(1, $state['until'] - $now) . ' giây.', 429);
            }
            if ($consume) {
                ++$state['count'];
                // Khóa đủ thời lượng kể từ lần sai cuối đạt ngưỡng.
                if ($state['count'] === $limit) { $state['until'] = $now + $seconds; }
                rewind($file); ftruncate($file, 0); fwrite($file, json_encode($state)); fflush($file);
            }
        } finally { flock($file, LOCK_UN); fclose($file); }
    }
}

function normalize_phone(string $phone): string
{
    $phone = preg_replace('/[ .\\-]/', '', trim($phone));
    return str_starts_with($phone, '+84') ? '0' . substr($phone, 3) : $phone;
}

function json_response(bool $success, string $message, array $data = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(compact('success', 'message', 'data'), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function request_post(): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); throw new HttpError('Chỉ hỗ trợ POST.', 405); }
    if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        $body = file_get_contents('php://input', false, null, 0, 262145);
        if (strlen($body) > 262144) { throw new HttpError('Yêu cầu quá lớn.', 413); }
        $data = json_decode($body, true);
        if (!is_array($data)) { throw new HttpError('JSON không hợp lệ.', 400); }
    } else { $data = $_POST; }
    if (!hash_equals(csrf_token(), input($data, 'csrf_token'))) { throw new HttpError('Phiên biểu mẫu không hợp lệ. Hãy tải lại trang.', 403); }
    return $data;
}

function signed_value(array $value): string
{
    return hash_hmac('sha256', json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), csrf_token());
}

function authorized(string $permission): void
{
    require_login();
    if (($_SESSION['user']['vai_tro'] ?? '') === 'admin') { return; }
    if (!in_array($permission, ['orders.read', 'orders.update', 'orders.print', 'password'], true)) {
        throw new HttpError('Tài khoản nhân viên không có quyền thực hiện chức năng này.', 403);
    }
}

function check_login_limits(string $identifier = ''): void
{
    if (($_SESSION['login_block_until'] ?? 0) > time()) {
        header('Retry-After: ' . ($_SESSION['login_block_until'] - time()));
        throw new HttpError('Đăng nhập sai quá 5 lần. Vui lòng chờ 5 phút.', 429);
    }
    if (($_SESSION['login_block_until'] ?? 0) !== 0) { unset($_SESSION['login_fails'], $_SESSION['login_block_until']); }
    throttle('login-failure', 5, 300, false, $identifier);
}

function failed_login(string $identifier = ''): void
{
    $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
    if ($_SESSION['login_fails'] >= 5) { $_SESSION['login_block_until'] = time() + 300; }
    throttle('login-failure', 5, 300, true, $identifier);
    audit_event('login_failed', ['identifier' => $identifier !== '' ? hash('sha256', $identifier) : null]);
}
