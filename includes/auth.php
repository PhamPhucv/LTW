<?php
declare(strict_types=1);

// Chỉ dùng cookie cho session, không đưa mã phiên vào URL.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/platform.php';
if (!defined('CRM_ENTRY')) { define('CRM_ENTRY', true); }

// Kiểm tra timeout phiên do không hoạt động (Idle Timeout: 30 phút = 1800 giây)
if (!empty($_SESSION['user']) || !empty($_SESSION['customer'])) {
    $now = time();
    $lastActivity = $_SESSION['last_activity'] ?? $now;
    if ($now - $lastActivity > 1800) {
        unset($_SESSION['user'], $_SESSION['customer'], $_SESSION['auth_fingerprint'], $_SESSION['customer_fingerprint']);
        session_regenerate_id(true);
        $_SESSION['flash'] = ['message' => 'Phiên đăng nhập đã hết hạn sau 30 phút không hoạt động.', 'type' => 'warning'];
    }
    $_SESSION['last_activity'] = $now;
}

// Không hiển thị thông tin kết nối hoặc stack trace cho người truy cập.
set_exception_handler(function (Throwable $exception): void {
    error_log((string) $exception);
    $status = $exception instanceof HttpError ? $exception->status : 500;
    $message = $exception instanceof HttpError ? $exception->getMessage() : ($exception instanceof PDOException ? 'Lỗi kết nối cơ sở dữ liệu MySQL. Vui lòng kiểm tra dịch vụ MySQL và file config/db.php.' : 'Không thể xử lý yêu cầu. Vui lòng thử lại sau.');
    if (defined('CRM_API')) { json_response(false, $message, $exception instanceof HttpError ? $exception->details : [], $status); }
    http_response_code($status);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Lỗi hệ thống</title>';
    echo '<h1>Không thể xử lý yêu cầu</h1><p>Vui lòng kiểm tra MySQL, cấu hình kết nối và việc import database.sql. Chi tiết đã được ghi vào PHP error log.</p><a href="index.php">Về trang chủ</a></html>';
});

function require_login(): void
{
    if (!empty($_SESSION['user'])) {
        $query = db()->prepare('SELECT id, ho_ten, ten_dang_nhap, vai_tro, mat_khau FROM tai_khoan WHERE id = ?');
        $query->execute([$_SESSION['user']['id']]);
        $account = $query->fetch();
        if ($account && hash_equals($_SESSION['auth_fingerprint'] ?? '', hash('sha256', $account['mat_khau']))) {
            unset($account['mat_khau']); $_SESSION['user'] = $account; return;
        }
        unset($_SESSION['user'], $_SESSION['auth_fingerprint']);
    }
    if (defined('CRM_API')) { throw new HttpError('Vui lòng đăng nhập lại.', 401); }
    redirect(base_url('login.php'));
}

function attempt_login(string $username, string $password): bool
{
    $statement = db()->prepare('SELECT id, ten_dang_nhap, mat_khau, ho_ten, vai_tro FROM tai_khoan WHERE ten_dang_nhap = :username LIMIT 1');
    $statement->execute(['username' => $username]);
    $account = $statement->fetch();
    $hash = $account['mat_khau'] ?? '$2y$10$oeiXQA.yr0oZlo0XbKjpbeIYzpZYB03pT9xLoD1eDnpVYsmO0KZkm';
    $valid = password_verify($password, $hash);
    if (!$account || !$valid) { return false; }
    session_regenerate_id(true);
    $_SESSION['auth_fingerprint'] = hash('sha256', $account['mat_khau']);
    unset($_SESSION['login_fails'], $_SESSION['login_block_until']);
    unset($account['mat_khau']);
    $_SESSION['user'] = $account;
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return true;
}

// =========================================================================
// QUẢN LÝ PHIÊN & ĐĂNG NHẬP DÀNH RIÊNG CHO KHÁCH HÀNG (CUSTOMER AUTH)
// =========================================================================

