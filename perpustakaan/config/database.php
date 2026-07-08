<?php
/**
 * Konfigurasi Koneksi Database
 * Sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS dengan environment kamu
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'perpustakaan');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base URL project (dipakai untuk link foto & redirect). Sesuaikan jika perlu.
define('BASE_URL', '/perpustakaan');

// Path fisik folder upload foto anggota
define('UPLOAD_DIR', __DIR__ . '/../modules/anggota/uploads/');
// Path relatif untuk ditampilkan di <img src="">
define('UPLOAD_URL', BASE_URL . '/modules/anggota/uploads/');

function getConnection()
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('Koneksi database gagal: ' . $e->getMessage());
        }
    }

    return $pdo;
}
