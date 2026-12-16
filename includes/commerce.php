<?php
declare(strict_types=1);

function customer_values(array $data): array
{
    $values = [];
    $errors = [];
    foreach (['ho_ten' => 100, 'email' => 150, 'dia_chi' => 255] as $key => $max) {
        $values[$key] = input($data, $key);
        if ($values[$key] === '' || text_length($values[$key]) > $max) { $errors[$key] = 'Bắt buộc, tối đa ' . $max . ' ký tự.'; }
    }
    // Kiểm tra họ tên: hỗ trợ đầy đủ ký tự chữ cái tiếng Việt có dấu, khoảng trắng, gạch nối
    if ($values['ho_ten'] !== '' && !preg_match('/^[\p{L}\s\.\-\']{2,100}$/u', $values['ho_ten'])) {
        $errors['ho_ten'] = 'Họ tên từ 2–100 ký tự chữ cái tiếng Việt hợp lệ.';
    }
    $values['email'] = strtolower($values['email']);
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Email không hợp lệ.'; }
    $values['so_dien_thoai'] = normalize_phone(input($data, 'so_dien_thoai'));
    if (!preg_match('/\A0[0-9]{9,10}\z/', $values['so_dien_thoai'])) { $errors['so_dien_thoai'] = 'SĐT Việt Nam gồm 10–11 số, bắt đầu bằng 0 hoặc +84.'; }
    $values['gioi_tinh'] = input($data, 'gioi_tinh', 'Khác');
    if (!in_array($values['gioi_tinh'], ['Nam', 'Nữ', 'Khác'], true)) { $errors['gioi_tinh'] = 'Giới tính không hợp lệ.'; }
    $values['ngay_sinh'] = input($data, 'ngay_sinh');
    if ($values['ngay_sinh'] !== '' && (!valid_date($values['ngay_sinh']) || $values['ngay_sinh'] > date('Y-m-d') || $values['ngay_sinh'] < '1900-01-01')) {
        $errors['ngay_sinh'] = 'Ngày sinh hợp lệ từ năm 1900 đến hiện tại.';
    }
    if ($errors) { throw new HttpError('Vui lòng kiểm tra thông tin.', 422, ['errors' => $errors]); }
    $values['ngay_sinh'] = $values['ngay_sinh'] ?: null;
    return $values;
}

function customer_for_checkout(array $values): int
{
    // Nếu khách hàng đã đăng nhập, gắn trực tiếp đơn hàng vào tài khoản hiện tại
    $logged = current_customer();
    if ($logged) {
        return (int) $logged['id'];
    }

    $query = db()->prepare('SELECT id, email, so_dien_thoai FROM khach_hang WHERE email = ? OR so_dien_thoai = ? FOR UPDATE');
    $query->execute([$values['email'], $values['so_dien_thoai']]);
    $matches = $query->fetchAll();
    if ($matches) {
        if (count($matches) !== 1 || strcasecmp($matches[0]['email'], $values['email']) !== 0 || $matches[0]['so_dien_thoai'] !== $values['so_dien_thoai']) {
            throw new HttpError('Thông tin liên hệ chưa khớp. Vui lòng kiểm tra hoặc đăng nhập tài khoản.', 409);
        }
        // Không cập nhật hồ sơ hiện có từ request anonymous.
        return (int) $matches[0]['id'];
    }
    $group = db()->query('SELECT id FROM nhom_khach_hang WHERE is_default = 1 ORDER BY id LIMIT 1 FOR UPDATE')->fetchColumn();
    if (!$group) { throw new HttpError('Chưa cấu hình nhóm khách mới. Vui lòng liên hệ quản trị.', 503); }
    $query = db()->prepare('INSERT INTO khach_hang (ho_ten,email,so_dien_thoai,dia_chi,ngay_sinh,gioi_tinh,id_nhom) VALUES (?,?,?,?,?,?,?)');
    $query->execute([$values['ho_ten'], $values['email'], $values['so_dien_thoai'], $values['dia_chi'], $values['ngay_sinh'], $values['gioi_tinh'], $group]);
    return (int) db()->lastInsertId();
}

