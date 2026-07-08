<?php
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getConnection();
$pageTitle = 'Edit Anggota';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'ID anggota tidak valid.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM anggota WHERE id_anggota = :id");
$stmt->execute([':id' => $id]);
$existing = $stmt->fetch();

if (!$existing) {
    setFlash('error', 'Data anggota tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors = [];
$form = [
    'kode_anggota'   => $existing['kode_anggota'],
    'nama'           => $existing['nama'],
    'email'          => $existing['email'],
    'telepon'        => $existing['telepon'],
    'alamat'         => $existing['alamat'],
    'tanggal_lahir'  => $existing['tanggal_lahir'],
    'jenis_kelamin'  => $existing['jenis_kelamin'],
    'pekerjaan'      => $existing['pekerjaan'],
    'tanggal_daftar' => $existing['tanggal_daftar'],
    'status'         => $existing['status'],
];
$currentFoto = $existing['foto'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? $default);
    }
    if (empty($form['tanggal_daftar'])) {
        $form['tanggal_daftar'] = $existing['tanggal_daftar'];
    }
    if (empty($form['status'])) {
        $form['status'] = 'Aktif';
    }

    // Validasi sama seperti create, tapi kecualikan id sendiri untuk cek unik
    $errors = validateAnggota($form, $pdo, $id);

    // Foto baru (optional) - kalau tidak diupload, pakai foto lama
    $newFoto = $currentFoto;
    $removeOldFoto = false;
    [$uploadOk, $fotoResult] = handleUploadFoto($_FILES['foto'] ?? null);
    if (!$uploadOk) {
        $errors['foto'] = $fotoResult;
    } elseif ($fotoResult !== null) {
        $newFoto = $fotoResult;
        $removeOldFoto = true; // foto lama akan dihapus setelah update sukses
    }

    // Checkbox "hapus foto" tanpa upload baru
    $hapusFotoManual = isset($_POST['hapus_foto']) && $fotoResult === null;
    if ($hapusFotoManual) {
        $newFoto = null;
        $removeOldFoto = true;
    }

    if (empty($errors)) {
        $sql = "UPDATE anggota SET
                    kode_anggota = :kode_anggota,
                    nama = :nama,
                    email = :email,
                    telepon = :telepon,
                    alamat = :alamat,
                    tanggal_lahir = :tanggal_lahir,
                    jenis_kelamin = :jenis_kelamin,
                    pekerjaan = :pekerjaan,
                    tanggal_daftar = :tanggal_daftar,
                    status = :status,
                    foto = :foto
                WHERE id_anggota = :id";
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
            ':foto'           => $newFoto,
            ':id'             => $id,
        ]);

        // Hapus foto lama dari disk jika diganti/dihapus
        if ($removeOldFoto && !empty($currentFoto)) {
            deleteFoto($currentFoto);
        }

        setFlash('success', 'Data anggota "' . $form['nama'] . '" berhasil diperbarui.');
        header('Location: index.php');
        exit;
    } else {
        // Kalau ada error tapi sudah terlanjur upload foto baru, bersihkan file yg baru diupload
        if (!empty($fotoResult)) {
            deleteFoto($fotoResult);
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Anggota</h3>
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

                <div class="col-md-8">
                    <label class="form-label">Foto</label>
                    <?php if (!empty($currentFoto) && file_exists(UPLOAD_DIR . $currentFoto)): ?>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <img src="<?= e(UPLOAD_URL . $currentFoto) ?>" class="foto-thumb" style="width:60px;height:60px;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="hapus_foto" id="hapus_foto" value="1">
                                <label class="form-check-label small text-danger" for="hapus_foto">Hapus foto saat ini</label>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-muted small mb-2">Belum ada foto.</div>
                    <?php endif; ?>
                    <input type="file" name="foto" class="form-control <?= isset($errors['foto']) ? 'is-invalid' : '' ?>" accept="image/jpeg,image/png,image/webp">
                    <?php if (isset($errors['foto'])): ?><div class="invalid-feedback"><?= e($errors['foto']) ?></div>
                    <?php else: ?><div class="form-text">Kosongkan jika tidak ingin mengganti foto. JPG/PNG/WEBP, maksimal 2MB.</div><?php endif; ?>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
                <a href="index.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
