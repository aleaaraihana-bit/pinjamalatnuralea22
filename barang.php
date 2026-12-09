
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();
require_once __DIR__ . '/../config/koneksi.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// HAPUS BARANG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        setFlash('danger', 'Permintaan tidak valid.');
        header('Location: barang.php');
        exit;
    }

    $id = (int)($_POST['id_barang'] ?? 0);

    $stmt = mysqli_prepare($conn, "DELETE FROM barang WHERE id_barang = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        setFlash(
            mysqli_stmt_affected_rows($stmt) > 0 ? 'success' : 'warning',
            mysqli_stmt_affected_rows($stmt) > 0
                ? 'Barang berhasil dihapus.'
                : 'Barang tidak ditemukan.'
        );
    } else {
        setFlash(
            'danger',
            mysqli_stmt_errno($stmt) === 1451
                ? 'Barang tidak dapat dihapus karena sudah memiliki riwayat peminjaman.'
                : 'Gagal menghapus barang.'
        );
    }

    mysqli_stmt_close($stmt);
    header('Location: barang.php');
    exit;
}

$flash = getFlash();
$cari = trim($_GET['cari'] ?? '');
$filterKategori = (int)($_GET['kategori'] ?? 0);
$filterKondisi = trim($_GET['kondisi'] ?? '');

$where = [];
$params = [];
$types = '';

if ($cari !== '') {
    $where[] = "(b.kode_barang LIKE ? OR b.nama_barang LIKE ? OR b.barcode LIKE ?)";
    $keyword = "%{$cari}%";
    array_push($params, $keyword, $keyword, $keyword);
    $types .= 'sss';
}

if ($filterKategori > 0) {
    $where[] = "b.id_kategori = ?";
    $params[] = $filterKategori;
    $types .= 'i';
}

if ($filterKondisi !== '') {
    $where[] = "b.kondisi = ?";
    $params[] = $filterKondisi;
    $types .= 's';
}

$sql = "SELECT b.*, k.nama_kategori
        FROM barang b
        LEFT JOIN kategori k ON b.id_kategori = k.id_kategori";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY b.id_barang DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($params) {
    $bind = [$types];
    foreach ($params as $key => $value) {
        $bind[] = &$params[$key];
    }
    call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt], $bind));
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$kategoriResult = mysqli_query($conn, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori");

$stat = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(stok), 0) AS stok,
        SUM(kondisi = 'baik') AS baik,
        SUM(kondisi <> 'baik') AS perlu_perhatian
    FROM barang
");
$statistik = mysqli_fetch_assoc($stat);