function product_list(array $input): array
{
    $where = []; $params = [];
    $term = input($input, 'q');
    if ($term !== '') { $where[] = "ten_san_pham LIKE ? ESCAPE '!'"; $params[] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%'; }
    foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $operator) {
        $value = input($input, $key);
        if ($value !== '') {
            if (money_cents($value) === null) { throw new HttpError('Khoảng giá không hợp lệ.'); }
            $where[] = "gia {$operator} ?"; $params[] = $value;
        }
    }
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $sorts = ['newest' => 'id DESC', 'price_asc' => 'gia ASC, id DESC', 'price_desc' => 'gia DESC, id DESC', 'name' => 'ten_san_pham ASC, id DESC'];
    $sort = $sorts[input($input, 'sort', 'newest')] ?? $sorts['newest'];
    $count = db()->prepare('SELECT COUNT(*) FROM san_pham' . $sqlWhere); $count->execute($params); $total = (int) $count->fetchColumn();
    $size = input($input, 'suggest') === '1' ? 6 : 12;
    $page = min(positive_int(input($input, 'p')) ?? 1, max(1, (int) ceil($total / $size)));
    $query = db()->prepare('SELECT id, ten_san_pham, gia, mo_ta, hinh_anh FROM san_pham' . $sqlWhere . ' ORDER BY ' . $sort . ' LIMIT ' . $size . ' OFFSET ' . (($page - 1) * $size));
    $query->execute($params);
    return ['items' => $query->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / $size))];
}

function cart_quote(bool $lock = false): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        return [
            'items' => [],
            'subtotal' => '0.00',
            'discount_percent' => 0,
            'discount_amount' => '0.00',
            'total' => '0.00',
            'tier_info' => null,
            'quote' => '',
            'expires' => 0
        ];
    }
    ksort($cart, SORT_NUMERIC);
    $query = db()->prepare('SELECT id,ten_san_pham,gia,hinh_anh FROM san_pham WHERE id IN (' . implode(',', array_fill(0, count($cart), '?')) . ') ORDER BY id' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute(array_keys($cart)); $products = $query->fetchAll();
    if (count($products) !== count($cart)) { throw new HttpError('Một sản phẩm đã bị xóa. Hãy xóa giỏ và chọn lại.', 409); }
    $total = 0; $items = []; $signature = [];
    foreach ($products as $product) {
        $qty = (int) $cart[$product['id']];
        $cents = money_cents((string) $product['gia']);
        if ($cents === null || $qty < 1 || $qty > 100000 || $cents > intdiv(999999999999999, $qty)) { throw new HttpError('Số lượng hoặc tổng tiền vượt giới hạn.'); }
        $amount = $cents * $qty;
        if ($total > 999999999999999 - $amount) { throw new HttpError('Tổng giỏ vượt giới hạn.'); }
        $total += $amount;
        $items[] = array_merge($product, ['so_luong' => $qty, 'tong_tien' => decimal_money($amount)]);
        $signature[] = [(string) $product['id'], (string) $product['gia'], (string) $qty];
    }

    $customer = current_customer();
    $tier = $customer['tier_info'] ?? null;
    $discountPercent = (int) ($tier['discount_percent'] ?? 0);
    $discountCents = $discountPercent > 0 ? (int) round($total * $discountPercent / 100) : 0;
    $finalTotalCents = $total - $discountCents;

    $expires = $_SESSION['cart_quote_expires'] ?? (time() + 900);
    return [
        'items' => $items,
        'subtotal' => decimal_money($total),
        'discount_percent' => $discountPercent,
        'discount_amount' => decimal_money($discountCents),
        'total' => decimal_money($finalTotalCents),
        'tier_info' => $tier,
        'quote' => signed_value([$signature, $expires, (string) $discountPercent]),
        'expires' => $expires
    ];
}

