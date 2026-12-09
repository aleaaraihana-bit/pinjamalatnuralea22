<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Edit Barang';
$activeMenu = 'data_barang';

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = petugasQuery(
    $conn,
    "SELECT * FROM barang WHERE id_barang=?",
    [$id],
    'i'
);

$barang = $stmt ? $stmt->get_result()->fetch_assoc() : null;
if ($stmt) $stmt->close();

if (!$barang) {
    petugasFlash('Barang tidak ditemukan.', 'error');
    header('Location: data_barang.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idKategori = (int)($_POST['id_kategori'] ?? 0);
    $kode = trim($_POST['kode_barang'] ?? '');
    $nama = trim($_POST['nama_barang'] ?? '');
    $stok = (int)($_POST['stok'] ?? 0);
    $kondisi = $_POST['kondisi'] ?? '';
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($idKategori <= 0 || $kode === '' || $nama === '' || $stok < 0 ||
        !in_array($kondisi, ['baik','rusak ringan','rusak berat'], true)) {
        $error = 'Periksa kembali data barang.';
    } else {
        $update = petugasQuery(
            $conn,
            "UPDATE barang
             SET id_kategori=?, kode_barang=?, nama_barang=?,
                 stok=?, kondisi=?, keterangan=?
             WHERE id_barang=?",
            [$idKategori, $kode, $nama, $stok, $kondisi, $keterangan, $id],
            'ississi'
        );

        if ($update) {
            $update->close();
            petugasFlash('Data barang berhasil diperbarui.');
            header('Location: data_barang.php');
            exit;
        }

        $error = 'Gagal memperbarui barang. Periksa kode barang dan stok.';
    }
}

$kategori = $conn->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.eb-wrap{padding:24px}
.eb-card{max-width:750px;background:#fff;border:1px solid #e8eaf0;border-radius:16px;padding:24px}
.eb-title{font-size:25px;font-weight:800;color:#172B4D;margin-bottom:20px}
.eb-form{display:grid;grid-template-columns:1fr 1fr;gap:15px}
.eb-form label{display:block;font-weight:700;font-size:13px;margin-bottom:7px}
.eb-form input,.eb-form select,.eb-form textarea{width:100%;padding:11px;border:1px solid #dce1ea;border-radius:9px}
.eb-form textarea{min-height:70px}
.eb-btn{display:inline-block;background:#172B4D;color:white;padding:11px 15px;border:0;border-radius:9px;text-decoration:none;cursor:pointer}
.eb-error{background:#fee2e2;color:#991b1b;padding:12px;border-radius:9px;margin-bottom:15px}
@media(max-width:600px){.eb-wrap{padding:14px}.eb-form{grid-template-columns:1fr}}
</style>

<div class="eb-wrap">
    <div class="eb-title">Edit Barang</div>

    <div class="eb-card">
        <?php if ($error): ?>
            <div class="eb-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="eb-form">
            <div>
                <label>Kategori</label>
                <select name="id_kategori" required>
                    <?php if ($kategori): while ($k=$kategori->fetch_assoc()): ?>
                        <option value="<?= (int)$k['id_kategori'] ?>"
                            <?= (int)$barang['id_kategori'] === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                            <?= e($k['nama_kategori']) ?>
                        </option>
                    <?php endwhile; endif; ?>
                </select>
            </div>

            <div>
                <label>Kode Barang</label>
                <input type="text" name="kode_barang"
                       value="<?= e($barang['kode_barang']) ?>" required>
            </div>

            <div>
                <label>Nama Barang</label>
                <input type="text" name="nama_barang"
                       value="<?= e($barang['nama_barang']) ?>" required>
            </div>

            <div>
                <label>Stok</label>
                <input type="number" name="stok" min="0"
                       value="<?= (int)$barang['stok'] ?>" required>
            </div>

            <div>
                <label>Kondisi</label>
                <select name="kondisi">
                    <?php foreach (['baik'=>'Baik','rusak ringan'=>'Rusak Ringan','rusak berat'=>'Rusak Berat'] as $value=>$label): ?>
                        <option value="<?= e($value) ?>"
                            <?= $barang['kondisi'] === $value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Keterangan</label>
                <input type="text" name="keterangan"
                       value="<?= e($barang['keterangan'] ?? '') ?>">
            </div>

            <div style="grid-column:1/-1">
                <button type="submit" class="eb-btn">Simpan Perubahan</button>
                <a href="data_barang.php" class="eb-btn">Kembali</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>