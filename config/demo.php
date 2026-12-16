<?php
declare(strict_types=1);

// Cấu hình chế độ DEMO cho Khách Hàng 360
// Mặc định: TẮT (false) để bảo mật môi trường thực tế (production).
// Khi bật (true): API sẽ trả về kèm trực tiếp link xác thực tài khoản và link đặt lại mật khẩu để giáo viên/người dùng demo nhanh mà không cần mở hộp thư thật.
return [
    'demo_mode' => false,
];
