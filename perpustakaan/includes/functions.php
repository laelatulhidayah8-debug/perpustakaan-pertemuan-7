<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ==========================================================
   OUTPUT HELPER
========================================================== */
function e($string)
{
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/* ==========================================================
   FLASH MESSAGE (session based)
========================================================== */
function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/* ==========================================================
   VALIDASI
========================================================== */

// Validasi format email
function isValidEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validasi format telepon Indonesia: diawali 08, panjang 10-13 digit
function isValidPhone($phone)
{
    return (bool) preg_match('/^08[0-9]{8,11}$/', $phone);
}

// Validasi umur minimal 10 tahun berdasarkan tanggal lahir
function isValidAge($tanggalLahir, $minAge = 10)
{
    try {
        $lahir = new DateTime($tanggalLahir);
        $sekarang = new DateTime();
        if ($lahir > $sekarang) {
            return false; // tanggal lahir di masa depan
        }
        $umur = $lahir->diff($sekarang)->y;
        return $umur >= $minAge;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Validasi seluruh data form anggota.
 * $excludeId dipakai saat edit, supaya cek unik email/kode tidak bentrok dengan data sendiri.
 * Mengembalikan array pesan error (kosong jika valid semua).
 */
function validateAnggota($data, $pdo, $excludeId = null)
{
    $errors = [];

    // Required fields
    $required = [
        'kode_anggota'   => 'Kode anggota',
        'nama'           => 'Nama',
        'email'          => 'Email',
        'telepon'        => 'Telepon',
        'alamat'         => 'Alamat',
        'tanggal_lahir'  => 'Tanggal lahir',
        'jenis_kelamin'  => 'Jenis kelamin',
        'tanggal_daftar' => 'Tanggal daftar',
    ];

    foreach ($required as $field => $label) {
        if (empty(trim($data[$field] ?? ''))) {
            $errors[$field] = "$label wajib diisi.";
        }
    }

    // Kalau ada field kosong yang krusial, hentikan validasi lanjutan untuk field itu
    if (!empty($data['email']) && !isValidEmail($data['email'])) {
        $errors['email'] = 'Format email tidak valid.';
    }

    if (!empty($data['telepon']) && !isValidPhone($data['telepon'])) {
        $errors['telepon'] = 'Format telepon tidak valid. Gunakan format 08xxxxxxxxxx (10-13 digit).';
    }

    if (!empty($data['tanggal_lahir']) && !isValidAge($data['tanggal_lahir'])) {
        $errors['tanggal_lahir'] = 'Umur anggota minimal 10 tahun.';
    }

    if (!empty($data['jenis_kelamin']) && !in_array($data['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
        $errors['jenis_kelamin'] = 'Jenis kelamin tidak valid.';
    }

    if (!empty($data['status']) && !in_array($data['status'], ['Aktif', 'Nonaktif'], true)) {
        $errors['status'] = 'Status tidak valid.';
    }

    // Cek unik kode_anggota
    if (!empty($data['kode_anggota'])) {
        $sql = "SELECT id_anggota FROM anggota WHERE kode_anggota = :kode";
        $params = [':kode' => $data['kode_anggota']];
        if ($excludeId) {
            $sql .= " AND id_anggota != :id";
            $params[':id'] = $excludeId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetch()) {
            $errors['kode_anggota'] = 'Kode anggota sudah digunakan.';
        }
    }

    // Cek unik email
    if (!empty($data['email']) && isValidEmail($data['email'])) {
        $sql = "SELECT id_anggota FROM anggota WHERE email = :email";
        $params = [':email' => $data['email']];
        if ($excludeId) {
            $sql .= " AND id_anggota != :id";
            $params[':id'] = $excludeId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetch()) {
            $errors['email'] = 'Email sudah digunakan anggota lain.';
        }
    }

    return $errors;
}

/* ==========================================================
   GENERATE KODE ANGGOTA OTOMATIS (ANG0001, ANG0002, ...)
========================================================== */
function generateKodeAnggota($pdo)
{
    $stmt = $pdo->query("SELECT kode_anggota FROM anggota ORDER BY id_anggota DESC LIMIT 1");
    $last = $stmt->fetchColumn();

    if ($last && preg_match('/(\d+)$/', $last, $m)) {
        $next = (int) $m[1] + 1;
    } else {
        $next = 1;
    }

    return 'ANG' . str_pad($next, 4, '0', STR_PAD_LEFT);
}

/* ==========================================================
   UPLOAD FOTO
========================================================== */

/**
 * Menangani upload foto. Mengembalikan array [success(bool), filename|error]
 */
function handleUploadFoto($file)
{
    // Tidak ada file dipilih -> bukan error, cukup return null (optional)
    if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [true, null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, 'Terjadi kesalahan saat upload foto.'];
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
    $maxSize = 2 * 1024 * 1024; // 2MB

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedTypes, true)) {
        return [false, 'Format foto harus JPG, PNG, atau WEBP.'];
    }

    if ($file['size'] > $maxSize) {
        return [false, 'Ukuran foto maksimal 2MB.'];
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'anggota_' . uniqid() . '_' . time() . '.' . strtolower($ext);
    $destination = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return [false, 'Gagal menyimpan file foto.'];
    }

    return [true, $filename];
}

/**
 * Hapus file foto lama dari folder uploads (jika ada)
 */
function deleteFoto($filename)
{
    if (!empty($filename)) {
        $path = UPLOAD_DIR . $filename;
        if (file_exists($path)) {
            @unlink($path);
        }
    }
}

/* ==========================================================
   FORMAT TANGGAL INDONESIA
========================================================== */
function formatTanggalIndo($tanggal)
{
    if (empty($tanggal)) return '-';
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $ts = strtotime($tanggal);
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}
