<?php
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getConnection();

// Pakai filter/search yang sama seperti di index.php supaya export sesuai apa yang sedang dilihat user
$search       = trim($_GET['search'] ?? '');
$filterStatus = $_GET['status'] ?? '';
$filterJk     = $_GET['jenis_kelamin'] ?? '';

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = "(nama LIKE :search OR email LIKE :search OR telepon LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($filterStatus !== '' && in_array($filterStatus, ['Aktif', 'Nonaktif'], true)) {
    $where[] = "status = :status";
    $params[':status'] = $filterStatus;
}
if ($filterJk !== '' && in_array($filterJk, ['Laki-laki', 'Perempuan'], true)) {
    $where[] = "jenis_kelamin = :jk";
    $params[':jk'] = $filterJk;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT * FROM anggota $whereSql ORDER BY id_anggota ASC");
$stmt->execute($params);
$data = $stmt->fetchAll();

// ==========================================================
// Output sebagai CSV (Excel-compatible) - tanpa dependency luar
// ==========================================================
$filename = 'data_anggota_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// BOM supaya karakter dibaca benar oleh Excel
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Header kolom
fputcsv($output, [
    'Kode Anggota', 'Nama', 'Email', 'Telepon', 'Alamat',
    'Tanggal Lahir', 'Jenis Kelamin', 'Pekerjaan',
    'Tanggal Daftar', 'Status',
]);

foreach ($data as $row) {
    fputcsv($output, [
        $row['kode_anggota'],
        $row['nama'],
        $row['email'],
        $row['telepon'],
        $row['alamat'],
        $row['tanggal_lahir'],
        $row['jenis_kelamin'],
        $row['pekerjaan'],
        $row['tanggal_daftar'],
        $row['status'],
    ]);
}

fclose($output);
exit;
