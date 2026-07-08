# Mini Project CRUD — Anggota Perpustakaan

Sistem CRUD lengkap untuk mengelola data anggota perpustakaan. Dibuat dengan **PHP native (PDO)** + **MySQL** + **Bootstrap 5**, tanpa framework/dependency tambahan — tinggal jalankan di XAMPP/Laragon.

## Fitur

- **Read**: list anggota, search (nama/email/telepon), pagination 10/halaman, filter status & jenis kelamin, badge warna, foto profil.
- **Create**: form tambah dengan validasi lengkap (required, format email, format telepon `08xxxxxxxxxx`, umur minimal 10 tahun), kode anggota auto-generate, default status Aktif & tanggal daftar hari ini, upload foto opsional.
- **Update**: form edit ter-populate otomatis, validasi sama seperti create, cek unik email/kode (kecuali data sendiri), foto lama tetap dipakai jika tidak diganti, ada opsi hapus foto.
- **Delete**: konfirmasi sebelum hapus (JS confirm), foto ikut terhapus dari server, redirect + pesan sukses.
- **Bonus**: export ke Excel/CSV (mengikuti filter aktif), filter status & jenis kelamin, dashboard statistik (total, aktif, nonaktif, laki-laki/perempuan).

## Struktur Folder

```
perpustakaan/
├── config/
│   └── database.php        # koneksi PDO
├── includes/
│   ├── functions.php       # validasi, upload, flash message, helper
│   ├── header.php
│   └── footer.php
├── modules/
│   └── anggota/
│       ├── index.php       # list + search + filter + pagination + dashboard
│       ├── create.php      # form tambah
│       ├── edit.php        # form edit
│       ├── delete.php      # proses hapus
│       ├── export.php      # bonus: export excel/csv
│       └── uploads/        # foto anggota
├── database.sql            # schema + data contoh
└── README.md
```

## Instalasi

1. Copy folder `perpustakaan/` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Buat database dengan import `database.sql` lewat phpMyAdmin, atau via CLI:
   ```
   mysql -u root -p < database.sql
   ```
3. Sesuaikan kredensial di `config/database.php` (default: host `localhost`, user `root`, password kosong).
4. Sesuaikan `BASE_URL` di `config/database.php` kalau folder project kamu bukan bernama `perpustakaan` atau tidak di root htdocs. Contoh: kalau diakses lewat `http://localhost/perpustakaan/`, biarkan `BASE_URL` = `/perpustakaan`.
5. Pastikan folder `modules/anggota/uploads/` bisa ditulis (writable) oleh web server.
6. Buka `http://localhost/perpustakaan/modules/anggota/index.php` di browser.

## Catatan Validasi

- **Telepon**: harus diawali `08`, panjang total 10–13 digit.
- **Umur**: dihitung dari `tanggal_lahir` ke tanggal hari ini, minimal 10 tahun.
- **Foto**: format JPG/PNG/WEBP, maksimal 2MB, opsional.
- **Kode anggota & email**: harus unik di seluruh tabel (saat edit, pengecualian untuk data itu sendiri).

## Export Excel

Export menghasilkan file `.csv` (UTF-8 dengan BOM) yang otomatis terbuka dengan baik di Microsoft Excel / Google Sheets, dan mengikuti filter pencarian/status/jenis kelamin yang sedang aktif di halaman list.
