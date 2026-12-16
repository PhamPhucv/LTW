<?php
declare(strict_types=1);

function load_options(array $module): array
{
    $sources = [
        'groups' => 'SELECT id, ten_nhom AS label FROM nhom_khach_hang ORDER BY ten_nhom',
        'customers' => "SELECT id, CONCAT(ho_ten, ' · ', so_dien_thoai, ' (#', id, ')') AS label FROM khach_hang ORDER BY ho_ten",
        'products' => 'SELECT id, ten_san_pham AS label, gia FROM san_pham ORDER BY ten_san_pham',
    ];
    $options = [];
    foreach ($module['fields'] as $name => $field) {
        if (isset($field['source'])) {
            $options[$name] = db()->query($sources[$field['source']])->fetchAll();
        }
    }
    return $options;
}

function find_record(array $module, int $id): ?array
{
    $statement = db()->prepare($module['select'] . ' WHERE t.id = :id');
    $statement->execute(['id' => $id]);
    return $statement->fetch() ?: null;
}

// Xem chi tiết. Riêng khách hàng có thêm lịch sử đơn hàng.
function detail_state(string $page, array $record): array
{
    $state = ['view' => 'detail', 'record' => $record];
    $id = $record['id'];
    if ($page === 'khachhang') {
        $statement = db()->prepare('SELECT COUNT(*) FROM don_hang WHERE id_khach_hang = :id');
        $statement->execute(['id' => $id]);
        $state['total'] = (int) $statement->fetchColumn();
        $state['current'] = min(positive_int(input($_GET, 'p')) ?? 1, max(1, (int) ceil($state['total'] / 10)));
        $statement = db()->prepare('SELECT d.*, s.ten_san_pham FROM don_hang d JOIN san_pham s ON s.id = d.id_san_pham WHERE d.id_khach_hang = :id ORDER BY d.ngay_dat DESC, d.id DESC LIMIT :limit OFFSET :offset');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':limit', 10, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($state['current'] - 1) * 10, PDO::PARAM_INT);
        $statement->execute();
        $state['orders'] = $statement->fetchAll();
    }
    return $state;
}

// Tìm kiếm, lọc và phân trang. Cả trang đầy đủ và AJAX dùng chung truy vấn này.
function list_state(string $page, array $module): array
{
    $state = ['view' => 'list'];
    $state['search'] = input($_GET, 'q');
    // LIKE tìm chuỗi con. Nhập % hoặc _ thì tìm chính ký tự ấy.
    $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $state['search']) . '%';
    $where = [];
    $params = [];
    if ($page === 'sanpham' && $state['search'] !== '') {
        $where[] = "t.ten_san_pham LIKE :term ESCAPE '!'";
        $params = ['term' => $term];
    } elseif ($page === 'nhomkh' && $state['search'] !== '') {
        $where[] = "t.ten_nhom LIKE :term ESCAPE '!'";
        $params = ['term' => $term];
    } elseif ($page === 'donhang') {
        $state['status'] = input($_GET, 'trang_thai');
        if ($state['status'] !== '') {
            $where[] = 't.trang_thai = :status';
            $params = ['status' => $state['status']];
        }
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $count = db()->prepare('SELECT COUNT(*) FROM `' . $module['table'] . '` t' . $whereSql);
    $count->execute($params);
    $state['total'] = (int) $count->fetchColumn();
    $state['current'] = min(positive_int(input($_GET, 'p')) ?? 1, max(1, (int) ceil($state['total'] / 10)));
    $statement = db()->prepare($module['select'] . $whereSql . ' ORDER BY t.id DESC LIMIT :limit OFFSET :offset');
    foreach ($params as $name => $value) {
        $statement->bindValue(':' . $name, $value);
    }
    $statement->bindValue(':limit', 10, PDO::PARAM_INT);
    $statement->bindValue(':offset', ($state['current'] - 1) * 10, PDO::PARAM_INT);
    $statement->execute();
    $state['rows'] = $statement->fetchAll();
    return $state;
}
