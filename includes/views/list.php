<section class="card content-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h2 class="h5 mb-0">Danh sách <?= e($module['singular']) ?></h2>
            <a class="btn btn-primary" href="<?= e(url($page, 'create')) ?>"><i class="bi bi-plus-lg me-2"></i>Thêm mới</a>
        </div>

        <?php if ($page === 'sanpham'): ?>
            <form id="filterForm" method="get" action="index.php" class="row g-2 mb-4">
                <input type="hidden" name="page" value="sanpham">
                <div class="col-md-9">
                    <label class="form-label" for="search">Tìm sản phẩm</label>
                    <input id="search" class="form-control" type="search" name="q" value="<?= e($state['search']) ?>" placeholder="Nhập tên sản phẩm cần tìm...">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Tìm kiếm</button>
                    <a class="btn btn-outline-secondary" href="<?= e(url($page)) ?>">Đặt lại</a>
                </div>
            </form>
        <?php elseif ($page === 'nhomkh'): ?>
            <form id="filterForm" method="get" action="index.php" class="row g-2 mb-4">
                <input type="hidden" name="page" value="nhomkh">
                <div class="col-md-9">
                    <label class="form-label" for="search">Tìm nhóm</label>
                    <input id="search" class="form-control" type="search" name="q" value="<?= e($state['search']) ?>" placeholder="Nhập tên nhóm...">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Tìm kiếm</button>
                    <a class="btn btn-outline-secondary" href="<?= e(url($page)) ?>">Đặt lại</a>
                </div>
            </form>
        <?php elseif ($page === 'donhang'): ?>
            <form id="filterForm" method="get" action="index.php" class="row g-2 mb-4">
                <input type="hidden" name="page" value="donhang">
                <div class="col-md-9">
                    <label class="form-label" for="statusFilter">Lọc theo trạng thái</label>
                    <select id="statusFilter" class="form-select" name="trang_thai">
                        <option value="">Tất cả trạng thái</option>
                        <?php foreach (order_statuses() as $k => $label): ?>
                            <option value="<?= e($k) ?>" <?= ($state['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-filter me-1"></i>Lọc</button>
                    <a class="btn btn-outline-secondary" href="<?= e(url($page)) ?>">Đặt lại</a>
                </div>
            </form>
        <?php endif; ?>

        <div id="listMessage" role="status" aria-live="polite"></div>
        <div id="listResults" aria-live="polite">
            <?php require __DIR__ . '/table.php'; ?>
        </div>
    </div>
</section>
