<?php
return [
    'table' => 'nhom_khach_hang', 'title' => 'Nhóm khách hàng', 'singular' => 'nhóm khách hàng', 'name' => 'ten_nhom', 'icon' => 'collection',
    // SQL của trang quản trị. PDO gắn giá trị cho các tham số bắt đầu bằng dấu hai chấm.
    'select' => 'SELECT t.* FROM nhom_khach_hang t',
    'insert' => 'INSERT INTO nhom_khach_hang (ten_nhom, mo_ta) VALUES (:ten_nhom, :mo_ta)',
    'update' => 'UPDATE nhom_khach_hang SET ten_nhom = :ten_nhom, mo_ta = :mo_ta WHERE id = :id',
    'delete' => 'DELETE FROM nhom_khach_hang WHERE id = :id',

    // Mỗi khóa trong fields là tên ô nhập trên form và tên tham số SQL.
    'columns' => ['ten_nhom' => 'Tên nhóm', 'mo_ta' => 'Mô tả'],
    'fields' => [
        'ten_nhom' => ['label' => 'Tên nhóm', 'type' => 'text', 'required' => true, 'max' => 100],
        'mo_ta' => ['label' => 'Mô tả', 'type' => 'textarea', 'max' => 2000],
    ],
];
