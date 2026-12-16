<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    require_login();
    authorized('manage');
    header('Content-Type: text/plain; charset=UTF-8');
    header('X-Robots-Tag: noindex, nofollow');
}

$checks = [];
$check = static function (string $name, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = [$name, $ok, $detail];
};
$check('PHP version', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION);
foreach (['pdo_mysql', 'fileinfo', 'mbstring', 'gd'] as $extension) {
    $check('Extension ' . $extension, extension_loaded($extension));
}
$check('Timezone', date_default_timezone_get() === 'Asia/Ho_Chi_Minh', date_default_timezone_get());

foreach (['uploads', 'private storage', 'logs'] as $label) {
    try {
        $directory = match ($label) {
            'uploads' => dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads',
            'private storage' => private_storage(),
            default => private_storage('logs'),
        };
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) { throw new RuntimeException('directory unavailable'); }
        $probe = $directory . DIRECTORY_SEPARATOR . '.crm-write-check-' . bin2hex(random_bytes(6));
        $written = file_put_contents($probe, 'ok', LOCK_EX) !== false;
        if (is_file($probe)) { unlink($probe); }
        $check('Writable ' . $label, $written);
    } catch (Throwable $error) {
        $check('Writable ' . $label, false);
    }
}
try {
    db()->query('SELECT 1');
    $check('Database connection', true);
} catch (Throwable $error) {
    $check('Database connection', false, $isCli ? $error->getMessage() : '');
}

$failed = false;
foreach ($checks as [$name, $ok, $detail]) {
    if (!$ok) { $failed = true; }
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $name . ($detail !== '' ? ': ' . $detail : '') . PHP_EOL;
}
if (!$isCli) {
    http_response_code($failed ? 503 : 200);
}
exit($failed ? 1 : 0);
