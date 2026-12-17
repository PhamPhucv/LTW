# Khách Hàng 360 · Bài tập lớn Lập trình Web

Website quản lý khách hàng dùng Bootstrap 5.3, PHP thuần và MySQL qua PDO. **Bắt đầu báo cáo ở [khachhang/index.php](khachhang/index.php#L55)**. Mở thêm [khachhang/them.php](khachhang/them.php#L23) để theo dõi một khách từ form đến câu INSERT.

## Chạy trên Windows với XAMPP

1. Cài XAMPP 8.2 vào `C:\xampp` hoặc thư mục `xampp` ở gốc ổ khác. Nếu dùng đường dẫn riêng, đặt biến môi trường `XAMPP_HOME` trỏ tới thư mục cài đặt.
2. Giải nén toàn bộ dự án rồi nhấn đúp `chay_du_an.bat`. BAT tự chạy MariaDB riêng, chọn cổng trống và mở trình duyệt. Không cần bật Apache, MySQL trong XAMPP hay nhập mật khẩu MySQL.
3. Giữ cửa sổ BAT mở. Dùng đường dẫn quản trị hiện trong cửa sổ, thường là [đăng nhập quản trị](http://127.0.0.1:8088/login.php). Nếu cổng bận, chương trình chọn cổng trống tiếp theo đến 8100. Tài khoản mẫu là `admin` với mật khẩu `DemoBTL@2026`.
4. Chọn **Khách hàng**. Khi tập báo cáo, chỉ chỉnh sửa và xóa bản ghi mẫu do mình vừa tạo. Nhấn Ctrl+C để dừng khi dùng xong.

**Dữ liệu demo** gồm 15 khách hàng giả lập, 15 sản phẩm và 15 đơn hàng. Chỉ dùng tài khoản demo khi chạy cục bộ. Không đưa bản xuất dữ liệu thật vào Git.

## Dữ liệu khi chạy bằng BAT

- Lần đầu, chương trình nhập `database.sql` vào MariaDB riêng của dự án. Các lần tiếp theo dùng lại dữ liệu đã lưu, kể cả dữ liệu từng tạo bằng lựa chọn 2 của bản cũ.
- Mở lại từ cùng đường dẫn và cùng tài khoản Windows. Nếu đổi thư mục, chương trình sẽ tạo vùng dữ liệu khác. Dữ liệu và khóa nằm trong `%LOCALAPPDATA%\KhachHang360`. Giữ kín thư mục này.
- MariaDB riêng chỉ nhận kết nối tại 127.0.0.1. Cần XAMPP có `mysql_install_db.exe` và `mysqld.exe` trong `mysql/bin`.
- Để dùng lại MySQL có sẵn, mở CMD trong thư mục dự án và chạy `chay_du_an.bat --mysql`. Chỉ chế độ này mới hỏi mật khẩu khi gặp lỗi 1045. Hai chế độ lưu dữ liệu độc lập.

## Bản đồ code quản lý khách hàng

Trong VS Code, bấm **Ctrl + P**, gõ `khachhang/them.php:23` rồi Enter. Khi đã mở đúng file, dùng **Ctrl + G** để chuyển dòng.

| Thao tác | Nút trong khachhang/index.php | Mở tiếp |
|---|---|---|
| Thêm | [55](khachhang/index.php#L55) | [them.php](khachhang/them.php#L12) · dòng 62–70 là form và nút Lưu, 12–15 nhận POST, 23–30 chạy INSERT và chuyển về danh sách |
| Xem | [120](khachhang/index.php#L120) | [index.php dòng 24](khachhang/index.php#L24) · đọc hồ sơ và lịch sử đơn hàng |
| Sửa | [122](khachhang/index.php#L122) | [sua.php](khachhang/sua.php#L5) · dòng 5 đọc ID, 17 nhận POST, 31–44 UPDATE theo ID |
| Xóa | [126](khachhang/index.php#L126) | [xoa.php](khachhang/xoa.php#L52) · dòng 52 đếm đơn, 58 DELETE nếu chưa có đơn, 64 UPDATE để giữ liên kết khi đã có đơn |
| Tìm kiếm | [74](khachhang/index.php#L74) | [timkiem.php](khachhang/timkiem.php#L5) · dòng 5 đọc từ khóa, 12–22 tạo điều kiện, 32–42 lấy danh sách |

**Thêm, sửa** dùng form POST. **Tìm, lọc nhóm, phân trang và xóa** dùng AJAX. Bật F12 → Network → Fetch/XHR để xem [JavaScript gửi GET và nhận HTML](assets/js/crud.js#L33) hoặc [gửi POST xóa và nhận JSON](assets/js/crud.js#L64).

Đường dẫn `admin/index.php?page=khachhang` được giữ nguyên. [router.php](router.php#L54) hoặc `.htaccess` chuyển yêu cầu đến [includes/quantri.php](includes/quantri.php#L7) để kiểm tra đăng nhập, quyền và chọn module. Mở [khachhang/index.php dòng 9](khachhang/index.php#L9) để chỉ cách PHP chọn file từ tham số action. Các file trong thư mục nghiệp vụ do PHP nạp nội bộ.

## Các phần còn lại

| Vị trí | Nội dung |
|---|---|
| `config/` | Kết nối CSDL, khai báo các trường khách hàng và chế độ demo |
| `includes/` | Đăng nhập, quyền, hàm dùng chung, xử lý quản trị, giao diện, API và chẩn đoán |
| `nhomkh/` | Nhóm khách hàng |
| `sanpham/` | Quản lý, danh mục và chi tiết sản phẩm |
| `donhang/` | Quản lý đơn hàng, giỏ hàng, đặt hàng, tra cứu và in phiếu |
| `assets/` và `uploads/` | Bootstrap, CSS, JavaScript, biểu tượng và ảnh sản phẩm |
| `index.php`, `login.php`, `logout.php` | Điều hướng cửa hàng, đăng nhập, đăng xuất |

## Cài trên máy mới

Dùng PHP 8 trở lên có pdo_mysql. Chỉ import [database.sql](database.sql) vào môi trường mới chưa có dữ liệu dự án. File tạo 5 bảng nghiệp vụ và 3 bảng hỗ trợ. Cấu hình kết nối bằng `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`. Giữ thông tin kết nối riêng tư khi trình chiếu.

## Tài khoản mẫu khi cài mới

| Vai trò | Tên đăng nhập | Mật khẩu | Phạm vi quyền hạn |
|---|---|---|---|
| **Quản trị viên (Admin)** | `admin` | `DemoBTL@2026` | Toàn quyền: Dashboard, Khách hàng, Nhóm, Sản phẩm, Đơn hàng, Đổi mật khẩu |
| **Nhân viên (Staff)** | `staff1` | `DemoBTL@2026` | Chỉ quản lý Đơn hàng và Đổi mật khẩu cá nhân |
