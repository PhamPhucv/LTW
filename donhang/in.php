<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';

$id = positive_int(input($_GET, 'id'));
if (!$id) {
    exit('Vui lòng cung cấp mã đơn hàng.');
}

$stmt = db()->prepare('SELECT d.*, k.ho_ten, k.so_dien_thoai, k.email, k.dia_chi, s.ten_san_pham, s.gia FROM don_hang d JOIN khach_hang k ON k.id = d.id_khach_hang JOIN san_pham s ON s.id = d.id_san_pham WHERE d.id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Không tìm thấy đơn hàng #' . e((string)$id));
}

// Hàm đọc tiền thành chữ đơn giản
function doc_tien(int $so): string {
    $chuSo = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];
    $donVi = ['', 'nghìn', 'triệu', 'tỷ'];
    if ($so === 0) return 'Không đồng';
    $nhom = [];
    while ($so > 0 && count($nhom) < 4) {
        $nhom[] = $so % 1000;
        $so = intdiv($so, 1000);
    }
    $ketQua = [];
    foreach ($nhom as $i => $n) {
        if ($n === 0) continue;
        $tram = intdiv($n, 100);
        $chuc = intdiv($n % 100, 10);
        $donvi = $n % 10;
        $chu = [];
        if ($tram > 0) $chu[] = $chuSo[$tram] . ' trăm';
        elseif (count($nhom) > 1) $chu[] = 'không trăm';
        if ($chuc > 1) {
            $chu[] = $chuSo[$chuc] . ' mươi';
            if ($donvi === 1) $chu[] = 'mốt';
            elseif ($donvi === 5) $chu[] = 'lăm';
            elseif ($donvi > 0) $chu[] = $chuSo[$donvi];
        } elseif ($chuc === 1) {
            $chu[] = 'mười';
            if ($donvi === 5) $chu[] = 'lăm';
            elseif ($donvi > 0) $chu[] = $chuSo[$donvi];
        } elseif ($donvi > 0) {
            if ($tram > 0 || count($nhom) > 1) $chu[] = 'lẻ';
            $chu[] = $chuSo[$donvi];
        }
        $ketQua[] = implode(' ', $chu) . ' ' . $donVi[$i];
    }
    return ucfirst(trim(implode(' ', array_reverse($ketQua)))) . ' đồng chẵn';
}

$tongTienInt = (int) $order['tong_tien'];
$donGia = $order['don_gia'] ?? round((float)$order['tong_tien'] / (int)$order['so_luong'], 2);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Phiếu đơn hàng #<?= e($order['id']) ?></title>
    <link href="<?= e(base_url('assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #1e293b; padding: 20px; }
        .invoice-box { max-width: 800px; margin: auto; padding: 35px; border: 1px solid #e2e8f0; background: #fff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .invoice-title { font-size: 1.75rem; font-weight: 700; color: #1e3a8a; }
        @media print {
            body { background: #fff; padding: 0; }
            .invoice-box { border: none; box-shadow: none; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="invoice-box">
    <div class="no-print d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <a href="javascript:history.back()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Quay lại</a>
        <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>In phiếu đơn hàng</button>
    </div>

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <div class="invoice-title mb-1"><i class="bi bi-intersect me-2 text-primary"></i>Khách Hàng 360</div>
            <div class="text-secondary small">Hệ thống phân phối & Quản lý bán hàng</div>
            <div class="text-secondary small">Hotline: 1900 6868 · Email: cskh@khachhang360.vn</div>
        </div>
        <div class="text-end">
            <h2 class="h5 fw-bold mb-1">PHIẾU ĐƠN HÀNG</h2>
            <div class="text-secondary small">Mã đơn: <strong>#<?= e($order['id']) ?></strong></div>
            <div class="text-secondary small">Ngày đặt: <?= e(date('d/m/Y', strtotime($order['ngay_dat']))) ?></div>
            <div class="mt-1"><?= status_badge($order['trang_thai']) ?></div>
        </div>
    </div>

    <hr>

    <div class="row mb-4">
        <div class="col-6">
            <h3 class="h6 fw-bold text-uppercase text-secondary small">Thông tin người mua</h3>
            <div><strong><?= e($order['ho_ten']) ?></strong></div>
            <div class="small text-secondary">Điện thoại: <?= e($order['so_dien_thoai']) ?></div>
            <div class="small text-secondary">Email: <?= e($order['email']) ?></div>
        </div>
        <div class="col-6 text-end">
            <h3 class="h6 fw-bold text-uppercase text-secondary small">Địa chỉ nhận hàng</h3>
            <div><?= e($order['dia_chi'] ?: 'Chưa cập nhật') ?></div>
        </div>
    </div>

    <table class="table table-bordered align-middle mb-4">
        <thead class="table-light">
            <tr>
                <th scope="col" style="width: 50px;">STT</th>
                <th scope="col">Tên sản phẩm</th>
                <th scope="col" class="text-center" style="width: 100px;">Số lượng</th>
                <th scope="col" class="text-end" style="width: 150px;">Đơn giá</th>
                <th scope="col" class="text-end" style="width: 160px;">Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>
                    <strong><?= e($order['ten_san_pham']) ?></strong>
                </td>
                <td class="text-center"><?= e($order['so_luong']) ?></td>
                <td class="text-end"><?= e(money($donGia)) ?></td>
                <td class="text-end fw-bold"><?= e(money($order['tong_tien'])) ?></td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" class="text-end">Tổng cộng:</th>
                <th class="text-end text-primary fs-5"><?= e(money($order['tong_tien'])) ?></th>
            </tr>
            <tr>
                <th colspan="5" class="fst-italic text-secondary fw-normal">
                    Số tiền viết bằng chữ: <strong><?= e(doc_tien($tongTienInt)) ?></strong>
                </th>
            </tr>
        </tfoot>
    </table>

    <div class="row mt-4 pt-4 text-center">
        <div class="col-6">
            <div class="fw-bold mb-5">Người nhận hàng</div>
            <div class="small text-secondary">(Ký và ghi rõ họ tên)</div>
        </div>
        <div class="col-6">
            <div class="fw-bold mb-5">Người lập phiếu</div>
            <div class="small text-secondary">(Ký và ghi rõ họ tên)</div>
        </div>
    </div>
</div>

</body>
</html>