function current_customer(): ?array
{
    if (empty($_SESSION['customer']['id'])) {
        return null;
    }
    static $verifiedCustomer = null;
    if ($verifiedCustomer !== null) {
        return $verifiedCustomer;
    }
    try {
        $query = db()->prepare('SELECT id, ho_ten, email, so_dien_thoai, dia_chi, ngay_sinh, gioi_tinh, id_nhom, trang_thai, mat_khau, tong_chi_tieu, hang_thanh_vien FROM khach_hang WHERE id = ?');
        $query->execute([$_SESSION['customer']['id']]);
        $customer = $query->fetch();
        if (!$customer || ($customer['trang_thai'] ?? 'hoat_dong') !== 'hoat_dong') {
            unset($_SESSION['customer'], $_SESSION['customer_fingerprint']);
            return null;
        }
        if (!empty($_SESSION['customer_fingerprint']) && !empty($customer['mat_khau'])) {
            if (!hash_equals($_SESSION['customer_fingerprint'], hash('sha256', (string) $customer['mat_khau']))) {
                unset($_SESSION['customer'], $_SESSION['customer_fingerprint']);
                return null;
            }
        }
        unset($customer['mat_khau']);
        $customer['tier_info'] = customer_tier_info((float) ($customer['tong_chi_tieu'] ?? 0));
        $_SESSION['customer'] = $customer;
        $verifiedCustomer = $customer;
        return $customer;
    } catch (Throwable $e) {
        return null;
    }
}

function customer_refresh_tier(int $customerId): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(tong_tien), 0) FROM don_hang WHERE id_khach_hang = ? AND trang_thai = "hoan_thanh"');
    $stmt->execute([$customerId]);
    $totalSpent = (float) $stmt->fetchColumn();
    $tierInfo = customer_tier_info($totalSpent);

    $up = $pdo->prepare('UPDATE khach_hang SET tong_chi_tieu = ?, hang_thanh_vien = ? WHERE id = ?');
    $up->execute([$totalSpent, $tierInfo['tier'], $customerId]);
    return $tierInfo;
}

function require_customer_login(): array
{
    $customer = current_customer();
    if (!$customer) {
        if (defined('CRM_API')) {
            throw new HttpError('Vui lòng đăng nhập tài khoản khách hàng để tiếp tục.', 401);
        }
        redirect(base_url('index.php?page=login'));
    }
    return $customer;
}

function attempt_customer_login(string $identifier, string $password): array
{
    $ident = trim($identifier);
    $query = db()->prepare('SELECT id, ho_ten, email, so_dien_thoai, dia_chi, ngay_sinh, gioi_tinh, id_nhom, trang_thai, mat_khau FROM khach_hang WHERE (email = :id1 OR so_dien_thoai = :id2) AND trang_thai <> "da_xoa" LIMIT 1');
    $query->execute(['id1' => strtolower($ident), 'id2' => normalize_phone($ident)]);
    $customer = $query->fetch();

    $dummyHash = '$2y$10$oeiXQA.yr0oZlo0XbKjpbeIYzpZYB03pT9xLoD1eDnpVYsmO0KZkm';
    $hash = (!empty($customer) && !empty($customer['mat_khau'])) ? $customer['mat_khau'] : $dummyHash;
    $valid = password_verify($password, $hash);

    if (!$customer || empty($customer['mat_khau']) || !$valid) {
        return ['success' => false, 'message' => 'Email/Số điện thoại hoặc mật khẩu không chính xác.'];
    }

    if (($customer['trang_thai'] ?? '') === 'bi_khoa') {
        return ['success' => false, 'message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị/CSKH.'];
    }

    session_regenerate_id(true);
    $_SESSION['customer_fingerprint'] = hash('sha256', (string) $customer['mat_khau']);
    unset($customer['mat_khau']);
    $_SESSION['customer'] = $customer;
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    audit_event('customer_login_success', ['id' => $customer['id']]);

    return ['success' => true, 'customer' => $customer];
}

function customer_logout(): void
{
    audit_event('customer_logout', ['id' => $_SESSION['customer']['id'] ?? null]);
    unset($_SESSION['customer'], $_SESSION['customer_fingerprint']);
    session_regenerate_id(true);
}