$judulHalaman = 'Data Barang';
$deskripsiHalaman = 'Kelola seluruh inventaris alat dan barang.';
$activeMenu = 'barang';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.inventory-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;margin-bottom:22px}
.inventory-stat{background:#fff;border:1px solid #e9edf3;border-radius:16px;padding:18px}
.inventory-stat .ico{width:39px;height:39px;border-radius:12px;display:grid;place-items:center;margin-bottom:12px}
.inventory-stat span{display:block;color:#8792a5;font-size:11px;margin-bottom:6px}
.inventory-stat h3{font-size:24px;color:#172b4d}
.inventory-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.inventory-filter{display:flex;gap:8px;flex-wrap:wrap}
.inventory-filter input,.inventory-filter select{padding:11px 12px;border:1px solid #e3e8f0;border-radius:9px;font:12px inherit;font-family:inherit;outline:none;background:#fff}
.inventory-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 14px;border:0;border-radius:9px;background:#172b4d;color:#fff;font:700 12px inherit;font-family:inherit;text-decoration:none;cursor:pointer}
.inventory-btn.secondary{background:#edf0f5;color:#64748b}
.inventory-table-wrap{background:#fff;border:1px solid #e9edf3;border-radius:16px;padding:20px;overflow-x:auto}
.inventory-table{width:100%;min-width:900px;border-collapse:collapse}
.inventory-table th{background:#f8f9fc;color:#8792a5;text-align:left;font-size:10px;padding:13px}
.inventory-table td{padding:13px;border-bottom:1px solid #edf0f5;font-size:12px;color:#34435a}
.inventory-table tr:hover{background:#fafbfe}
.inventory-code{font-weight:800;color:#172b4d}
.inventory-sub{font-size:10px;color:#8792a5;margin-top:4px}
.inventory-pill{display:inline-block;padding:6px 9px;border-radius:8px;font-size:10px;font-weight:800;background:#e5effd;color:#4d79b9}
.condition-good{background:#e4f5ec;color:#278a68}
.condition-warning{background:#fff5d9;color:#94702b}
.condition-bad{background:#fdebec;color:#c34e5a}
.inventory-actions{display:flex;gap:6px;align-items:center}
.inventory-actions a,.inventory-actions button{border:0;border-radius:7px;padding:7px 9px;font:700 10px inherit;font-family:inherit;text-decoration:none;cursor:pointer;background:#e5effd;color:#4d79b9}
.inventory-actions .delete{background:#fdebec;color:#c34e5a}
.inventory-alert{padding:12px 15px;border-radius:10px;margin-bottom:17px;font-size:12px}
.inventory-empty{text-align:center;padding:35px!important;color:#8792a5!important}
@media(max-width:950px){.inventory-stats{grid-template-columns:repeat(2,1fr)}}
@media(max-width:550px){.inventory-stats{grid-template-columns:1fr 1fr}.inventory-filter{width:100%}.inventory-filter input{width:100%}}
</style>

<?php if ($flash): ?>
<div class="inventory-alert" style="background:<?= $flash['jenis']==='success'?'#e4f5ec':($flash['jenis']==='warning'?'#fff5d9':'#fdebec') ?>;color:<?= $flash['jenis']==='success'?'#278a68':($flash['jenis']==='warning'?'#94702b':'#c34e5a') ?>">
    <?= e($flash['pesan']) ?>
</div>
<?php endif; ?>

<section class="inventory-stats">
    <div class="inventory-stat">
        <div class="ico" style="background:#ede6fa;color:#8971c5"><i class="fa-solid fa-boxes-stacked"></i></div>
        <span>Total Jenis Barang</span>
        <h3><?= number_format((int)$statistik['total']) ?></h3>
    </div>
    <div class="inventory-stat">
        <div class="ico" style="background:#e5effd;color:#4d79b9"><i class="fa-solid fa-cubes"></i></div>
        <span>Total Stok Barang</span>
        <h3><?= number_format((int)$statistik['stok']) ?></h3>
    </div>
    <div class="inventory-stat">
        <div class="ico" style="background:#e4f5ec;color:#278a68"><i class="fa-solid fa-circle-check"></i></div>
        <span>Kondisi Baik</span>
        <h3><?= number_format((int)$statistik['baik']) ?></h3>
    </div>
    <div class="inventory-stat">
        <div class="ico" style="background:#fff5d9;color:#b28a36"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <span>Perlu Perhatian</span>
        <h3><?= number_format((int)$statistik['perlu_perhatian']) ?></h3>
    </div>
</section>

<div class="inventory-toolbar">
    <form method="GET" class="inventory-filter">
        <input type="text" name="cari" placeholder="Cari kode, nama, barcode..." value="<?= e($cari) ?>">

        <select name="kategori">
            <option value="0">Semua Kategori</option>
            <?php while ($kat = mysqli_fetch_assoc($kategoriResult)): ?>
                <option value="<?= (int)$kat['id_kategori'] ?>" <?= $filterKategori===(int)$kat['id_kategori']?'selected':'' ?>>
                    <?= e($kat['nama_kategori']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="kondisi">
            <option value="">Semua Kondisi</option>
            <option value="baik" <?= $filterKondisi==='baik'?'selected':'' ?>>Baik</option>
            <option value="rusak ringan" <?= $filterKondisi==='rusak ringan'?'selected':'' ?>>Rusak Ringan</option>
            <option value="rusak berat" <?= $filterKondisi==='rusak berat'?'selected':'' ?>>Rusak Berat</option>
        </select>

        <button class="inventory-btn" type="submit"><i class="fa-solid fa-search"></i> Cari</button>
        <a class="inventory-btn secondary" href="barang.php"><i class="fa-solid fa-rotate-left"></i> Reset</a>
    </form>

    <a href="tambah_barang.php" class="inventory-btn"><i class="fa-solid fa-plus"></i> Tambah Barang</a>
</div>

<section class="inventory-table-wrap">
    <h3 style="font-size:15px;color:#172b4d;margin-bottom:17px">Daftar Inventaris Barang</h3>

    <table class="inventory-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Kode / Barcode</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Kondisi</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (mysqli_num_rows($result)>0): ?>
            <?php $no=1; while ($barang=mysqli_fetch_assoc($result)): ?>
                <?php
                    $kondisi = strtolower($barang['kondisi']);
                    $classKondisi = $kondisi==='baik'?'condition-good':($kondisi==='rusak ringan'?'condition-warning':'condition-bad');
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <div class="inventory-code"><?= e($barang['kode_barang']) ?></div>
                        <div class="inventory-sub"><?= e($barang['barcode'] ?: '-') ?></div>
                    </td>
                    <td><strong><?= e($barang['nama_barang']) ?></strong></td>
                    <td><?= e($barang['nama_kategori'] ?? 'Tanpa kategori') ?></td>
                    <td><span class="inventory-pill <?= $classKondisi ?>"><?= e(ucfirst($barang['kondisi'])) ?></span></td>
                    <td><strong><?= number_format((int)$barang['stok']) ?></strong></td>
                    <td>
                        <div class="inventory-actions">
                            <a href="edit_barang.php?id=<?= (int)$barang['id_barang'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                            <a href="barcode.php?id=<?= (int)$barang['id_barang'] ?>"><i class="fa-solid fa-barcode"></i> Barcode</a>
                            <form method="POST" onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="id_barang" value="<?= (int)$barang['id_barang'] ?>">
                                <button class="delete" type="submit" name="hapus"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="7" class="inventory-empty"><i class="fa-solid fa-box-open"></i><br>Belum ada barang ditemukan.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</section>

<?php
mysqli_stmt_close($stmt);
require_once __DIR__ . '/../includes/footer.php';
?>
