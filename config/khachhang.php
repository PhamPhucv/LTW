<?php
// Khai báo trường và truy vấn cố định, không lấy tên bảng/cột từ request.
return [
    'table' => 'khach_hang', 'title' => 'Khách hàng', 'singular' => 'khách hàng', 'name' => 'ho_ten', 'icon' => 'people',
    // SQL của trang quản trị. PDO gắn giá trị cho các tham số bắt đầu bằng dấu hai chấm.
    'select' => 'SELECT t.*, n.ten_nhom FROM khach_hang t JOIN nhom_khach_hang n ON n.id = t.id_nhom',

    // Mỗi khóa trong fields là tên ô nhập trên form và tên tham số SQL.
    'columns' => ['ho_ten' => 'Họ tên', 'email' => 'Email', 'so_dien_thoai' => 'Điện thoại', 'hang_thanh_vien' => 'Hạng VIP', 'tong_chi_tieu' => 'Tổng chi tiêu', 'ten_nhom' => 'Nhóm', 'trang_thai' => 'Trạng thái'],
    'fields' => [
        'ho_ten' => ['label' => 'Họ tên', 'type' => 'text', 'required' => true, 'max' => 100],
        'email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'max' => 150],
        'so_dien_thoai' => ['label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'max' => 20],
        'dia_chi' => ['label' => 'Địa chỉ', 'type' => 'textarea', 'max' => 255],
        'ngay_sinh' => ['label' => 'Ngày sinh', 'type' => 'date', 'past' => true],
        'gioi_tinh' => ['label' => 'Giới tính', 'type' => 'select', 'required' => true, 'options' => ['Nam' => 'Nam', 'Nữ' => 'Nữ', 'Khác' => 'Khác']],
        'id_nhom' => ['label' => 'Nhóm khách hàng', 'type' => 'select', 'required' => true, 'source' => 'groups'],
        'trang_thai' => ['label' => 'Trạng thái', 'type' => 'select', 'required' => true, 'options' => ['hoat_dong' => 'Hoạt động', 'bi_khoa' => 'Bị khóa', 'da_xoa' => 'Đã xóa (Ẩn danh)']],
    ],
];
