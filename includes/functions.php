<?php
declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $source, string $key, string $default = ''): string
{
    return isset($source[$key]) && is_scalar($source[$key]) ? trim((string) $source[$key], " \t\n\r\x0B") : $default;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function url(string $page, string $action = 'list', array $parameters = []): string
{
    return 'index.php?' . http_build_query(array_merge(['page' => $page, 'action' => $action], $parameters));
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), input($_POST, 'csrf_token'))) {
        http_response_code(403);
        exit('Phiên biểu mẫu không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function positive_int(string $value): ?int
{
    $result = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $result === false ? null : $result;
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : preg_match_all('/./us', $value);
}

function valid_date(string $value): bool
{
    // Chặn ký tự NUL và sai định dạng trước khi parser có thể ném ValueError.
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

// Tính tiền bằng số nguyên (đơn vị 1/100 đồng), tránh sai số float khi lưu.
function money_cents(string $value): ?int
{
    if (!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $value)) {
        return null;
    }
    $parts = explode('.', $value);
    return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
}

function decimal_money(int $cents): string
{
    return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
}

function money($value): string
{
    // PDO trả DECIMAL dưới dạng chuỗi; không chuyển qua float, kể cả SUM lớn.
    if (!preg_match('/\A(-?)([0-9]+)(?:\.([0-9]{1,2}))?\z/', (string) $value, $parts)) {
        throw new InvalidArgumentException('Giá trị tiền phải là chuỗi thập phân tối đa 2 số lẻ.');
    }
    $integer = ltrim($parts[2], '0') ?: '0';
    $fraction = str_pad($parts[3] ?? '', 2, '0');
    $sign = $integer === '0' && $fraction === '00' ? '' : $parts[1];
    $grouped = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $integer);
    return $sign . $grouped . ($fraction === '00' ? '' : ',' . $fraction) . ' đ';
}

function order_statuses(): array
{
    return ['cho_xac_nhan' => 'Chờ xử lý', 'dang_xu_ly' => 'Đang giao', 'hoan_thanh' => 'Hoàn thành', 'da_huy' => 'Hủy'];
}

function customer_tier_info(float|string $totalSpent): array
{
    $spent = (float) $totalSpent;
    if ($spent >= 5000000) {
        return [
            'tier' => 'vip',
            'label' => 'VIP',
            'discount_percent' => 10,
            'total_spent' => $spent,
            'next_tier' => null,
            'next_label' => null,
            'next_threshold' => null,
            'needed_amount' => 0.0,
            'progress_percent' => 100,
            'badge_class' => 'text-bg-danger text-white',
            'badge_color' => '#dc3545',
            'icon' => 'bi-gem',
        ];
    }
    if ($spent >= 2000000) {
        $needed = 5000000 - $spent;
        $progress = round((($spent - 2000000) / (5000000 - 2000000)) * 100);
        return [
            'tier' => 'vang',
            'label' => 'Vàng',
            'discount_percent' => 5,
            'total_spent' => $spent,
            'next_tier' => 'vip',
            'next_label' => 'VIP',
            'next_threshold' => 5000000.0,
            'needed_amount' => max(0.0, (float) $needed),
            'progress_percent' => (int) min(100, max(0, $progress)),
            'badge_class' => 'text-bg-warning text-dark',
            'badge_color' => '#ffc107',
            'icon' => 'bi-award-fill',
        ];
    }
    if ($spent >= 500000) {
        $needed = 2000000 - $spent;
        $progress = round((($spent - 500000) / (2000000 - 500000)) * 100);
        return [
            'tier' => 'bac',
            'label' => 'Bạc',
            'discount_percent' => 2,
            'total_spent' => $spent,
            'next_tier' => 'vang',
            'next_label' => 'Vàng',
            'next_threshold' => 2000000.0,
            'needed_amount' => max(0.0, (float) $needed),
            'progress_percent' => (int) min(100, max(0, $progress)),
            'badge_class' => 'text-bg-info text-dark',
            'badge_color' => '#0dcaf0',
            'icon' => 'bi-shield-check',
        ];
    }
    $needed = 500000 - $spent;
    $progress = round(($spent / 500000) * 100);
    return [
        'tier' => 'dong',
        'label' => 'Đồng',
        'discount_percent' => 0,
        'total_spent' => $spent,
        'next_tier' => 'bac',
        'next_label' => 'Bạc',
        'next_threshold' => 500000.0,
        'needed_amount' => max(0.0, (float) $needed),
        'progress_percent' => (int) min(100, max(0, $progress)),
        'badge_class' => 'text-bg-secondary text-white',
        'badge_color' => '#6c757d',
        'icon' => 'bi-shield',
    ];
}

function customer_tier_badge(string $tier): string
{
    $tiers = [
        'vip' => ['danger text-white', 'gem', 'VIP (-10%)'],
        'vang' => ['warning text-dark', 'award-fill', 'Vàng (-5%)'],
        'bac' => ['info text-dark', 'shield-check', 'Bạc (-2%)'],
        'dong' => ['secondary text-white', 'shield', 'Đồng'],
    ];
    [$color, $icon, $label] = $tiers[$tier] ?? ['secondary text-white', 'shield', 'Đồng'];
    return '<span class="badge text-bg-' . $color . '"><i class="bi bi-' . $icon . ' me-1"></i>' . $label . '</span>';
}

function status_badge(string $status): string
{
    $styles = [
        'hoat_dong' => ['success', 'Hoạt động'],
        'bi_khoa' => ['warning', 'Bị khóa'],
        'da_xoa' => ['secondary', 'Đã xóa'],
    ];
    if (isset($styles[$status])) {
        [$color, $label] = $styles[$status];
        return '<span class="badge text-bg-' . $color . '">' . e($label) . '</span>';
    }
    $styles = ['cho_xac_nhan' => ['warning', 'clock'], 'dang_xu_ly' => ['primary', 'arrow-repeat'], 'hoan_thanh' => ['success', 'check-circle'], 'da_huy' => ['secondary', 'x-circle']];
    [$color, $icon] = $styles[$status] ?? ['secondary', 'question-circle'];
    return '<span class="badge text-bg-' . $color . '"><i class="bi bi-' . $icon . ' me-1" aria-hidden="true"></i>' . e(order_statuses()[$status] ?? $status) . '</span>';
}

function pagination(int $total, int $current, string $page, array $parameters = []): void
{
    $pages = max(1, (int) ceil($total / 10));
    echo '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"><small class="text-secondary">' . e($total) . ' bản ghi · Trang ' . e($current) . '/' . e($pages) . '</small>';
    if ($pages > 1) {
        $action = $parameters['action'] ?? 'list';
        unset($parameters['action']);
        echo '<nav aria-label="Phân trang"><ul class="pagination pagination-sm mb-0">';
        $numbers = array_unique(array_merge([1], range(max(1, $current - 2), min($pages, $current + 2)), [$pages]));
        $previous = 0;
        foreach ($numbers as $number) {
            if ($previous && $number > $previous + 1) {
                echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            echo '<li class="page-item' . ($number === $current ? ' active' : '') . '"><a class="page-link"' . ($number === $current ? ' aria-current="page"' : '') . ' href="' . e(url($page, $action, array_merge($parameters, ['p' => $number]))) . '">' . $number . '</a></li>';
            $previous = $number;
        }
        echo '</ul></nav>';
    }
    echo '</div>';
}

function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}
