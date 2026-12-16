<?php $record = $state['record']; ?>
<section class="card content-card mb-4">
    <div class="card-body p-lg-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h2 class="h5 mb-0">Chi tiết <?= e($module['singular']) ?> #<?= e($record['id']) ?></h2>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(url($page)) ?>"><i class="bi bi-arrow-left me-1"></i>Danh sách</a>
                <a class="btn btn-primary btn-sm" href="<?= e(url($page, 'edit', ['id' => $record['id']])) ?>"><i class="bi bi-pencil-square me-1"></i>Chỉnh sửa</a>
                <?php if ($page === 'donhang'): ?>
                    <a class="btn btn-info btn-sm text-white" href="<?= e(base_url('print.php?id=' . $record['id'])) ?>" target="_blank"><i class="bi bi-printer me-1"></i>In phiếu đơn hàng</a>
                <?php endif; ?>
            </div>
        </div>

        <dl class="row mb-0 detail-list">
            <?php foreach ($module['fields'] as $name => $field): ?>
                <dt class="col-sm-4 col-lg-3 text-secondary fw-normal"><?= e($field['label']) ?></dt>
                <dd class="col-sm-8 col-lg-9"><?php
                    if ($name === 'trang_thai') {
                        echo status_badge($record[$name]);
                    } elseif ($name === 'gia') {
                        echo e(money($record[$name]));
                    } elseif ($name === 'id_nhom') {
                        echo e($record['ten_nhom'] ?? $record[$name]);
                    } elseif ($name === 'id_khach_hang') {
                        echo '<a href="' . e(url('khachhang', 'view', ['id' => $record[$name]])) . '">' . e($record['ten_khach_hang'] ?? ('Khách hàng #' . $record[$name])) . '</a>';
                    } elseif ($name === 'id_san_pham') {
                        echo e($record['ten_san_pham'] ?? ('Sản phẩm #' . $record[$name]));
                    } elseif ($field['type'] === 'date') {
                        echo $record[$name] ? e(date('d/m/Y', strtotime($record[$name]))) : 'Chưa cập nhật';
                    } else {
                        echo nl2br(e(($record[$name] === null || $record[$name] === '') ? 'Chưa cập nhật' : $record[$name]));
                    }
                ?></dd>
            <?php endforeach; ?>

            <?php if (isset($record['tong_tien'])): ?>
                <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Tổng tiền</dt>
                <dd class="col-sm-8 col-lg-9 fw-bold text-primary fs-5"><?= e(money($record['tong_tien'])) ?></dd>
            <?php endif; ?>
            <?php if (isset($record['ngay_tao'])): ?>
                <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Ngày tạo</dt>
                <dd class="col-sm-8 col-lg-9"><?= e(date('d/m/Y H:i', strtotime($record['ngay_tao']))) ?></dd>
            <?php endif; ?>
        </dl>
    </div>
</section>

<?php if ($page === 'khachhang' && isset($state['orders'])): ?>
<section class="card content-card">
    <div class="card-body">
        <h2 class="h5 mb-3"><i class="bi bi-receipt me-2"></i>Lịch sử đơn hàng của khách</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">Mã</th>
                        <th scope="col">Sản phẩm</th>
                        <th scope="col">Số lượng</th>
                        <th scope="col">Tổng tiền</th>
                        <th scope="col">Ngày đặt</th>
                        <th scope="col">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($state['orders'] as $order): ?>
                    <tr>
                        <td><a href="<?= e(url('donhang', 'view', ['id' => $order['id']])) ?>">#<?= e($order['id']) ?></a></td>
                        <td><?= e($order['ten_san_pham']) ?></td>
                        <td><?= e($order['so_luong']) ?></td>
                        <td class="text-nowrap"><?= e(money($order['tong_tien'])) ?></td>
                        <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($order['ngay_dat']))) ?></td>
                        <td><?= status_badge($order['trang_thai']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$state['orders']): ?>
                    <tr><td colspan="6" class="text-center py-4 text-secondary">Khách hàng chưa có đơn hàng nào.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php pagination($state['total'], $state['current'], $page, ['action' => 'view', 'id' => $record['id']]); ?>
    </div>
</section>
<?php endif; ?>
