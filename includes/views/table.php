<div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <caption class="visually-hidden">Danh sách <?= e($module['singular']) ?></caption>
        <thead>
            <tr>
                <th scope="col">Mã</th>
                <?php foreach ($module['columns'] as $label): ?>
                    <th scope="col"><?= e($label) ?></th>
                <?php endforeach; ?>
                <th scope="col" class="text-end">Thao tác</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($state['rows'] as $record): ?>
            <tr>
                <td class="text-secondary">#<?= e($record['id']) ?></td>
                <?php foreach ($module['columns'] as $column => $label): ?>
                    <td class="<?= in_array($column, ['tong_tien', 'gia'], true) ? 'text-nowrap' : 'cell-text' ?>">
                        <?php if ($column === 'trang_thai'): ?>
                            <?= status_badge($record[$column]) ?>
                        <?php elseif ($column === 'hang_thanh_vien'): ?>
                            <?= customer_tier_badge($record[$column] ?? 'dong') ?>
                        <?php elseif (in_array($column, ['tong_tien', 'gia', 'tong_chi_tieu'], true)): ?>
                            <?= e(money($record[$column])) ?>
                        <?php elseif ($column === 'ngay_dat'): ?>
                            <?= e(date('d/m/Y', strtotime($record[$column]))) ?>
                        <?php else: ?>
                            <?= e($record[$column]) ?>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
                <td class="text-end text-nowrap">
                    <?php if ($page === 'donhang'): ?>
                        <a class="btn btn-sm btn-outline-info" href="<?= e(base_url('print.php?id=' . $record['id'])) ?>" target="_blank" title="In phiếu đơn hàng"><i class="bi bi-printer"></i></a>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url($page, 'view', ['id' => $record['id']])) ?>" aria-label="Xem bản ghi #<?= e($record['id']) ?>"><i class="bi bi-eye"></i></a>
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(url($page, 'edit', ['id' => $record['id']])) ?>" aria-label="Sửa bản ghi #<?= e($record['id']) ?>"><i class="bi bi-pencil-square"></i></a>
                    <?php $label = $page === 'donhang' ? 'Đơn hàng #' . $record['id'] : $record[$module['name']]; ?>
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-bs-toggle="modal" data-bs-target="#deleteModal"
                            data-delete-url="<?= e(url($page, 'delete', ['id' => $record['id']])) ?>"
                            data-delete-label="<?= e($label) ?>" aria-label="Xóa <?= e($label) ?>">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                    </button>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$state['rows']): ?>
            <tr><td colspan="<?= count($module['columns']) + 2 ?>" class="text-center py-5 text-secondary"><i class="bi bi-inbox fs-1 d-block mb-2"></i>Không có dữ liệu phù hợp.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
$params = [];
if ($page === 'sanpham' || $page === 'nhomkh') { $params = ['q' => $state['search']]; }
elseif ($page === 'donhang') { $params = ['trang_thai' => $state['status'] ?? '']; }
pagination($state['total'], $state['current'], $page, $params);
?>
