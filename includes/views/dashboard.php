<!-- Dashboard Thống kê tổng quan - Render thuần PHP -->
<div class="row g-3 mb-4">
    <?php $tiles = [
        ['Tổng khách hàng', number_format((int) $stats['customers']), 'people', 'khachhang', 'Khách hàng trong hệ thống'],
        ['Tổng đơn hàng', number_format((int) $stats['orders']), 'receipt', 'donhang', 'Tất cả trạng thái'],
        ['Tổng doanh thu', money($stats['revenue']), 'cash-stack', 'donhang', 'Đơn hàng hoàn thành'],
        ['Sản phẩm', number_format((int) $stats['products']), 'box-seam', 'sanpham', 'Trong danh mục sản phẩm'],
    ]; foreach ($tiles as [$label, $value, $icon, $target, $note]): ?>
        <div class="col-sm-6 col-xl-3">
            <a href="<?= e(url($target)) ?>" class="card metric-card text-decoration-none h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="text-secondary small"><?= e($label) ?></span>
                        <span class="metric-icon"><i class="bi bi-<?= e($icon) ?>" aria-hidden="true"></i></span>
                    </div>
                    <div class="metric-value my-3"><?= e($value) ?></div>
                    <div class="small text-secondary"><?= e($note) ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <section class="card content-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                    <h2 class="h5 mb-0">Đơn hàng gần đây</h2>
                    <a class="small text-decoration-none" href="<?= e(url('donhang')) ?>">Xem tất cả <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th scope="col">Đơn hàng</th>
                                <th scope="col">Khách hàng</th>
                                <th scope="col">Tổng tiền</th>
                                <th scope="col">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>
                                    <a class="fw-semibold" href="<?= e(url('donhang', 'view', ['id' => $order['id']])) ?>">#<?= e($order['id']) ?></a>
                                    <div class="small text-secondary"><?= e(date('d/m/Y', strtotime($order['ngay_dat']))) ?></div>
                                </td>
                                <td>
                                    <a class="text-body text-decoration-none" href="<?= e(url('khachhang', 'view', ['id' => $order['id_khach_hang']])) ?>"><?= e($order['ho_ten']) ?></a>
                                    <div class="small text-secondary"><?= e($order['ten_san_pham']) ?></div>
                                </td>
                                <td class="text-nowrap fw-semibold"><?= e(money($order['tong_tien'])) ?></td>
                                <td><?= status_badge($order['trang_thai']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$recentOrders): ?>
                            <tr><td colspan="4" class="text-center py-5 text-secondary">Chưa có đơn hàng.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <a class="btn btn-primary btn-sm mt-2" href="<?= e(url('donhang', 'create')) ?>"><i class="bi bi-plus-lg me-1"></i>Tạo đơn hàng mới</a>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <section class="card content-card h-100">
            <div class="card-body">
                <h2 class="h5 mb-1">Khách hàng theo nhóm</h2>
                <p class="small text-secondary mb-3">Phân loại số lượng khách theo nhóm</p>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th scope="col">Nhóm</th>
                                <th scope="col" class="text-end">Số khách</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($groups as $group): ?>
                            <tr>
                                <td><a class="text-body text-decoration-none" href="<?= e(url('khachhang', 'list', ['nhom' => $group['id']])) ?>"><?= e($group['ten_nhom']) ?></a></td>
                                <td class="text-end fw-semibold"><?= e($group['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$groups): ?>
                            <tr><td colspan="2" class="text-secondary py-4 text-center">Chưa có nhóm khách hàng.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>