// localStorage chỉ giữ bản nháp; giá, tên và sự tồn tại luôn lấy lại từ CSDL.
function cart_sync(array $data): array
{
    $saved = $data['items'] ?? [];
    if (!is_array($saved) || count($saved) > 30) { throw new HttpError('Bản nháp giỏ tối đa 30 sản phẩm.'); }
    $draft = []; $oldPrices = [];
    foreach ($saved as $item) {
        if (!is_array($item)) { throw new HttpError('Bản nháp giỏ không hợp lệ.'); }
        $id = positive_int(input($item, 'id'));
        $quantity = positive_int(input($item, 'quantity'));
        if (!$id || !$quantity || $quantity > 100000 || isset($draft[$id])) { throw new HttpError('Số lượng hoặc sản phẩm trong bản nháp không hợp lệ.'); }
        $draft[$id] = $quantity;
        $oldPrices[$id] = input($item, 'price');
    }
    // Không ghi đè giỏ của phiên còn sống, kể cả giỏ đã xóa/đã thanh toán.
    $restored = !isset($_SESSION['cart']) && (bool) $draft;
    $current = $_SESSION['cart'] ?? $draft;
    $messages = []; $valid = [];
    if ($current) {
        $query = db()->prepare('SELECT id,gia,ten_san_pham FROM san_pham WHERE id IN (' . implode(',', array_fill(0, count($current), '?')) . ')');
        $query->execute(array_keys($current));
        foreach ($query->fetchAll() as $product) {
            $id = (int) $product['id']; $valid[$id] = $current[$id];
            if (isset($oldPrices[$id]) && $oldPrices[$id] !== '' && money_cents($oldPrices[$id]) !== money_cents((string) $product['gia'])) {
                $messages[] = 'Giá sản phẩm ' . $product['ten_san_pham'] . ' đã thay đổi. Vui lòng xem lại tổng tiền trước khi đặt.';
            }
        }
        foreach (array_diff_key($current, $valid) as $id => $_) {
            $messages[] = 'Sản phẩm #' . $id . ' đã bị xóa, được loại khỏi giỏ hàng.';
        }
    }
    $_SESSION['cart'] = $valid;
    if ($restored || $current !== $valid || !isset($_SESSION['checkout_key'])) {
        $_SESSION['checkout_key'] = bin2hex(random_bytes(16));
    }
    $_SESSION['cart_quote_expires'] = time() + 900;
    return array_merge(cart_quote(), ['checkout_key' => $_SESSION['checkout_key'], 'messages' => $messages, 'restored' => $restored]);
}

function cart_action(array $data): array
{
    $operation = input($data, 'operation');
    if ($operation === 'clear') { $_SESSION['cart'] = []; }
    else {
        $id = positive_int(input($data, 'id'));
        if (!$id) { throw new HttpError('Sản phẩm không hợp lệ.'); }
        if ($operation === 'remove') { unset($_SESSION['cart'][$id]); }
        elseif (in_array($operation, ['add', 'update'], true)) {
            $quantity = positive_int(input($data, 'quantity', '1'));
            if (!$quantity || $quantity > 100000) { throw new HttpError('Số lượng từ 1–100.000.'); }
            $query = db()->prepare('SELECT id FROM san_pham WHERE id=?'); $query->execute([$id]);
            if (!$query->fetchColumn()) { throw new HttpError('Sản phẩm không tồn tại.', 404); }
            $next = $operation === 'add' ? ($_SESSION['cart'][$id] ?? 0) + $quantity : $quantity;
            if ($next > 100000 || (!isset($_SESSION['cart'][$id]) && count($_SESSION['cart'] ?? []) >= 30)) { throw new HttpError('Giỏ tối đa 30 sản phẩm, mỗi sản phẩm tối đa 100.000.'); }
            $_SESSION['cart'][$id] = $next;
        } else { throw new HttpError('Thao tác giỏ không hợp lệ.'); }
    }
    $_SESSION['cart_quote_expires'] = time() + 900;
    $_SESSION['checkout_key'] = bin2hex(random_bytes(16));
    return array_merge(cart_quote(), ['checkout_key' => $_SESSION['checkout_key']]);
}

