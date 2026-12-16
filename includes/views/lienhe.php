<?php declare(strict_types=1); ?>
<!-- ==================== LIÊN HỆ & GÓP Ý ==================== -->
<h1 class="h3 fw-bold mb-4">Liên hệ &amp; Hỗ trợ</h1>
<div class="row g-4">
    <div class="col-md-5">
        <div class="card card-body border-0 shadow-sm p-4 h-100">
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Trụ sở cửa hàng</h2>
            <p class="text-secondary small mb-3">Chúng tôi luôn sẵn sàng lắng nghe mọi ý kiến đóng góp và hỗ trợ quý khách hàng.</p>
            <div class="mb-3">
                <strong>Địa chỉ:</strong><br>
                123 Cầu Giấy, Quan Hoa, Cầu Giấy, Hà Nội
            </div>
            <div class="mb-3">
                <strong>Hotline CSKH:</strong><br>
                <a href="tel:19006868" class="text-decoration-none fw-bold fs-5 text-primary">1900 6868</a> (8h00 - 21h30)
            </div>
            <div class="mb-3">
                <strong>Email hỗ trợ:</strong><br>
                lienhe@khachhang360.vn
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card card-body border-0 shadow-sm p-4">
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-envelope-heart text-primary me-2"></i>Gửi phản hồi / Góp ý</h2>
            <?php
            $contactSent = false;
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $contactSent = true;
            }
            ?>
            <?php if ($contactSent): ?>
                <div class="alert alert-success">Cảm ơn bạn đã gửi ý kiến phản hồi! Chúng tôi sẽ phản hồi lại trong thời gian sớm nhất.</div>
            <?php endif; ?>
            <form method="post" action="<?= e(base_url('index.php?page=contact')) ?>" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Họ tên của bạn *</label>
                    <input class="form-control" name="name" required placeholder="Nguyễn Văn A">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Số điện thoại *</label>
                        <input class="form-control" type="tel" name="phone" required placeholder="0901234567">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email *</label>
                        <input class="form-control" type="email" name="email" required placeholder="email@example.com">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nội dung góp ý *</label>
                    <textarea class="form-control" name="content" rows="4" required placeholder="Nội dung cần hỗ trợ hoặc góp ý..."></textarea>
                </div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-send me-1"></i>Gửi tin nhắn</button>
            </form>
        </div>
    </div>
</div>
