<?php
return [
    'table' => 'don_hang', 'title' => 'Đơn hàng', 'singular' => 'đơn hàng', 'name' => 'id', 'icon' => 'receipt',
    // SQL của trang quản trị. PDO gắn giá trị cho các tham số bắt đầu bằng dấu hai chấm.
    'select' => 'SELECT t.*, k.ho_ten AS ten_khach_hang, s.ten_san_pham FROM don_hang t JOIN khach_hang k ON k.id = t.id_khach_hang JOIN san_pham s ON s.id = t.id_san_pham',
    'insert' => 'INSERT INTO don_hang (id_khach_hang, id_san_pham, so_luong, ngay_dat, trang_thai, tong_tien)
                 VALUES (:id_khach_hang, :id_san_pham, :so_luong, :ngay_dat, :trang_thai, :tong_tien)',
    'update' => 'UPDATE don_hang
                 SET id_khach_hang = :id_khach_hang, id_san_pham = :id_san_pham, so_luong = :so_luong,
                     ngay_dat = :ngay_dat, trang_thai = :trang_thai, tong_tien = :tong_tien
                 WHERE id = :id',
    'delete' => 'DELETE FROM don_hang WHERE id = :id',

    // Mỗi khóa trong fields là tên ô nhập trên form và tên tham số SQL.
    'columns' => ['ten_khach_hang' => 'Khách hàng', 'ten_san_pham' => 'Sản phẩm', 'so_luong' => 'SL', 'tong_tien' => 'Tổng tiền', 'ngay_dat' => 'Ngày đặt', 'trang_thai' => 'Trạng thái'],
    'fields' => [
        'id_khach_hang' => ['label' => 'Khách hàng', 'type' => 'select', 'required' => true, 'source' => 'customers'],
        'id_san_pham' => ['label' => 'Sản phẩm', 'type' => 'select', 'required' => true, 'source' => 'products'],
        'so_luong' => ['label' => 'Số lượng', 'type' => 'number', 'required' => true, 'min' => '1', 'maxNumber' => '100000', 'step' => '1'],
        'ngay_dat' => ['label' => 'Ngày đặt', 'type' => 'date', 'required' => true, 'past' => true],
        'trang_thai' => ['label' => 'Trạng thái', 'type' => 'select', 'required' => true, 'options' => order_statuses()],
    ],
];
