<?php
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getConnection();
$pageTitle = 'Daftar Anggota';

/* ==========================================================
   AMBIL PARAMETER: search, filter, pagination
========================================================== */
$search        = trim($_GET['search'] ?? '');
$filterStatus  = $_GET['status'] ?? '';
$filterJk      = $_GET['jenis_kelamin'] ?? '';
$page          = max(1, (int) ($_GET['page'] ?? 1));
$perPage       = 10;
$offset        = ($page - 1) * $perPage;

/* ==========================================================
   BANGUN QUERY DINAMIS (WHERE)
========================================================== */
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

/* ==========================================================
   HITUNG TOTAL DATA (untuk pagination)
========================================================== */
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM anggota $whereSql");
$countStmt->execute($params);
$totalData = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalData / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

/* ==========================================================
   AMBIL DATA ANGGOTA (halaman aktif)
========================================================== */
$sql = "SELECT * FROM anggota $whereSql ORDER BY id_anggota DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$anggotaList = $stmt->fetchAll();

/* ==========================================================
   STATISTIK DASHBOARD (bonus)
========================================================== */
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'Aktif') AS aktif,
        SUM(status = 'Nonaktif') AS nonaktif,
        SUM(jenis_kelamin = 'Laki-laki') AS laki,
        SUM(jenis_kelamin = 'Perempuan') AS perempuan
    FROM anggota
")->fetch();

/* Helper untuk membangun query string saat ganti halaman/filter, tanpa menghapus filter lain */
function buildQuery($overrides = [])
{
    $current = [
        'search'        => $_GET['search'] ?? '',
        'status'        => $_GET['status'] ?? '',
        'jenis_kelamin' => $_GET['jenis_kelamin'] ?? '',
        'page'          => $_GET['page'] ?? 1,
    ];
    $merged = array_merge($current, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return http_build_query($merged);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h3 class="mb-0"><i class="bi bi-people-fill"></i> Data Anggota Perpustakaan</h3>
    <div class="d-flex gap-2">
        <a href="export.php?<?= e(buildQuery()) ?>" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </a>
        <a href="create.php" class="btn btn-primary">
            <i class="bi bi-person-plus-fill"></i> Tambah Anggota
        </a>
    </div>
</div>

<!-- STATISTIK DASHBOARD -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card card-stat p-3" style="background:linear-gradient(135deg,#4e73df,#3958c9);">
            <div class="small">Total Anggota</div>
            <div class="stat-number"><?= (int) $stats['total'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-stat p-3" style="background:linear-gradient(135deg,#1cc88a,#17a673);">
            <div class="small">Aktif</div>
            <div class="stat-number"><?= (int) $stats['aktif'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-stat p-3" style="background:linear-gradient(135deg,#858796,#6c6e7e);">
            <div class="small">Nonaktif</div>
            <div class="stat-number"><?= (int) $stats['nonaktif'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-stat p-3" style="background:linear-gradient(135deg,#e83e8c,#c22b70);">
            <div class="small">Laki-laki / Perempuan</div>
            <div class="stat-number" style="font-size:1.3rem;"><?= (int) $stats['laki'] ?> / <?= (int) $stats['perempuan'] ?></div>
        </div>
    </div>
</div>

<!-- FILTER & SEARCH -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-muted">Cari (nama / email / telepon)</label>
                <input type="text" name="search" class="form-control" placeholder="Ketik untuk mencari..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Filter Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="Aktif" <?= $filterStatus === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="Nonaktif" <?= $filterStatus === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Filter Jenis Kelamin</label>
                <select name="jenis_kelamin" class="form-select">
                    <option value="">Semua</option>
                    <option value="Laki-laki" <?= $filterJk === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="Perempuan" <?= $filterJk === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            </div>
        </form>
        <?php if ($search !== '' || $filterStatus !== '' || $filterJk !== ''): ?>
            <a href="index.php" class="btn btn-sm btn-link ps-0 mt-2"><i class="bi bi-x-circle"></i> Reset filter</a>
        <?php endif; ?>
    </div>
</div>

<!-- TABEL DATA -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Foto</th>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Jenis Kelamin</th>
                    <th>Status</th>
                    <th>Tgl Daftar</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($anggotaList)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            Tidak ada data anggota ditemukan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($anggotaList as $a): ?>
                        <tr>
                            <td>
                                <?php if (!empty($a['foto']) && file_exists(UPLOAD_DIR . $a['foto'])): ?>
                                    <img src="<?= e(UPLOAD_URL . $a['foto']) ?>" class="foto-thumb" alt="Foto <?= e($a['nama']) ?>">
                                <?php else: ?>
                                    <div class="foto-placeholder"><i class="bi bi-person-fill"></i></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="fw-semibold"><?= e($a['kode_anggota']) ?></span></td>
                            <td><?= e($a['nama']) ?></td>
                            <td><?= e($a['email']) ?></td>
                            <td><?= e($a['telepon']) ?></td>
                            <td>
                                <?php if ($a['jenis_kelamin'] === 'Laki-laki'): ?>
                                    <span class="badge badge-jk-laki">Laki-laki</span>
                                <?php else: ?>
                                    <span class="badge badge-jk-perempuan">Perempuan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($a['status'] === 'Aktif'): ?>
                                    <span class="badge badge-status-aktif">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-status-nonaktif">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(formatTanggalIndo($a['tanggal_daftar'])) ?></td>
                            <td class="text-center text-nowrap">
                                <a href="edit.php?id=<?= (int) $a['id_anggota'] ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <a href="delete.php?id=<?= (int) $a['id_anggota'] ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   title="Hapus"
                                   onclick="return confirm('Yakin ingin menghapus anggota &quot;<?= e(addslashes($a['nama'])) ?>&quot;? Data yang dihapus tidak dapat dikembalikan.');">
                                    <i class="bi bi-trash3"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- INFO + PAGINATION -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
    <div class="text-muted small">
        Menampilkan <?= count($anggotaList) ?> dari <?= $totalData ?> data
        (Halaman <?= $page ?> dari <?= $totalPages ?>)
    </div>

    <?php if ($totalPages > 1): ?>
    <nav>
        <ul class="pagination mb-0">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= e(buildQuery(['page' => $page - 1])) ?>">&laquo;</a>
            </li>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= e(buildQuery(['page' => $i])) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= e(buildQuery(['page' => $page + 1])) ?>">&raquo;</a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