function checkout(array $data): array
{
    $key = input($data, 'checkout_key');
    if (isset($_SESSION['checkout_done'][$key])) { return $_SESSION['checkout_done'][$key]; }
    if (!$key || !hash_equals($_SESSION['checkout_key'] ?? '', $key)) { throw new HttpError('Giỏ hàng đã thay đổi. Hãy tải lại trước khi đặt.', 409); }
    $customer = customer_values($data);
    $connection = db(); $connection->beginTransaction();
    try {
        $quote = cart_quote(true);
        if (!$quote['items']) { throw new HttpError('Giỏ hàng đang trống.'); }
        if ($quote['expires'] < time() || !hash_equals($quote['quote'], input($data, 'quote'))) { throw new HttpError('Giá hoặc giỏ đã thay đổi. Vui lòng xem lại và xác nhận tổng mới.', 409); }
        $customerId = customer_for_checkout($customer);
        $discountPercent = (int) ($quote['discount_percent'] ?? 0);
        $batch = bin2hex(random_bytes(16)); $codes = [];
        $query = $connection->prepare("INSERT INTO don_hang (id_khach_hang,id_san_pham,so_luong,tong_tien,ngay_dat,trang_thai,ma_don,ma_dot_dat,don_gia,chiet_khau_phan_tram,ten_san_pham_snapshot,ho_ten_snapshot,email_snapshot,so_dien_thoai_snapshot,dia_chi_snapshot,dat_luc) VALUES (?,?,?,?,?,'cho_xac_nhan',?,?,?,?,?,?,?,?,?,NOW())");
        foreach ($quote['items'] as $item) {
            $code = bin2hex(random_bytes(16)); $codes[] = $code;
            $rawItemCents = money_cents((string) $item['gia']) * $item['so_luong'];
            $itemDiscountCents = $discountPercent > 0 ? (int) round($rawItemCents * $discountPercent / 100) : 0;
            $itemFinalMoney = decimal_money($rawItemCents - $itemDiscountCents);

            $query->execute([
                $customerId,
                $item['id'],
                $item['so_luong'],
                $itemFinalMoney,
                date('Y-m-d'),
                $code,
                $batch,
                $item['gia'],
                $discountPercent,
                $item['ten_san_pham'],
                $customer['ho_ten'],
                $customer['email'],
                $customer['so_dien_thoai'],
                $customer['dia_chi']
            ]);
        }

        // Tự động lưu địa chỉ vào sổ địa chỉ nhận hàng nếu khách hàng chọn checkbox hoặc chưa có địa chỉ nào
        if (!empty($data['save_to_address_book']) && current_customer()) {
            $addrCheck = $connection->prepare('SELECT COUNT(*) FROM so_dia_chi_khach_hang WHERE id_khach_hang = ? AND dia_chi = ?');
            $addrCheck->execute([$customerId, $customer['dia_chi']]);
            if ((int)$addrCheck->fetchColumn() === 0) {
                $hasDefault = (int) $connection->query('SELECT COUNT(*) FROM so_dia_chi_khach_hang WHERE id_khach_hang = ' . $customerId . ' AND is_default = 1')->fetchColumn();
                $label = input($data, 'address_label') ?: 'Nhà riêng';
                $insAddr = $connection->prepare('INSERT INTO so_dia_chi_khach_hang (id_khach_hang, ten_nguoi_nhan, so_dien_thoai, dia_chi, nhan_dia_chi, is_default) VALUES (?, ?, ?, ?, ?, ?)');
                $insAddr->execute([$customerId, $customer['ho_ten'], $customer['so_dien_thoai'], $customer['dia_chi'], $label, $hasDefault ? 0 : 1]);
            }
        }
        $connection->commit();
        $result = ['batch_code' => $batch, 'order_codes' => $codes, 'total' => $quote['total']];
        $_SESSION['checkout_done'][$key] = $result;
        $_SESSION['checkout_done'] = array_slice($_SESSION['checkout_done'], -10, null, true);
        $_SESSION['cart'] = [];
        audit_event('checkout', ['batch' => $batch, 'orders' => count($codes)]);
        return $result;
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) { $connection->rollBack(); }
        if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1062) { throw new HttpError('Thông tin vừa được đăng ký. Vui lòng thử lại.', 409); }
        throw $exception;
    }
}

function lookup_orders(array $data): array
{
    throttle('lookup', 20, 300);
    $phone = normalize_phone(input($data, 'phone')); $code = strtolower(input($data, 'code'));
    if (!preg_match('/\A[a-f0-9]{32}\z/', $code)) { throw new HttpError('Không tìm thấy đơn phù hợp.', 404); }
    $query = db()->prepare('SELECT id,ma_don,ma_dot_dat,ten_san_pham_snapshot,so_luong,don_gia,tong_tien,trang_thai,dat_luc,giao_luc,hoan_thanh_luc,huy_luc FROM don_hang WHERE so_dien_thoai_snapshot=? AND (ma_don=? OR ma_dot_dat=?) ORDER BY id');
    $query->execute([$phone, $code, $code]); $items = $query->fetchAll();
    if (!$items) { throw new HttpError('Không tìm thấy đơn phù hợp.', 404); }
    $_SESSION['print_allowed'] = ['ids' => array_column($items, 'id'), 'until' => time() + 600];
    return ['items' => $items];
}

