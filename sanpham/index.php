<?php
return [
    'table' => 'san_pham', 'title' => 'Sản phẩm', 'singular' => 'sản phẩm', 'name' => 'ten_san_pham', 'icon' => 'box-seam',
    // SQL của trang quản trị. PDO gắn giá trị cho các tham số bắt đầu bằng dấu hai chấm.
    'select' => 'SELECT t.* FROM san_pham t',
    'insert' => 'INSERT INTO san_pham (ten_san_pham, gia, mo_ta)
                 VALUES (:ten_san_pham, :gia, :mo_ta)',
    'update' => 'UPDATE san_pham SET ten_san_pham = :ten_san_pham, gia = :gia, mo_ta = :mo_ta
                 WHERE id = :id',
    'delete' => 'DELETE FROM san_pham WHERE id = :id',

    // Mỗi khóa trong fields là tên ô nhập trên form và tên tham số SQL.
    'columns' => ['ten_san_pham' => 'Tên sản phẩm', 'gia' => 'Đơn giá', 'mo_ta' => 'Mô tả'],
    'fields' => [
        'ten_san_pham' => ['label' => 'Tên sản phẩm', 'type' => 'text', 'required' => true, 'max' => 150],
        'gia' => ['label' => 'Đơn giá (VNĐ)', 'type' => 'number', 'required' => true, 'min' => '0.01', 'maxNumber' => '999999999.99', 'step' => '0.01'],
        'mo_ta' => ['label' => 'Mô tả', 'type' => 'textarea', 'max' => 2000],
    ],
];
