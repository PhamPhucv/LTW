<?php
declare(strict_types=1);

// includes/quantri.php đã kiểm tra đăng nhập và quyền quản trị.
$module = require __DIR__ . '/../config/khachhang.php';
$connection = db();

// Tham số action trên URL quyết định file PHP được chạy.
if ($action === 'create') {
    require __DIR__ . '/them.php';
    return;
}
if ($action === 'edit') {
    require __DIR__ . '/sua.php';
    return;
}
if ($action === 'delete') {
    require_once __DIR__ . '/xoa.php';
    handle_customer_delete($connection);
    return;
}

// Xem hồ sơ kèm lịch sử đơn hàng.
if ($action === 'view') {
    $id = positive_int(input($_GET, 'id'));
    $customer = $id ? find_record($module, $id) : null;
    if (!$customer) {
        customer_error(404, 'Không tìm thấy bản ghi.');
    }
    $state = detail_state($page, $customer);
    require __DIR__ . '/../includes/header.php';
    require __DIR__ . '/../includes/views/detail.php';
    require __DIR__ . '/../includes/footer.php';
    return;
}
if ($action !== 'list') {
    customer_error(404, 'Thao tác không tồn tại.');
}

// Danh sách ban đầu và kết quả tìm kiếm dùng chung truy vấn và cùng một bảng.
require __DIR__ . '/timkiem.php';
if (is_ajax()) {
    customer_table($customers, $total, $current, $search, $groupId);
    return;
}

$groups = $connection->query('SELECT id, ten_nhom FROM nhom_khach_hang ORDER BY ten_nhom')->fetchAll();
$state = ['view' => 'list']; // footer.php nạp crud.js cho tìm kiếm, phân trang và xóa.
require __DIR__ . '/../includes/header.php';
?>
<section class="card content-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h2 class="h5 mb-0">Danh sách khách hàng</h2>
            <a class="btn btn-primary" href="<?= e(url('khachhang', 'create')) ?>"><i class="bi bi-plus-lg me-2"></i>Thêm mới</a>
        </div>

        <form id="filterForm" method="get" action="index.php" class="row g-2 mb-4">
            <input type="hidden" name="page" value="khachhang">
            <div class="col-md-6">
                <label class="form-label" for="search">Tìm khách hàng</label>
                <input id="search" class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Tên, email hoặc số điện thoại">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="group">Nhóm khách hàng</label>
                <select id="group" class="form-select" name="nhom">
                    <option value="">Tất cả nhóm</option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?= e($group['id']) ?>" <?= (string) $group['id'] === (string) $groupId ? 'selected' : '' ?>><?= e($group['ten_nhom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Tìm kiếm</button>
                <a class="btn btn-outline-secondary" href="<?= e(url($page)) ?>">Đặt lại</a>
            </div>
        </form>

        <div id="listMessage" role="status" aria-live="polite"></div>
        <div id="listResults" aria-live="polite">
            <?php customer_table($customers, $total, $current, $search, $groupId); ?>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../includes/footer.php';

// Mỗi dòng hiển thị đúng ID khách trên các nút Xem, Sửa, Xóa.
function customer_table(array $customers, int $total, int $current, string $search, string $groupId): void
{
    ?>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <caption class="visually-hidden">Danh sách khách hàng</caption>
            <thead>
                <tr>
                    <th scope="col">Mã</th>
                    <th scope="col">Họ tên</th>
                    <th scope="col">Email</th>
                    <th scope="col">Điện thoại</th>
                    <th scope="col">Hạng VIP</th>
                    <th scope="col">Tổng chi tiêu</th>
                    <th scope="col">Nhóm</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col" class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($customers as $customer): ?>
                <tr>
                    <td class="text-secondary">#<?= e($customer['id']) ?></td>
                    <td class="cell-text"><?= e($customer['ho_ten']) ?></td>
                    <td class="cell-text"><?= e($customer['email']) ?></td>
                    <td class="cell-text"><?= e($customer['so_dien_thoai']) ?></td>
                    <td class="cell-text"><?= customer_tier_badge($customer['hang_thanh_vien'] ?? 'dong') ?></td>
                    <td class="cell-text"><?= e(money($customer['tong_chi_tieu'])) ?></td>
                    <td class="cell-text"><?= e($customer['ten_nhom']) ?></td>
                    <td class="cell-text"><?= status_badge($customer['trang_thai']) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('khachhang', 'view', ['id' => $customer['id']])) ?>"
                           aria-label="Xem bản ghi #<?= e($customer['id']) ?>"><i class="bi bi-eye"></i></a>
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('khachhang', 'edit', ['id' => $customer['id']])) ?>"
                           aria-label="Sửa bản ghi #<?= e($customer['id']) ?>"><i class="bi bi-pencil-square"></i></a>
                        <button type="button" class="btn btn-sm btn-outline-danger"
                                data-bs-toggle="modal" data-bs-target="#deleteModal"
                                data-delete-url="<?= e(url('khachhang', 'delete', ['id' => $customer['id']])) ?>"
                                data-delete-label="<?= e($customer['ho_ten']) ?>" aria-label="Xóa <?= e($customer['ho_ten']) ?>">
                            <i class="bi bi-trash" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$customers): ?>
                <tr><td colspan="9" class="text-center py-5 text-secondary"><i class="bi bi-inbox fs-1 d-block mb-2"></i>Không có dữ liệu phù hợp.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    pagination($total, $current, 'khachhang', ['q' => $search, 'nhom' => $groupId]);
}

function customer_error(int $status, string $message): void
{
    if (is_ajax()) {
        json_response(false, $message, [], $status);
    }
    http_response_code($status);
    $page = 'khachhang';
    $title = 'Quản lý Khách hàng';
    $state = ['message' => $message];
    require __DIR__ . '/../includes/header.php';
    require __DIR__ . '/../includes/views/error.php';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// Thêm và sửa dùng chung thông báo khi MySQL từ chối dữ liệu.
function customer_save_error(PDOException $exception): string
{
    return match ((int) ($exception->errorInfo[1] ?? 0)) {
        1062 => 'Email, số điện thoại hoặc tên nhóm đã tồn tại.',
        1452 => 'Dữ liệu liên quan đã thay đổi. Vui lòng tải lại trang và chọn lại.',
        default => throw $exception,
    };
}
