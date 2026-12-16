<?php declare(strict_types=1); ?>
<!-- ==================== GIỎ HÀNG & ĐẶT HÀNG ==================== -->
<h1 class="h3 fw-bold mb-4">Giỏ hàng của bạn</h1>

<?php if (isset($_GET['success']) && !empty($_SESSION['checkout_success'])):
    $successInfo = $_SESSION['checkout_success'];
    unset($_SESSION['checkout_success']);
?>
    <div class="alert alert-success p-4 rounded-3 shadow-sm mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="fs-1 text-success"><i class="bi bi-check-circle-fill"></i></div>
            <div>
                <h2 class="h4 fw-bold mb-1">Đặt hàng thành công!</h2>
                <p class="mb-1">Cảm ơn bạn <strong><?= e($successInfo['name']) ?></strong> đã mua hàng tại Khách Hàng 360.</p>
                <p class="mb-2 small text-secondary">Hệ thống đã ghi nhận đơn hàng và nhân viên sẽ liên hệ sớm nhất qua số điện thoại <strong><?= e($successInfo['phone']) ?></strong>.</p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <?php foreach ($successInfo['order_ids'] as $ordId): ?>
                        <a href="<?= e(base_url('print.php?id=' . $ordId)) ?>" target="_blank" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-printer me-1"></i>Xem/In phiếu đơn #<?= $ordId ?>
                        </a>
                    <?php endforeach; ?>
                    <a href="<?= e(base_url('index.php?page=lookup&phone=' . urlencode($successInfo['phone']))) ?>" class="btn btn-primary btn-sm">
                        <i class="bi bi-search me-1"></i>Xem tiến độ đơn hàng
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($checkoutError): ?>
    <div class="alert alert-danger"><?= e($checkoutError) ?></div>
<?php endif; ?>

<?php
$cartItems = [];
$totalCart = 0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT * FROM san_pham WHERE id IN ({$marks})");
    $stmt->execute($ids);
    $productsInCart = $stmt->fetchAll();
    foreach ($productsInCart as $p) {
        $qty = $_SESSION['cart'][$p['id']] ?? 1;
        $subtotal = (float)$p['gia'] * $qty;
        $totalCart += $subtotal;
        $cartItems[] = [
            'product' => $p,
            'quantity' => $qty,
            'subtotal' => $subtotal,
        ];
    }
}
?>

<?php if (empty($cartItems)): ?>
    <div class="card card-body border-0 shadow-sm text-center py-5">
        <i class="bi bi-cart-x fs-1 text-secondary mb-3"></i>
        <h2 class="h5">Giỏ hàng của bạn đang trống</h2>
        <p class="text-secondary small mb-4">Hãy khám phá các sản phẩm công nghệ tuyệt vời và thêm vào giỏ hàng nhé!</p>
        <div>
            <a class="btn btn-primary" href="<?= e(base_url('index.php?page=products')) ?>">
                <i class="bi bi-arrow-left me-1"></i>Khám phá sản phẩm
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <!-- Cột trái: Danh sách sản phẩm trong giỏ -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-0">
                    <form method="post" action="<?= e(base_url('index.php?page=cart&action=update')) ?>">
                        <?= csrf_field() ?>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="ps-4">Sản phẩm</th>
                                        <th scope="col" style="width: 120px;">Số lượng</th>
                                        <th scope="col" class="text-end">Đơn giá</th>
                                        <th scope="col" class="text-end">Thành tiền</th>
                                        <th scope="col" class="text-end pe-4">Xóa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($cartItems as $item): $prod = $item['product']; ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <?php if (!empty($prod['hinh_anh'])): ?>
                                                    <img src="<?= e(base_url($prod['hinh_anh'])) ?>" class="rounded" width="50" height="50" style="object-fit: contain;">
                                                <?php else: ?>
                                                    <div class="bg-light rounded p-2 text-secondary"><i class="bi bi-box-seam fs-4"></i></div>
                                                <?php endif; ?>
                                                <div>
                                                    <a href="<?= e(base_url('index.php?page=product&id=' . $prod['id'])) ?>" class="text-dark fw-semibold text-decoration-none">
                                                        <?= e($prod['ten_san_pham']) ?>
                                                    </a>
                                                    <div class="small text-secondary">Mã: #<?= $prod['id'] ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" name="quantities[<?= $prod['id'] ?>]" class="form-control form-control-sm text-center" value="<?= $item['quantity'] ?>" min="1" max="100">
                                        </td>
                                        <td class="text-end text-nowrap"><?= e(money($prod['gia'])) ?></td>
                                        <td class="text-end text-nowrap fw-bold text-danger"><?= e(money($item['subtotal'])) ?></td>
                                        <td class="text-end pe-4">
                                            <a href="<?= e(base_url('index.php?page=cart&action=remove&id=' . $prod['id'])) ?>" class="btn btn-sm btn-outline-danger" title="Xóa">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center p-3 bg-light border-top">
                            <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('index.php?page=products')) ?>">
                                <i class="bi bi-arrow-left me-1"></i>Tiếp tục chọn thêm
                            </a>
                            <button type="submit" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-arrow-clockwise me-1"></i>Cập nhật số lượng
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Cột phải: Form thông tin đặt hàng -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Thông tin nhận hàng</h2>
                    <form method="post" action="<?= e(base_url('index.php?page=cart&action=checkout')) ?>" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Họ và tên *</label>
                            <input class="form-control" name="ho_ten" required placeholder="Ví dụ: Nguyễn Văn A" value="<?= e(input($_POST, 'ho_ten')) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Số điện thoại nhận hàng *</label>
                            <input class="form-control" type="tel" name="so_dien_thoai" required placeholder="Ví dụ: 0912345678" value="<?= e(input($_POST, 'so_dien_thoai')) ?>">
                            <small class="text-muted" style="font-size: 0.78rem;">Dùng để tra cứu tiến độ đơn hàng sau này.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email *</label>
                            <input class="form-control" type="email" name="email" required placeholder="email@example.com" value="<?= e(input($_POST, 'email')) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Địa chỉ nhận hàng *</label>
                            <textarea class="form-control" name="dia_chi" rows="2" required placeholder="Số nhà, ngõ, đường, phường/xã, quận/huyện..."><?= e(input($_POST, 'dia_chi')) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Giới tính</label>
                            <select class="form-select" name="gioi_tinh">
                                <option value="Khác">Khác</option>
                                <option value="Nam">Nam</option>
                                <option value="Nữ">Nữ</option>
                            </select>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Tổng thanh toán:</span>
                            <span class="fs-4 fw-bold text-danger"><?= e(money($totalCart)) ?></span>
                        </div>

                        <button class="btn btn-primary w-100 py-2 fw-semibold" type="submit">
                            <i class="bi bi-check2-circle me-1"></i>Xác nhận đặt hàng
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
