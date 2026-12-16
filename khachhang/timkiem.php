<?php
declare(strict_types=1);

// 1. Đọc ô tìm kiếm, nhóm khách hàng và số trang từ URL.
$search = input($_GET, 'q');
$groupId = input($_GET, 'nhom');
$current = positive_int(input($_GET, 'p')) ?? 1;
$conditions = [];
$params = [];

// 2. Tìm theo tên, email hoặc số điện thoại và lọc thêm theo nhóm nếu có.
if ($search !== '') {
    // Dấu % và _ do người dùng nhập được hiểu là ký tự bình thường.
    $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
    $conditions[] = "(k.ho_ten LIKE :name ESCAPE '!' OR k.email LIKE :email ESCAPE '!'
                      OR k.so_dien_thoai LIKE :phone ESCAPE '!')";
    $params = ['name' => $term, 'email' => $term, 'phone' => $term];
}
if ($groupId !== '') {
    $conditions[] = 'k.id_nhom = :group_id';
    $params['group_id'] = positive_int($groupId) ?? 0;
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

// 3. Đếm số khách phù hợp để phân trang, mỗi trang 10 người.
$count = $connection->prepare('SELECT COUNT(*) FROM khach_hang k' . $where);
$count->execute($params);
$total = (int) $count->fetchColumn();
$current = min($current, max(1, (int) ceil($total / 10)));

// 4. Lấy dữ liệu cho bảng ở index.php. Khách vừa thêm có ID lớn nhất.
$sql = 'SELECT k.id, k.ho_ten, k.email, k.so_dien_thoai, k.hang_thanh_vien,
               k.tong_chi_tieu, n.ten_nhom, k.trang_thai
        FROM khach_hang k JOIN nhom_khach_hang n ON k.id_nhom = n.id'
        . $where . ' ORDER BY k.id DESC LIMIT 10 OFFSET :offset';
$statement = $connection->prepare($sql);
foreach ($params as $name => $value) {
    $statement->bindValue(':' . $name, $value);
}
$statement->bindValue(':offset', ($current - 1) * 10, PDO::PARAM_INT);
$statement->execute();
$customers = $statement->fetchAll();
