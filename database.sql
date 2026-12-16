-- QUẢN LÝ KHÁCH HÀNG & BÁN HÀNG (KHÁCH HÀNG 360): tương thích MySQL 8 / MariaDB 10.4+.
-- Import vào cơ sở dữ liệu mới. Không DROP để tránh xóa dữ liệu đang có.
-- Admin: admin / DemoBTL@2026. Hash tạo bằng PHP password_hash(PASSWORD_DEFAULT).
CREATE DATABASE quan_ly_khach_hang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quan_ly_khach_hang;
SET NAMES utf8mb4;

CREATE TABLE tai_khoan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_dang_nhap VARCHAR(50) NOT NULL UNIQUE,
    mat_khau VARCHAR(255) NOT NULL,
    ho_ten VARCHAR(100) NOT NULL,
    vai_tro ENUM('admin', 'nhan_vien') NOT NULL DEFAULT 'nhan_vien',
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE nhom_khach_hang (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_nhom VARCHAR(100) NOT NULL UNIQUE,
    is_default TINYINT NOT NULL DEFAULT 0,
    mo_ta TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE khach_hang (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ho_ten VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mat_khau VARCHAR(255) NULL,
    so_dien_thoai VARCHAR(20) NOT NULL,
    UNIQUE KEY uq_customer_phone (so_dien_thoai),
    dia_chi VARCHAR(255) NULL,
    ngay_sinh DATE NULL,
    gioi_tinh ENUM('Nam', 'Nữ', 'Khác') NOT NULL,
    id_nhom INT UNSIGNED NOT NULL,
    trang_thai ENUM('hoat_dong', 'bi_khoa', 'da_xoa') NOT NULL DEFAULT 'hoat_dong',
    tong_chi_tieu DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    hang_thanh_vien ENUM('dong', 'bac', 'vang', 'vip') NOT NULL DEFAULT 'dong',
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_khach_hang_ten (ho_ten),
    INDEX idx_khach_hang_sdt (so_dien_thoai),
    INDEX idx_khach_hang_ngay_tao (ngay_tao),
    INDEX idx_khach_hang_trang_thai (trang_thai),
    INDEX idx_khach_hang_hang (hang_thanh_vien),
    CONSTRAINT fk_khach_hang_nhom FOREIGN KEY (id_nhom) REFERENCES nhom_khach_hang(id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE san_pham (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_san_pham VARCHAR(150) NOT NULL,
    gia DECIMAL(15,2) NOT NULL,
    hinh_anh VARCHAR(255) NULL,
    mo_ta TEXT NULL,
    CONSTRAINT chk_san_pham_gia CHECK (gia > 0 AND gia <= 999999999.99)
) ENGINE=InnoDB;

CREATE TABLE don_hang (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_khach_hang INT UNSIGNED NOT NULL,
    id_san_pham INT UNSIGNED NOT NULL,
    so_luong INT UNSIGNED NOT NULL,
    tong_tien DECIMAL(15,2) NOT NULL,
    ma_don VARCHAR(64) NULL,
    ma_dot_dat VARCHAR(64) NULL,
    don_gia DECIMAL(15,2) NULL,
    chiet_khau_phan_tram TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ten_san_pham_snapshot VARCHAR(150) NULL,
    ho_ten_snapshot VARCHAR(100) NULL,
    email_snapshot VARCHAR(150) NULL,
    so_dien_thoai_snapshot VARCHAR(20) NULL,
    dia_chi_snapshot VARCHAR(255) NULL,
    dat_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    giao_luc DATETIME NULL,
    hoan_thanh_luc DATETIME NULL,
    huy_luc DATETIME NULL,
    UNIQUE KEY uq_order_code (ma_don),
    INDEX idx_order_batch (ma_dot_dat),
    ngay_dat DATE NOT NULL,
    trang_thai ENUM('cho_xac_nhan', 'dang_xu_ly', 'hoan_thanh', 'da_huy') NOT NULL DEFAULT 'cho_xac_nhan',
    INDEX idx_don_hang_ngay (ngay_dat),
    INDEX idx_don_hang_trang_thai (trang_thai),
    CONSTRAINT fk_don_hang_khach FOREIGN KEY (id_khach_hang) REFERENCES khach_hang(id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_don_hang_san_pham FOREIGN KEY (id_san_pham) REFERENCES san_pham(id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_don_hang_so_luong CHECK (so_luong BETWEEN 1 AND 100000),
    CONSTRAINT chk_don_hang_tong_tien CHECK (tong_tien > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS so_dia_chi_khach_hang (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_khach_hang INT UNSIGNED NOT NULL,
    ten_nguoi_nhan VARCHAR(100) NOT NULL,
    so_dien_thoai VARCHAR(20) NOT NULL,
    dia_chi VARCHAR(255) NOT NULL,
    nhan_dia_chi VARCHAR(50) NOT NULL DEFAULT 'Nhà riêng',
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_addr_customer (id_khach_hang),
    CONSTRAINT fk_address_khach FOREIGN KEY (id_khach_hang) REFERENCES khach_hang(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dat_lai_mat_khau (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    het_han DATETIME NOT NULL,
    da_dung TINYINT(1) NOT NULL DEFAULT 0,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reset_token (token_hash),
    INDEX idx_reset_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS xac_thuc_email (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_khach_hang INT NOT NULL,
    email VARCHAR(150) NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    mat_khau_hash VARCHAR(255) NOT NULL,
    ho_ten VARCHAR(100) NOT NULL,
    so_dien_thoai VARCHAR(20) NOT NULL,
    dia_chi VARCHAR(255) NULL,
    ngay_sinh DATE NULL,
    gioi_tinh ENUM('Nam', 'Nữ', 'Khác') NOT NULL DEFAULT 'Khác',
    het_han DATETIME NOT NULL,
    da_dung TINYINT(1) NOT NULL DEFAULT 0,
    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_xac_thuc_token (token_hash),
    INDEX idx_xac_thuc_email (email)
) ENGINE=InnoDB;

START TRANSACTION;
INSERT INTO tai_khoan (id, ten_dang_nhap, mat_khau, ho_ten, vai_tro, ngay_tao) VALUES
(1, 'admin', '$2y$10$I6.WgFv8DZw7RJQFBCK1.eg8QBKLmBAPdvSgYV2g5mgy8DYEywdwG', 'Quản trị viên', 'admin', '2026-01-01 08:00:00');

INSERT INTO nhom_khach_hang (id, ten_nhom, mo_ta) VALUES
(1, 'VIP', 'Khách hàng có giá trị mua hàng cao'),
(2, 'Thân thiết', 'Khách hàng quay lại thường xuyên'),
(3, 'Mới', 'Khách hàng vừa đăng ký'),
(4, 'Doanh nghiệp', 'Khách hàng tổ chức, công ty'),
(5, 'Tiềm năng', 'Đã liên hệ, cần chăm sóc thêm'),
(6, 'Đại lý', 'Đối tác phân phối sản phẩm'),
(7, 'Sinh viên', 'Khách hàng thuộc nhóm sinh viên'),
(8, 'Khách online', 'Khách mua qua kênh trực tuyến'),
(9, 'Khách giới thiệu', 'Được khách hàng khác giới thiệu'),
(10, 'Cần chăm sóc', 'Cần chủ động liên hệ lại');

-- Dữ liệu hoàn toàn giả lập phục vụ bài tập; email dùng tên miền example.com.
-- Mật khẩu demo cho tất cả khách hàng là: DemoKhach@2026 (đã băm bằng password_hash).
INSERT INTO khach_hang (id, ho_ten, email, mat_khau, so_dien_thoai, dia_chi, ngay_sinh, gioi_tinh, id_nhom, trang_thai, ngay_tao) VALUES
(1, 'Nguyễn Minh An', 'minhan@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000001', 'Ba Đình, Hà Nội', '1995-03-12', 'Nam', 1, 'hoat_dong', '2026-01-10 09:00:00'),
(2, 'Trần Ngọc Linh', 'ngoclinh@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000002', 'Cầu Giấy, Hà Nội', '1998-07-24', 'Nữ', 2, 'hoat_dong', '2026-01-15 10:00:00'),
(3, 'Lê Hoàng Nam', 'hoangnam@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000003', 'Hải Châu, Đà Nẵng', '1992-11-06', 'Nam', 3, 'hoat_dong', '2026-02-02 08:30:00'),
(4, 'Phạm Thu Hà', 'thuha@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000004', 'Quận 1, TP. Hồ Chí Minh', '1990-05-19', 'Nữ', 4, 'hoat_dong', '2026-02-12 14:00:00'),
(5, 'Hoàng Đức Anh', 'ducanh@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000005', 'Ninh Kiều, Cần Thơ', '1997-09-21', 'Nam', 5, 'hoat_dong', '2026-03-01 09:00:00'),
(6, 'Vũ Bảo Châu', 'baochau@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000006', 'Lê Chân, Hải Phòng', '1994-12-08', 'Nữ', 6, 'hoat_dong', '2026-03-10 15:00:00'),
(7, 'Đặng Gia Huy', 'giahuy@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000007', 'Đống Đa, Hà Nội', '2003-06-15', 'Nam', 7, 'hoat_dong', '2026-04-01 09:30:00'),
(8, 'Bùi Mai Phương', 'maiphuong@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000008', 'Thanh Khê, Đà Nẵng', '2000-02-28', 'Nữ', 8, 'hoat_dong', '2026-04-20 16:00:00'),
(9, 'Đỗ Khánh Duy', 'khanhduy@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000009', 'Thủ Đức, TP. Hồ Chí Minh', '1996-08-30', 'Khác', 9, 'hoat_dong', '2026-05-01 11:00:00'),
(10, 'Ngô Thanh Trúc', 'thanhtruc@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000010', 'Thuận Hóa, Huế', '1999-10-10', 'Nữ', 10, 'hoat_dong', '2026-05-15 08:00:00'),
(11, 'Dương Quốc Bảo', 'quocbao@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000011', 'Hoàng Mai, Hà Nội', '1993-04-22', 'Nam', 1, 'hoat_dong', '2026-06-01 13:00:00'),
(12, 'Đinh Tú Anh', 'tuanh@example.com', '$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi', '0900000012', 'Bình Thạnh, TP. Hồ Chí Minh', '2001-01-17', 'Nữ', 2, 'hoat_dong', '2026-06-12 10:00:00');

INSERT INTO san_pham (id, ten_san_pham, gia, hinh_anh, mo_ta) VALUES
(1, 'Bàn phím cơ K87', 850000.00, 'uploads/products/p01_ban_phim_co.png', 'Bàn phím 87 phím, kết nối USB'),
(2, 'Chuột không dây M20', 250000.00, 'uploads/products/p02_chuot_khong_day.png', 'Chuột văn phòng, kết nối không dây'),
(3, 'Tai nghe H100', 650000.00, 'uploads/products/p03_tai_nghe.png', 'Tai nghe có microphone'),
(4, 'Màn hình 24 inch', 3200000.00, 'uploads/products/p04_man_hinh.png', 'Màn hình IPS Full HD'),
(5, 'Đế tản nhiệt laptop', 350000.00, 'uploads/products/p05_de_tan_nhiet.png', 'Hai quạt làm mát, phù hợp laptop 15 inch'),
(6, 'USB 64GB', 150000.00, 'uploads/products/p06_usb_64gb.png', 'Bộ nhớ USB 3.0'),
(7, 'Ổ cứng SSD 512GB', 1100000.00, 'uploads/products/p07_o_cung_ssd.png', 'Ổ cứng SSD SATA'),
(8, 'Webcam Full HD', 750000.00, 'uploads/products/p08_webcam.png', 'Webcam phục vụ học và họp trực tuyến'),
(9, 'Loa vi tính S10', 450000.00, 'uploads/products/p09_loa_vi_tinh.png', 'Bộ loa để bàn'),
(10, 'Balo laptop 15 inch', 480000.00, 'uploads/products/p10_balo_laptop.png', 'Balo có ngăn chống sốc');

INSERT INTO don_hang (id, id_khach_hang, id_san_pham, so_luong, tong_tien, ngay_dat, trang_thai) VALUES
(1, 1, 1, 2, 1700000.00, '2026-07-01', 'hoan_thanh'),
(2, 2, 2, 1, 250000.00, '2026-07-05', 'hoan_thanh'),
(3, 3, 3, 1, 650000.00, '2026-08-10', 'hoan_thanh'),
(4, 4, 4, 3, 9600000.00, '2026-08-12', 'hoan_thanh'),
(5, 5, 5, 1, 350000.00, '2026-09-03', 'da_huy'),
(6, 6, 6, 10, 1500000.00, '2026-09-15', 'hoan_thanh'),
(7, 7, 7, 1, 1100000.00, '2026-10-01', 'hoan_thanh'),
(8, 8, 8, 2, 1500000.00, '2026-10-05', 'dang_xu_ly'),
(9, 9, 9, 1, 450000.00, '2026-10-10', 'cho_xac_nhan'),
(10, 10, 10, 1, 480000.00, '2026-10-12', 'dang_xu_ly'),
(11, 1, 7, 2, 2200000.00, '2026-10-15', 'hoan_thanh'),
(12, 12, 2, 2, 500000.00, '2026-10-20', 'cho_xac_nhan');
-- Bổ sung seed để mỗi bảng đạt ít nhất 15 dòng. Tất cả tài khoản demo dùng DemoBTL@2026.
INSERT INTO tai_khoan (ten_dang_nhap, mat_khau, ho_ten, vai_tro)
SELECT CONCAT('staff', n), '$2y$10$I6.WgFv8DZw7RJQFBCK1.eg8QBKLmBAPdvSgYV2g5mgy8DYEywdwG', CONCAT('Nhân viên demo ', n), 'nhan_vien'
FROM (SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14) seed;
INSERT INTO nhom_khach_hang (ten_nhom, mo_ta) VALUES
('Văn phòng','Khách văn phòng'),('Gia đình','Khách hộ gia đình'),('Giáo viên','Khách giáo dục'),('Đối tác','Khách đối tác'),('Khách sự kiện','Khách tham dự sự kiện');
UPDATE nhom_khach_hang SET is_default = 1 WHERE id = 3;
INSERT INTO khach_hang (ho_ten,email,mat_khau,so_dien_thoai,dia_chi,ngay_sinh,gioi_tinh,id_nhom,trang_thai) VALUES
('Nguyễn Lan','lan13@example.com','$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi','0900000013','Hà Nội','1998-02-12','Nữ',13,'hoat_dong'),
('Trần Bảo','bao14@example.com','$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi','0900000014','Đà Nẵng','1990-09-02','Nam',14,'hoat_dong'),
('Lê Minh','minh15@example.com','$2y$10$bhZujxxSAr61DfRHkC4SCOWMmB/a3DJ8SG/05wqJeTVLNjpm86jWi','0900000015','TP. Hồ Chí Minh','2000-07-09','Khác',15,'hoat_dong');
INSERT INTO san_pham (ten_san_pham,gia,hinh_anh,mo_ta) VALUES
('Cáp USB-C',120000,'uploads/products/p11_cap_usbc.png','Cáp sạc và truyền dữ liệu'),('Giá đỡ laptop',290000,'uploads/products/p12_gia_do_laptop.png','Giá đỡ điều chỉnh độ cao'),('Bàn di chuột',90000,'uploads/products/p13_ban_di_chuot.png','Bàn di chuột vải'),('Hub USB 4 cổng',390000,'uploads/products/p14_hub_usb.png','Hub mở rộng kết nối'),('Đèn bàn LED',420000,'uploads/products/p15_den_ban_led.png','Đèn bàn ánh sáng dịu');
INSERT INTO don_hang (id_khach_hang,id_san_pham,so_luong,tong_tien,ngay_dat,trang_thai) VALUES
(13,13,2,180000.00,'2026-10-21','cho_xac_nhan'),(14,14,1,390000.00,'2026-10-22','dang_xu_ly'),(15,15,1,420000.00,'2026-10-23','hoan_thanh');
-- Mốc lịch sử seed giả lập; migration dữ liệu thật không tự bịa mốc hoàn thành.
UPDATE don_hang d JOIN khach_hang k ON k.id=d.id_khach_hang JOIN san_pham s ON s.id=d.id_san_pham
SET d.ma_don=LOWER(REPLACE(UUID(),'-','')), d.ma_dot_dat=LOWER(REPLACE(UUID(),'-','')),
 d.don_gia=ROUND(d.tong_tien/d.so_luong,2),d.ten_san_pham_snapshot=s.ten_san_pham,
 d.ho_ten_snapshot=k.ho_ten,d.email_snapshot=k.email,d.so_dien_thoai_snapshot=k.so_dien_thoai,d.dia_chi_snapshot=k.dia_chi,
 d.dat_luc=TIMESTAMP(d.ngay_dat,'09:00:00'),
 d.giao_luc=IF(d.trang_thai IN ('dang_xu_ly','hoan_thanh'),TIMESTAMP(d.ngay_dat,'11:00:00'),NULL),
 d.hoan_thanh_luc=IF(d.trang_thai='hoan_thanh',TIMESTAMP(d.ngay_dat,'16:00:00'),NULL),
 d.huy_luc=IF(d.trang_thai='da_huy',TIMESTAMP(d.ngay_dat,'12:00:00'),NULL);

-- Đồng bộ tổng chi tiêu và phân hạng thành viên tự động
UPDATE khach_hang k
LEFT JOIN (
    SELECT id_khach_hang, COALESCE(SUM(tong_tien), 0) AS total_spent
    FROM don_hang
    WHERE trang_thai = 'hoan_thanh'
    GROUP BY id_khach_hang
) d ON d.id_khach_hang = k.id
SET k.tong_chi_tieu = COALESCE(d.total_spent, 0),
    k.hang_thanh_vien = CASE
        WHEN COALESCE(d.total_spent, 0) >= 5000000 THEN 'vip'
        WHEN COALESCE(d.total_spent, 0) >= 2000000 THEN 'vang'
        WHEN COALESCE(d.total_spent, 0) >= 500000 THEN 'bac'
        ELSE 'dong'
    END;

-- Khởi tạo địa chỉ mẫu cho tài khoản demo (khách hàng id=1)
INSERT INTO so_dia_chi_khach_hang (id_khach_hang, ten_nguoi_nhan, so_dien_thoai, dia_chi, nhan_dia_chi, is_default)
SELECT 1, 'Nguyễn Minh An', '0900000001', 'Số 15 Phố Kim Mã, P. Kim Mã, Q. Ba Đình, Hà Nội', 'Nhà riêng', 1
WHERE NOT EXISTS (SELECT 1 FROM so_dia_chi_khach_hang WHERE id_khach_hang = 1);

INSERT INTO so_dia_chi_khach_hang (id_khach_hang, ten_nguoi_nhan, so_dien_thoai, dia_chi, nhan_dia_chi, is_default)
SELECT 1, 'Nguyễn Minh An', '0900000001', 'Tòa nhà FPT Tower, Số 10 Phạm Văn Bạch, Cầu Giấy, Hà Nội', 'Công ty', 0
WHERE (SELECT COUNT(*) FROM so_dia_chi_khach_hang WHERE id_khach_hang = 1) = 1;

COMMIT;
