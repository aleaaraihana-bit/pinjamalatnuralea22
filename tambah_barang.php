
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();
require_once __DIR__ . '/../config/koneksi.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = 'Permintaan tidak valid. Muat ulang halaman.';
    } else {
        $idKategori = (int)($_POST['id_kategori'] ?? 0);
        $kode = strtoupper(trim($_POST['kode_barang'] ?? ''));
        $nama = trim($_POST['nama_barang'] ?? '');
        $barcode = trim($_POST['barcode'] ?? '');
        $stok = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);
        $kondisi = trim($_POST['kondisi'] ?? 'baik');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($idKategori <= 0) $errors[] = 'Pilih kategori barang.';
        if ($kode === '' || strlen($kode) > 30) $errors[] = 'Kode barang wajib diisi maksimal 30 karakter.';
        if ($nama === '' || strlen($nama) > 100) $errors[] = 'Nama barang wajib diisi maksimal 100 karakter.';
        if ($stok === false || $stok < 0) $errors[] = 'Stok harus berupa angka nol atau lebih.';
        if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) $errors[] = 'Kondisi barang tidak valid.';
        if (strlen($barcode) > 100) $errors[] = 'Barcode maksimal 100 karakter.';
        if (strlen($keterangan) > 255) $errors[] = 'Keterangan maksimal 255 karakter.';

        if ($barcode === '') $barcode = $kode;

        if (!$errors) {
            $cekKategori = mysqli_prepare($conn, "SELECT id_kategori FROM kategori WHERE id_kategori=?");
            mysqli_stmt_bind_param($cekKategori, "i", $idKategori);
            mysqli_stmt_execute($cekKategori);
            $kategoriAda = mysqli_stmt_get_result($cekKategori)->num_rows > 0;
            mysqli_stmt_close($cekKategori);

            if (!$kategoriAda) {
                $errors[] = 'Kategori yang dipilih tidak ditemukan.';
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO barang
                    (id_kategori, kode_barang, barcode, nama_barang, stok, kondisi, keterangan)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "isssiss",
                    $idKategori,
                    $kode,
                    $barcode,
                    $nama,
                    $stok,
                    $kondisi,
                    $keterangan
                );

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    setFlash('success', 'Barang berhasil ditambahkan.');
                    header('Location: barang.php');
                    exit;
                }

                $errors[] = mysqli_stmt_errno($stmt) === 1062
                    ? 'Kode barang atau barcode sudah digunakan.'
                    : 'Gagal menyimpan barang: ' . mysqli_stmt_error($stmt);

                mysqli_stmt_close($stmt);
            }
        }
    }
}

$kategori = mysqli_query($conn, "SELECT id_kategori,nama_kategori FROM kategori ORDER BY nama_kategori");

$judulHalaman = 'Tambah Barang';
$deskripsiHalaman = 'Tambahkan inventaris alat baru ke dalam sistem.';
$activeMenu = 'barang';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.form-card{max-width:850px;background:#fff;border:1px solid #e9edf3;border-radius:17px;padding:25px}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.form-group label{display:block;font-size:12px;font-weight:700;color:#34435a;margin-bottom:8px}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:12px;border:1px solid #e3e8f0;border-radius:10px;font:13px inherit;font-family:inherit;outline:none;background:#fff}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:#8971c5}
.form-group.full{grid-column:1/-1}
.form-hint{font-size:10px;color:#8792a5;margin-top:6px}
.form-actions{display:flex;gap:10px;justify-content:flex-end;margin-top:23px}
.form-btn{display:inline-flex;align-items:center;gap:8px;padding:11px 16px;border:0;border-radius:9px;background:#172b4d;color:white;text-decoration:none;font:700 12px inherit;font-family:inherit;cursor:pointer}
.form-btn.cancel{background:#edf0f5;color:#64748b}
.form-error{padding:12px 15px;background:#fdebec;color:#c34e5a;border-radius:10px;margin-bottom:17px;font-size:12px}
@media(max-width:650px){.form-grid{grid-template-columns:1fr}.form-group.full{grid-column:auto}}
</style>

<?php if ($errors): ?>
<div class="form-error">
    <strong><i class="fa-solid fa-circle-exclamation"></i> Periksa kembali:</strong>
    <ul style="margin:8px 0 0 18px">
        <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<section class="form-card">
    <h3 style="color:#172b4d;font-size:16px;margin-bottom:22px">
        <i class="fa-solid fa-box-open"></i> Form Tambah Barang
    </h3>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="form-grid">
            <div class="form-group">
                <label>Kategori Barang *</label>
                <select name="id_kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($kat=mysqli_fetch_assoc($kategori)): ?>
                        <option value="<?= (int)$kat['id_kategori'] ?>" <?= (($_POST['id_kategori'] ?? '')==$kat['id_kategori'])?'selected':'' ?>>
                            <?= e($kat['nama_kategori']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Kode Barang *</label>
                <input type="text" name="kode_barang" maxlength="30" placeholder="Contoh: BRG-009" value="<?= e($_POST['kode_barang'] ?? '') ?>" required>
                <div class="form-hint">Gunakan kode unik untuk setiap barang.</div>
            </div>

            <div class="form-group full">
                <label>Nama Barang *</label>
                <input type="text" name="nama_barang" maxlength="100" placeholder="Masukkan nama barang" value="<?= e($_POST['nama_barang'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Barcode</label>
                <input type="text" name="barcode" maxlength="100" placeholder="Kosongkan untuk memakai kode barang" value="<?= e($_POST['barcode'] ?? '') ?>">
                <div class="form-hint">Jika kosong, barcode akan menggunakan kode barang.</div>
            </div>

            <div class="form-group">
                <label>Jumlah Stok *</label>
                <input type="number" name="stok" min="0" value="<?= e($_POST['stok'] ?? '1') ?>" required>
            </div>

            <div class="form-group">
                <label>Kondisi Barang *</label>
                <select name="kondisi" required>
                    <?php foreach (['baik'=>'Baik','rusak ringan'=>'Rusak Ringan','rusak berat'=>'Rusak Berat'] as $value=>$label): ?>
                        <option value="<?= e($value) ?>" <?= ($_POST['kondisi'] ?? 'baik')===$value?'selected':'' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group full">
                <label>Keterangan</label>
                <textarea name="keterangan" rows="4" maxlength="255" placeholder="Catatan tambahan tentang barang..."><?= e($_POST['keterangan'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <a href="barang.php" class="form-btn cancel"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
            <button type="submit" class="form-btn"><i class="fa-solid fa-floppy-disk"></i> Simpan Barang</button>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
