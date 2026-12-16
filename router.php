<?php
// Router for php -S: only known application routes and contained static assets are served.
define('CRM_ROUTER', true);

function crm_router_is_protected_path(string $uri): bool
{
    $decoded = rawurldecode($uri);
    if (str_contains($decoded, "\0") || str_contains($decoded, '\\')) { return true; }
    foreach (explode('/', $decoded) as $segment) {
        if ($segment === '.' || $segment === '..' || preg_match('/^(?:config|includes|khachhang|nhomkh|sanpham|donhang|pages|tools|tests|legacy|crm-private|\.private-storage|\.claude)$/i', $segment)) { return true; }
    }
    return false;
}

function crm_router_static_file(string $uri, string $root): ?string
{
    $decoded = rawurldecode($uri);
    if ($decoded === '' || $decoded[0] !== '/' || str_contains($decoded, "\0") || str_contains($decoded, '\\') || preg_match('/%[0-9a-f]{2}/i', $decoded)) { return null; }
    foreach (explode('/', $decoded) as $segment) {
        if ($segment === '.' || $segment === '..' || preg_match('/^(?:config|includes|khachhang|nhomkh|sanpham|donhang|pages|tools|tests|legacy|crm-private|\.private-storage|\.claude)$/i', $segment)) { return null; }
    }
    if (preg_match('/\.(?:php\d*|phtml|phar|cgi|pl|py|sh|sql|jsonl?|md|ini|env|log|htaccess)$/i', $decoded)) { return null; }
    if (!preg_match('/\.(?:css|js|svg|png|jpe?g|gif|webp|ico|woff2?|ttf)$/i', $decoded)) { return null; }
    $candidate = realpath($root . str_replace('/', DIRECTORY_SEPARATOR, $decoded));
    $base = realpath($root);
    if ($candidate === false || $base === false || !is_file($candidate)) { return null; }
    $candidateNorm = strtolower(str_replace('\\', '/', $candidate));
    $baseNorm = strtolower(rtrim(str_replace('\\', '/', $base), '/')) . '/';
    return str_starts_with($candidateNorm, $baseNorm) ? $candidate : null;
}

if (defined('CRM_ROUTER_TEST_ONLY')) { return; }
$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$rawPath = parse_url($rawUri, PHP_URL_PATH);
if (!is_string($rawPath) || $rawPath === '' || preg_match('/%(?![0-9a-f]{2})/i', $rawPath)) { http_response_code(400); exit('Bad request'); }
$uri = rawurldecode($rawPath);
if (crm_router_is_protected_path($uri)) { http_response_code(403); exit('Access denied'); }
if (str_contains($uri, "\0") || str_contains($uri, '\\')) { http_response_code(400); exit('Bad request'); }
// Các URL cũ vẫn hoạt động sau khi chuyển file. Chỉ nạp đường dẫn cố định.
$routes = [
    '/'                        => '/index.php',
    '/index.php'               => '/index.php',
    '/login.php'               => '/login.php',
    '/logout.php'              => '/logout.php',
    '/print.php'               => '/donhang/in.php',
    '/diagnostics/environment' => '/includes/diagnostics/check_env.php',
    '/diagnostics/phase3'      => '/includes/diagnostics/phase3_features_test.php',
    '/diagnostics/security'    => '/includes/diagnostics/security_attack_checklist.php',
];
if (isset($routes[$uri])) {
    require __DIR__ . $routes[$uri];
    exit;
}
if (preg_match('~^/admin(?:/|$)~', $uri)) {
    require __DIR__ . '/includes/quantri.php';
    exit;
}
if (preg_match('~^/api/(admin|public)(?:/|$)~', $uri, $match)) {
    require __DIR__ . '/includes/api/' . $match[1] . '.php';
    exit;
}
if (crm_router_static_file($uri, __DIR__) !== null) { return false; }
if (preg_match('/\.(?:php\d*|phtml|phar|cgi|pl|py|sh)$/i', $uri)) { http_response_code(403); exit('Access denied'); }
require __DIR__ . '/index.php';
