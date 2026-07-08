<?php
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getConnection();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'ID anggota tidak valid.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT nama, foto FROM anggota WHERE id_anggota = :id");
$stmt->execute([':id' => $id]);
$anggota = $stmt->fetch();

if (!$anggota) {
    setFlash('error', 'Data anggota tidak ditemukan atau sudah dihapus.');
    header('Location: index.php');
    exit;
}

// Hapus record dari database
$del = $pdo->prepare("DELETE FROM anggota WHERE id_anggota = :id");
$del->execute([':id' => $id]);

// Hapus file foto dari server jika ada
if (!empty($anggota['foto'])) {
    deleteFoto($anggota['foto']);
}

setFlash('success', 'Anggota "' . $anggota['nama'] . '" berhasil dihapus.');
header('Location: index.php');
exit;