function chatbot_reply(string $message): array
{
    $customer = current_customer();
    $customerName = $customer ? $customer['ho_ten'] : '';

    $text = trim($message);
    if ($text === '') {
        $welcome = $customer
            ? "Chào anh/chị **{$customerName}**! Em là Trợ lý ảo CSKH Khách Hàng 360 🤖.\nEm nhận thấy anh/chị đã đăng nhập tài khoản. Em có thể tra cứu nhanh các đơn hàng gần nhất của anh/chị, gợi ý phụ kiện phù hợp, hoặc hướng dẫn đường đến showroom!"
            : 'Chào bạn! Em là Trợ lý ảo CSKH của Khách Hàng 360 🤖. Em có thể hỗ trợ bạn tìm kiếm sản phẩm, tra cứu đơn hàng, hướng dẫn đặt hàng, cung cấp địa chỉ showroom & bản đồ Google Maps, hoặc thông tin Fanpage Facebook.';

        $suggestions = $customer
            ? ['📦 Đơn hàng của tôi', '🔍 Tìm sản phẩm giá tốt', '👤 Hồ sơ tài khoản của tôi', '📍 Địa chỉ cửa hàng & Bản đồ', '👤 Fanpage Facebook & Hotline']
            : ['🔍 Tìm sản phẩm giá tốt', '📦 Cách tra cứu đơn hàng?', '🛒 Đặt hàng có cần tài khoản không?', '📍 Địa chỉ cửa hàng & Bản đồ', '👤 Fanpage Facebook & Hotline'];

        return [
            'reply' => $welcome,
            'products' => [],
            'suggestions' => $suggestions,
            'links' => []
        ];
    }

    $lower = mb_strtolower($text, 'UTF-8');

    // 0. Nhận diện intent: Đơn hàng của tôi (dành cho khách hàng đã đăng nhập)
    if (preg_match('/(đơn của tôi|don cua toi|đơn hàng của tôi|don hang cua toi|lịch sử mua|lich su mua|đơn gần nhất|don gan nhat)/ui', $lower)) {
        if ($customer) {
            $ordersStmt = db()->prepare('SELECT id, ma_don, ten_san_pham_snapshot, so_luong, tong_tien, trang_thai, ngay_dat FROM don_hang WHERE id_khach_hang = ? ORDER BY id DESC LIMIT 3');
            $ordersStmt->execute([$customer['id']]);
            $orders = $ordersStmt->fetchAll();
            if ($orders) {
                $stMap = order_statuses();
                $lines = [];
                foreach ($orders as $od) {
                    $lines[] = "• **Mã đơn:** `{$od['ma_don']}`\n  Sản phẩm: {$od['ten_san_pham_snapshot']} (x{$od['so_luong']})\n  Tổng tiền: " . money($od['tong_tien']) . " · Trạng thái: **" . ($stMap[$od['trang_thai']] ?? $od['trang_thai']) . "**";
                }
                return [
                    'reply' => "📦 **Các đơn hàng gần nhất của anh/chị ({$customerName}):**\n\n" . implode("\n\n", $lines) . "\n\nAnh/chị có thể vào trang **Tài khoản của tôi** để xem chi tiết đầy đủ hoặc hủy đơn khi chưa xử lý:",
                    'products' => [],
                    'suggestions' => ['👤 Xem trang tài khoản', '🔍 Tìm sản phẩm mới', '📍 Showroom ở đâu?'],
                    'links' => [
                        ['label' => 'Xem chi tiết trong Tài khoản của tôi', 'url' => base_url('index.php?page=account')]
                    ]
                ];
            } else {
                return [
                    'reply' => "Anh/chị **{$customerName}** hiện chưa có đơn hàng nào trong hệ thống. Hãy ghé xem danh mục sản phẩm của chúng em nhé!",
                    'products' => [],
                    'suggestions' => ['🔍 Xem sản phẩm mới', '📍 Địa chỉ showroom'],
                    'links' => [
                        ['label' => 'Khám phá sản phẩm', 'url' => base_url('index.php?page=products')]
                    ]
                ];
            }
        } else {
            return [
                'reply' => "Để xem danh sách các đơn hàng của mình, bạn có thể **Đăng nhập** tài khoản thành viên, hoặc dùng tính năng **Tra cứu đơn hàng** bằng Số điện thoại + Mã đơn:",
                'products' => [],
                'suggestions' => ['🔐 Đăng nhập tài khoản', '📦 Mở trang tra cứu đơn', '🔍 Xem sản phẩm'],
                'links' => [
                    ['label' => 'Đăng nhập tài khoản', 'url' => base_url('index.php?page=login')],
                    ['label' => 'Tra cứu đơn hàng', 'url' => base_url('index.php?page=lookup')]
                ]
            ];
        }
    }

    // 1. Nhận diện intent: Địa chỉ / Showroom / Bản đồ / Map
    if (preg_match('/(địa chỉ|dia chi|ở đâu|o dau|showroom|cửa hàng|cua hang|bản đồ|ban do|map|vị trí|vi tri|chỉ đường|chi duong)/ui', $lower)) {
        return [
            'reply' => "📍 **Showroom & Trụ sở chính Khách Hàng 360:**\n\n• Địa chỉ: Số 123 Cầu Giấy, P. Quan Hoa, Q. Cầu Giấy, Hà Nội.\n• Giờ mở cửa: 08:00 – 21:30 (tất cả các ngày trong tuần).\n• Hotline hỗ trợ: 1900 6868 - 0987 654 321.\n\nBạn có thể xem bản đồ trực quan ngay trên trang Liên hệ hoặc mở Google Maps chỉ đường bên dưới:",
            'products' => [],
            'suggestions' => ['🔍 Xem các sản phẩm', '👤 Kết nối Facebook Fanpage', '📦 Hướng dẫn tra cứu đơn'],
            'links' => [
                ['label' => 'Xem bản đồ trang Liên hệ', 'url' => base_url('index.php?page=contact')],
                ['label' => 'Mở Google Maps chỉ đường', 'url' => 'https://www.google.com/maps/search/?api=1&query=123+Cau+Giay+Hanoi', 'external' => true]
            ]
        ];
    }

    // 2. Nhận diện intent: Facebook / Fanpage / Mạng xã hội / Hotline / Liên hệ
    if (preg_match('/(facebook|fb|fanpage|mạng xã hội|mang xa hoi|hotline|số điện thoại|so dien thoai|sđt|sdt|liên hệ|lien he|góp ý|gop y)/ui', $lower)) {
        return [
            'reply' => "👤 **Kênh hỗ trợ chính thức Khách Hàng 360:**\n\n• Fanpage Facebook: [Khách Hàng 360 Official](https://www.facebook.com) (Cập nhật ưu đãi & tin công nghệ).\n• Nhắn tin Messenger: Hỗ trợ 24/7.\n• Hotline CSKH: 1900 6868 hoặc 0987 654 321.\n• Email tiếp nhận: hotro@khachhang360.vn.\n• Gửi góp ý: Trang Liên hệ có mã bảo mật Captcha chống spam.",
            'products' => [],
            'suggestions' => ['📍 Địa chỉ showroom ở đâu?', '🔍 Tìm sản phẩm tai nghe', '📦 Tra cứu đơn hàng'],
            'links' => [
                ['label' => 'Ghé thăm Fanpage Facebook', 'url' => 'https://www.facebook.com', 'external' => true],
                ['label' => 'Gửi phản hồi trực tuyến', 'url' => base_url('index.php?page=contact')]
            ]
        ];
    }

    // 3. Nhận diện intent: Tra cứu đơn hàng / Vận chuyển / Tình trạng đơn
    if (preg_match('/(đơn hàng|don hang|tra cứu|tra cuu|mã đơn|ma don|mã đợt|ma dot|kiểm tra đơn|tình trạng đơn|khi nào nhận|ship|giao hàng|giao hang|vận chuyển|van chuyen)/ui', $lower)) {
        return [
            'reply' => "📦 **Hướng dẫn tra cứu đơn hàng & Vận chuyển:**\n\n1. Bạn chỉ cần vào mục **Tra cứu đơn**, nhập **Số điện thoại** đã đặt và **Mã đơn hàng** (hoặc Mã đợt đặt 32 ký tự).\n2. Hệ thống sẽ hiển thị dòng thời gian thực tế: *Chờ xử lý ➔ Đang giao ➔ Hoàn thành*.\n3. Bạn có thể bấm nút **\"In phiếu lần tra cứu này\"** để in hóa đơn có đọc tiền bằng chữ.\n\n🚚 **Chính sách giao hàng:** Miễn phí vận chuyển cho đơn từ 500.000đ. Thời gian giao hàng từ 1–3 ngày làm việc.",
            'products' => [],
            'suggestions' => ['🔍 Xem sản phẩm mới', '🛒 Đặt hàng có cần nick không?', '📍 Địa chỉ showroom'],
            'links' => [
                ['label' => 'Đi đến trang Tra cứu đơn hàng', 'url' => base_url('index.php?page=lookup')]
            ]
        ];
    }

    // 4. Nhận diện intent: Tài khoản / Đăng ký / Đặt hàng thế nào
    if (preg_match('/(tài khoản|tai khoan|đăng ký|dang ky|đăng nhập|dang nhap|nick|mua hàng|mua hang|đặt hàng|dat hang|cách mua)/ui', $lower)) {
        return [
            'reply' => "🛒 **Mua sắm siêu tiện lợi tại Khách Hàng 360:**\n\n• Bạn **HOÀN TOÀN KHÔNG CẦN TÀI KHOẢN** hay đăng nhập rườm rà!\n• Chỉ cần bấm **\"Thêm vào giỏ\"**, vào trang Giỏ hàng điền Họ tên, Số điện thoại và Địa chỉ nhận hàng rồi bấm **\"Xác nhận đặt hàng\"**.\n• Hệ thống sẽ tự động cấp Mã đợt đặt an toàn để bạn tự tra cứu riêng tư bất kỳ lúc nào.",
            'products' => [],
            'suggestions' => ['🔍 Khám phá sản phẩm ngay', '📦 Hướng dẫn tra cứu đơn', '🚚 Phí giao hàng thế nào?'],
            'links' => [
                ['label' => 'Xem danh sách sản phẩm', 'url' => base_url('index.php?page=products')],
                ['label' => 'Xem giỏ hàng của bạn', 'url' => base_url('index.php?page=cart')]
            ]
        ];
    }

    // 5. Nhận diện intent: Đổi trả / Bảo hành / Cam kết
    if (preg_match('/(bảo hành|bao hanh|đổi trả|doi tra|chính sách|chinh sach|lỗi|hong|hỏng)/ui', $lower)) {
        return [
            'reply' => "🛡️ **Chính sách bảo hành & Đổi trả:**\n\n• Bảo hành chính hãng 12 tháng cho toàn bộ phụ kiện công nghệ.\n• Hỗ trợ **1 đổi 1 trong vòng 30 ngày** nếu phát sinh lỗi từ nhà sản xuất.\n• Đội ngũ kỹ thuật hỗ trợ tận nơi hoặc tiếp nhận trực tiếp tại Showroom 123 Cầu Giấy, Hà Nội.",
            'products' => [],
            'suggestions' => ['📍 Địa chỉ bảo hành ở đâu?', '👤 Chat với nhân viên hỗ trợ'],
            'links' => [
                ['label' => 'Xem thông tin liên hệ', 'url' => base_url('index.php?page=contact')]
            ]
        ];
    }

    // 6. Nhận diện intent: Tìm kiếm sản phẩm hoặc hỏi về danh mục / giá
    if (preg_match('/(sản phẩm|san pham|tai nghe|chuột|chuot|bàn phím|ban phim|sạc|sac|cáp|cap|loa|phụ kiện|phu kien|giá|gia|tiền|tien|tìm|tim|mua|bán|ban|rẻ|re|dưới|duoi|triệu|trieu|k|đ)/ui', $lower)) {
        $searchTerms = ['tai nghe', 'chuột', 'bàn phím', 'sạc', 'loa', 'cáp', 'hub', 'lót'];
        $foundTerm = null;
        foreach ($searchTerms as $term) {
            if (mb_strpos($lower, $term) !== false) {
                $foundTerm = $term;
                break;
            }
        }

        $items = [];
        try {
            if ($foundTerm) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $foundTerm);
                $stmt = db()->prepare("SELECT id, ten_san_pham, gia, mo_ta, hinh_anh FROM san_pham WHERE ten_san_pham LIKE ? ESCAPE '!' ORDER BY id DESC LIMIT 4");
                $stmt->execute(['%' . $escaped . '%']);
                $items = $stmt->fetchAll();
            } else {
                $stmt = db()->query("SELECT id, ten_san_pham, gia, mo_ta, hinh_anh FROM san_pham ORDER BY id DESC LIMIT 4");
                $items = $stmt->fetchAll();
            }
        } catch (Throwable $e) {
            $items = [];
        }

        $formattedProducts = [];
        foreach ($items as $item) {
            $formattedProducts[] = [
                'id' => (int) $item['id'],
                'ten_san_pham' => $item['ten_san_pham'],
                'gia' => $item['gia'],
                'formatted_gia' => number_format((float) $item['gia'], 0, ',', '.') . ' đ',
                'hinh_anh' => $item['hinh_anh'],
                'url' => base_url('index.php?page=product&id=' . $item['id'])
            ];
        }

        return [
            'reply' => count($formattedProducts) > 0
                ? "Dạ, em tìm thấy một số sản phẩm nổi bật phù hợp với nhu cầu của bạn:"
                : "Dạ hiện tại chưa có sản phẩm khớp từ khóa, mời bạn xem toàn bộ danh mục sản phẩm bên dưới nhé:",
            'products' => $formattedProducts,
            'suggestions' => ['🛒 Cách đặt hàng nhanh', '📦 Tra cứu đơn hàng', '📍 Showroom ở đâu?'],
            'links' => [
                ['label' => 'Xem tất cả sản phẩm', 'url' => base_url('index.php?page=products')]
            ]
        ];
    }

    // 7. Nhận diện chào hỏi / cảm ơn / xã giao
    if (preg_match('/(chào|chao|hello|hi|hey|alo|ê|e|ơi|oi|cảm ơn|cam on|thanks|thank|tạm biệt|tam biet|bye)/ui', $lower)) {
        return [
            'reply' => "Dạ chào bạn! Rất vui được hỗ trợ bạn. Khách Hàng 360 có thể giúp bạn tìm phụ kiện công nghệ, báo giá, tra cứu đơn hoặc giải đáp chính sách giao hàng. Bạn cần em hỗ trợ điều gì ạ? 😊",
            'products' => [],
            'suggestions' => ['🔍 Tìm tai nghe & phụ kiện', '📦 Tra cứu đơn hàng', '📍 Địa chỉ showroom & Bản đồ', '👤 Fanpage Facebook'],
            'links' => []
        ];
    }

    // 8. Fallback
    return [
        'reply' => "Dạ em đã ghi nhận câu hỏi của bạn. Em là trợ lý ảo được tối ưu để hỗ trợ bạn về:\n\n1. 🔍 **Tìm kiếm & Báo giá sản phẩm:** Gõ tên phụ kiện như *tai nghe*, *chuột*, *sạc*...\n2. 📦 **Tra cứu đơn hàng:** Hướng dẫn kiểm tra tiến độ đơn hàng.\n3. 🛒 **Hướng dẫn mua hàng:** Đặt hàng không cần tài khoản.\n4. 📍 **Địa chỉ & Bản đồ:** Vị trí showroom 123 Cầu Giấy trên Google Maps.\n5. 👤 **Kết nối Facebook & Hotline:** Kênh chăm sóc khách hàng 24/7.\n\nBạn có thể bấm vào các gợi ý bên dưới nhé!",
        'products' => [],
        'suggestions' => ['🔍 Tìm sản phẩm công nghệ', '📦 Cách tra cứu đơn hàng', '📍 Địa chỉ showroom & Bản đồ', '👤 Fanpage Facebook'],
        'links' => [
            ['label' => 'Xem tất cả sản phẩm', 'url' => base_url('index.php?page=products')],
            ['label' => 'Trang liên hệ & Bản đồ', 'url' => base_url('index.php?page=contact')]
        ]
    ];
}
