<?php declare(strict_types=1); ?>
<!-- ==================== TRA CỨU ĐƠN HÀNG ==================== -->
<h1 class="h3 fw-bold mb-4">Tra cứu tiến độ đơn hàng</h1>

<div class="card card-body border-0 shadow-sm p-4 mb-4" style="max-width: 650px;">
    <p class="text-secondary small mb-3">Nhập số điện thoại nhận hàng bạn đã dùng khi đặt đơn để kiểm tra lịch sử và trạng thái xử lý.</p>
    <form method="get" action="index.php" class="row g-2">
        <input type="hidden" name="page" value="lookup">
        <div class="col-sm-9">
            <input class="form-control form-control-lg" name="phone" value="<?= e(input($_GET, 'phone')) ?>" placeholder="Nhập số điện thoại (VD: 0900000001)..." required autofocus>
        </div>
        <div class="col-sm-3">
            <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-search me-1"></i>Tra cứu</button>
        </div>
    </form>
</div>

<?php
$phoneLookup = input($_GET, 'phone');
if ($phoneLookup !== ''):
    $stmt = db()->prepare('SELECT d.*, s.ten_san_pham, s.gia, k.ho_ten, k.so_dien_thoai, k.dia_chi FROM don_hang d JOIN khach_hang k ON k.id = d.id_khach_hang JOIN san_pham s ON s.id = d.id_san_pham WHERE k.so_dien_thoai = ? ORDER BY d.id DESC');
    $stmt->execute([$phoneLookup]);
    $orders = $stmt->fetchAll();
?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">
                Kết quả tra cứu cho SĐT: <span class="text-primary"><?= e($phoneLookup) ?></span>
                (<?= count($orders) ?> đơn hàng)
            </h2>
            <?php if ($orders): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Mã đơn</th>
                                <th scope="col">Sản phẩm</th>
                                <th scope="col" class="text-center">Số lượng</th>
                                <th scope="col" class="text-end">Tổng tiền</th>
                                <th scope="col">Ngày đặt</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col" class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $ord): ?>
                            <tr>
                                <td class="fw-bold">#<?= e($ord['id']) ?></td>
                                <td><?= e($ord['ten_san_pham']) ?></td>
                                <td class="text-center"><?= e($ord['so_luong']) ?></td>
                                <td class="text-end text-nowrap fw-semibold text-danger"><?= e(money($ord['tong_tien'])) ?></td>
                                <td><?= e(date('d/m/Y', strtotime($ord['ngay_dat']))) ?></td>
                                <td><?= status_badge($ord['trang_thai']) ?></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-info" href="<?= e(base_url('print.php?id=' . $ord['id'])) ?>" target="_blank" title="In phiếu đơn hàng">
                                        <i class="bi bi-printer me-1"></i>In phiếu
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-0">Không tìm thấy đơn hàng nào ứng với số điện thoại này. Vui lòng kiểm tra lại.</div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
