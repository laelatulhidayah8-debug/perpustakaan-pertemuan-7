<?php
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getConnection();
$pageTitle = 'Tambah Anggota';

$errors = [];

// Nilai default form
$form = [
    'kode_anggota'   => generateKodeAnggota($pdo),
    'nama'           => '',
    'email'          => '',
    'telepon'        => '',
    'alamat'         => '',
    'tanggal_lahir'  => '',
    'jenis_kelamin'  => '',
    'pekerjaan'      => '',
    'tanggal_daftar' => date('Y-m-d'), // default hari ini
    'status'         => 'Aktif',        // default Aktif
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil & trim input
    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? $default);
    }
    // Kalau tanggal_daftar dikosongkan user, tetap default hari ini
    if (empty($form['tanggal_daftar'])) {
        $form['tanggal_daftar'] = date('Y-m-d');
    }
    if (empty($form['status'])) {
        $form['status'] = 'Aktif';
    }

    $errors = validateAnggota($form, $pdo);

    // Upload foto (optional)
    [$uploadOk, $fotoResult] = handleUploadFoto($_FILES['foto'] ?? null);
    if (!$uploadOk) {
        $errors['foto'] = $fotoResult;
    }

    if (empty($errors)) {
        $sql = "INSERT INTO anggota
                (kode_anggota, nama, email, telepon, alamat, tanggal_lahir, jenis_kelamin, pekerjaan, tanggal_daftar, status, foto)
                VALUES
                (:kode_anggota, :nama, :email, :telepon, :alamat, :tanggal_lahir, :jenis_kelamin, :pekerjaan, :tanggal_daftar, :status, :foto)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':kode_anggota'   => $form['kode_anggota'],
            ':nama'           => $form['nama'],
            ':email'          => $form['email'],
            ':telepon'        => $form['telepon'],
            ':alamat'         => $form['alamat'],
            ':tanggal_lahir'  => $form['tanggal_lahir'],
            ':jenis_kelamin'  => $form['jenis_kelamin'],
            ':pekerjaan'      => $form['pekerjaan'] ?: null,
            ':tanggal_daftar' => $form['tanggal_daftar'],
            ':status'         => $form['status'],
            ':foto'           => $fotoResult,
        ]);

        setFlash('success', 'Anggota "' . $form['nama'] . '" berhasil ditambahkan.');
        header('Location: index.php');
        exit;
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0"><i class="bi bi-person-plus-fill"></i> Tambah Anggota Baru</h3>
    <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Periksa kembali form kamu:</strong>
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" novalidate>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode Anggota <span class="text-danger">*</span></label>
                    <input type="text" name="kode_anggota" class="form-control <?= isset($errors['kode_anggota']) ? 'is-invalid' : '' ?>"
                           value="<?= e($form['kode_anggota']) ?>" required>
                    <?php if (isset($errors['kode_anggota'])): ?><div class="invalid-feedback"><?= e($errors['kode_anggota']) ?></div><?php endif; ?>
                </div>

                <div class="col-md-8">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>"
                           value="<?= e($form['nama']) ?>" required>
                    <?php if (isset($errors['nama'])): ?><div class="invalid-feedback"><?= e($errors['nama']) ?></div><?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           value="<?= e($form['email']) ?>" required>
                    <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Telepon <span class="text-danger">*</span></label>
                    <input type="text" name="telepon" class="form-control <?= isset($errors['telepon']) ? 'is-invalid' : '' ?>"
                           placeholder="08xxxxxxxxxx" pattern="^08[0-9]{8,11}$"
                           value="<?= e($form['telepon']) ?>" required>
                    <?php if (isset($errors['telepon'])): ?><div class="invalid-feedback"><?= e($errors['telepon']) ?></div>
                    <?php else: ?><div class="form-text">Format: diawali 08, 10-13 digit angka.</div><?php endif; ?>
                </div>

                <div class="col-12">
                    <label class="form-label">Alamat <span class="text-danger">*</span></label>
                    <textarea name="alamat" rows="2" class="form-control <?= isset($errors['alamat']) ? 'is-invalid' : '' ?>" required><?= e($form['alamat']) ?></textarea>
                    <?php if (isset($errors['alamat'])): ?><div class="invalid-feedback"><?= e($errors['alamat']) ?></div><?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_lahir" class="form-control <?= isset($errors['tanggal_lahir']) ? 'is-invalid' : '' ?>"
                           value="<?= e($form['tanggal_lahir']) ?>" max="<?= date('Y-m-d') ?>" required>
                    <?php if (isset($errors['tanggal_lahir'])): ?><div class="invalid-feedback"><?= e($errors['tanggal_lahir']) ?></div>
                    <?php else: ?><div class="form-text">Minimal umur 10 tahun.</div><?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                    <select name="jenis_kelamin" class="form-select <?= isset($errors['jenis_kelamin']) ? 'is-invalid' : '' ?>" required>
                        <option value="">-- Pilih --</option>
                        <option value="Laki-laki" <?= $form['jenis_kelamin'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="Perempuan" <?= $form['jenis_kelamin'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                    <?php if (isset($errors['jenis_kelamin'])): ?><div class="invalid-feedback"><?= e($errors['jenis_kelamin']) ?></div><?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Pekerjaan</label>
                    <input type="text" name="pekerjaan" class="form-control" value="<?= e($form['pekerjaan']) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tanggal Daftar <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_daftar" class="form-control <?= isset($errors['tanggal_daftar']) ? 'is-invalid' : '' ?>"
                           value="<?= e($form['tanggal_daftar']) ?>" required>
                    <?php if (isset($errors['tanggal_daftar'])): ?><div class="invalid-feedback"><?= e($errors['tanggal_daftar']) ?></div><?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="Aktif" <?= $form['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Nonaktif" <?= $form['status'] === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Foto (opsional)</label>
                    <input type="file" name="foto" class="form-control <?= isset($errors['foto']) ? 'is-invalid' : '' ?>" accept="image/jpeg,image/png,image/webp">
                    <?php if (isset($errors['foto'])): ?><div class="invalid-feedback"><?= e($errors['foto']) ?></div>
                    <?php else: ?><div class="form-text">JPG/PNG/WEBP, maksimal 2MB.</div><?php endif; ?>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Anggota</button>
                <a href="index.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
