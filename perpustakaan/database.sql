-- ============================================
-- Database: perpustakaan
-- Tabel: anggota
-- ============================================

CREATE DATABASE IF NOT EXISTS perpustakaan;
USE perpustakaan;

CREATE TABLE IF NOT EXISTS anggota (
    id_anggota      INT AUTO_INCREMENT PRIMARY KEY,
    kode_anggota    VARCHAR(20) UNIQUE NOT NULL,
    nama            VARCHAR(100) NOT NULL,
    email           VARCHAR(100) UNIQUE NOT NULL,
    telepon         VARCHAR(15) NOT NULL,
    alamat          TEXT NOT NULL,
    tanggal_lahir   DATE NOT NULL,
    jenis_kelamin   ENUM('Laki-laki', 'Perempuan') NOT NULL,
    pekerjaan       VARCHAR(50),
    tanggal_daftar  DATE NOT NULL,
    status          ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    foto            VARCHAR(255),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Data contoh (opsional, untuk testing)
-- ============================================

INSERT INTO anggota
    (kode_anggota, nama, email, telepon, alamat, tanggal_lahir, jenis_kelamin, pekerjaan, tanggal_daftar, status, foto)
VALUES
    ('ANG0001', 'Ahmad Fauzi', 'ahmad.fauzi@mail.com', '081234567890', 'Jl. Merdeka No. 10, Pekalongan', '1998-05-12', 'Laki-laki', 'Mahasiswa', '2024-01-10', 'Aktif', NULL),
    ('ANG0002', 'Siti Nurhaliza', 'siti.nur@mail.com', '082345678901', 'Jl. Pemuda No. 5, Pekalongan', '2000-08-20', 'Perempuan', 'Guru', '2024-02-15', 'Aktif', NULL),
    ('ANG0003', 'Budi Santoso', 'budi.santoso@mail.com', '083456789012', 'Jl. Kartini No. 22, Pekalongan', '1995-11-03', 'Laki-laki', 'Wiraswasta', '2024-03-01', 'Nonaktif', NULL),
    ('ANG0004', 'Dewi Lestari', 'dewi.lestari@mail.com', '084567890123', 'Jl. Diponegoro No. 8, Pekalongan', '2002-01-25', 'Perempuan', 'Mahasiswa', '2024-03-20', 'Aktif', NULL),
    ('ANG0005', 'Rizky Pratama', 'rizky.pratama@mail.com', '085678901234', 'Jl. Sudirman No. 15, Pekalongan', '1999-07-14', 'Laki-laki', 'Karyawan Swasta', '2024-04-05', 'Aktif', NULL);
