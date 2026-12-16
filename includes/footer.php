        <footer class="app-footer mt-5 pt-3 text-secondary small">
            Khách Hàng 360 · Hệ thống quản lý khách hàng & bán hàng trực tuyến
        </footer>
    </main>
</div>

<!-- Modal xác nhận xóa dùng chung -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="deleteModalLabel">Xác nhận xóa</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc muốn xóa <strong id="deleteLabel"></strong>?</p>
                <p class="text-secondary small mb-0">Thao tác không thể hoàn tác.
                    <?php if ($page === 'khachhang'): ?>
                        Nếu đã có đơn hàng, hồ sơ sẽ được ẩn danh và giữ liên kết với đơn.
                    <?php elseif ($page === 'nhomkh' || $page === 'sanpham'): ?>
                        Bản ghi đang được sử dụng sẽ không bị xóa.
                    <?php endif; ?>
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy bỏ</button>
                <form id="deleteForm" method="post" action="index.php">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Xóa bản ghi</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<?php if (($state['view'] ?? '') === 'list'): ?>
    <script src="<?= e(base_url('assets/js/crud.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
