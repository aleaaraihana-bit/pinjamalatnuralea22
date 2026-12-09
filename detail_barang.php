
<?php
require_once __DIR__ . '/fungsi.php';

// =============================================
// AMBIL ID BARANG
// =============================================

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    peminjamFlash('ID barang tidak valid.', 'danger');
    header('Location: katalog_barang.php');
    exit;
}

// =============================================
// AMBIL DETAIL BARANG
// =============================================

$stmt = $conn->prepare("
    SELECT
        b.*,
        k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE b.id_barang = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$barang = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$barang) {
    peminjamFlash('Barang tidak ditemukan.', 'danger');
    header('Location: katalog_barang.php');
    exit;
}

// =============================================
// STATUS BARANG
// =============================================

$stok = (int) $barang['stok'];
$kondisi = strtolower(trim($barang['kondisi'] ?? ''));

$tersedia = $stok > 0 && $kondisi === 'baik';

if ($tersedia) {
    $statusBarang = 'Tersedia';
    $statusClass = 'db-status-available';
    $statusIcon = '✓';
} elseif ($stok <= 0) {
    $statusBarang = 'Stok Habis';
    $statusClass = 'db-status-empty';
    $statusIcon = '!';
} else {
    $statusBarang = 'Tidak Bisa Dipinjam';
    $statusClass = 'db-status-damaged';
    $statusIcon = '!';
}

// =============================================
// BARCODE
// =============================================

$nilaiBarcode = trim($barang['barcode'] ?? '');

if ($nilaiBarcode === '') {
    $nilaiBarcode = trim($barang['kode_barang'] ?? '');
}

// =============================================
// KUOTA PEMINJAMAN
// =============================================

$infoKuota = infoKuotaPeminjaman($conn, $idPeminjam);
$kuotaPenuh = $infoKuota['penuh'];

// =============================================
// HEADER
// =============================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.db-page {
    min-height: 100vh;
    padding: 28px;
    background: #f4f6fb;
    color: #172b4d;
}

.db-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 22px;
    padding: 10px 15px;
    border-radius: 10px;
    background: white;
    border: 1px solid #e5eaf2;
    color: #526078;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}

.db-back:hover {
    background: #edf2fa;
    color: #172b4d;
}

.db-heading {
    margin-bottom: 22px;
}

.db-heading h2 {
    margin: 0 0 7px;
    font-size: 25px;
    font-weight: 800;
}

.db-heading p {
    margin: 0;
    color: #8993a5;
    font-size: 14px;
}

.db-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) minmax(260px, .8fr);
    gap: 22px;
    align-items: start;
}

.db-card {
    padding: 25px;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 18px;
    box-shadow: 0 5px 20px rgba(23,43,77,.05);
}

.db-product-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 23px;
}

.db-product-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 65px;
    height: 65px;
    flex-shrink: 0;
    border-radius: 17px;
    background: #ede6fa;
    font-size: 30px;
}

.db-product-title {
    flex: 1;
    min-width: 0;
}

.db-product-title h3 {
    margin: 0 0 8px;
    font-size: 23px;
    font-weight: 800;
    color: #172b4d;
    overflow-wrap: anywhere;
}

.db-code {
    color: #8993a5;
    font-size: 12px;
}

.db-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
}

.db-status-available {
    background: #e2f7eb;
    color: #218653;
}

.db-status-empty {
    background: #ffe8e8;
    color: #c13d3d;
}

.db-status-damaged {
    background: #fff1d9;
    color: #a66b00;
}

.db-divider {
    height: 1px;
    margin: 22px 0;
    background: #edf0f5;
}

.db-section-title {
    margin-bottom: 17px;
    font-size: 15px;
    font-weight: 800;
}

.db-info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.db-info-item {
    padding: 15px;
    background: #f8f9fc;
    border: 1px solid #edf0f5;
    border-radius: 12px;
    min-width: 0;
}

.db-info-label {
    display: block;
    margin-bottom: 8px;
    color: #8993a5;
    font-size: 11px;
    font-weight: 700;
}

.db-info-value {
    display: block;
    color: #263b5c;
    font-size: 14px;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.db-barcode-box {
    padding: 18px;
    border: 1px dashed #dce2ed;
    border-radius: 13px;
    background: #fbfcff;
    text-align: center;
}

.db-barcode-box svg {
    display: block;
    width: 100%;
    max-width: 300px;
    height: 85px;
    margin: 0 auto;
}

.db-barcode-number {
    margin-top: 8px;
    color: #354a68;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 2px;
    overflow-wrap: anywhere;
}

.db-barcode-note {
    margin-top: 7px;
    color: #8993a5;
    font-size: 11px;
}

.db-description {
    padding: 15px;
    border-radius: 12px;
    background: #f8f9fc;
    color: #65738a;
    font-size: 13px;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.db-side-title {
    margin-bottom: 7px;
    font-size: 17px;
    font-weight: 800;
}

.db-side-desc {
    margin-bottom: 22px;
    color: #8993a5;
    font-size: 12px;
    line-height: 1.6;
}

.db-stock-box {
    padding: 20px;
    margin-bottom: 18px;
    border-radius: 14px;
    background: #f4f6fb;
    text-align: center;
}

.db-stock-number {
    margin: 0;
    font-size: 35px;
    font-weight: 900;
    color: #172b4d;
}

.db-stock-label {
    color: #8993a5;
    font-size: 12px;
}

.db-condition {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 0;
    border-bottom: 1px solid #edf0f5;
    font-size: 12px;
}

.db-condition:last-of-type {
    border-bottom: none;
}

.db-condition span {
    color: #8993a5;
}

.db-condition strong {
    color: #263b5c;
    text-align: right;
}

.db-quota {
    padding: 15px;
    margin-top: 18px;
    border-radius: 12px;
    background: #eef4ff;
    color: #385987;
    font-size: 12px;
    line-height: 1.7;
}

.db-quota strong {
    color: #172b4d;
}

.db-btn {
    display: block;
    width: 100%;
    margin-top: 20px;
    padding: 13px;
    border: none;
    border-radius: 11px;
    background: #172b4d;
    color: white;
    text-align: center;
    text-decoration: none;
    font-size: 13px;
    font-weight: 800;
    transition: .2s;
}

.db-btn:hover {
    background: #405b87;
    color: white;
}

.db-btn-disabled {
    background: #aab3c2;
    cursor: not-allowed;
}

.db-btn-disabled:hover {
    background: #aab3c2;
    color: white;
}

.db-warning {
    margin-top: 18px;
    padding: 13px;
    border-radius: 10px;
    background: #fff4df;
    color: #966200;
    font-size: 12px;
    line-height: 1.6;
}

.db-note {
    margin-top: 15px;
    color: #8993a5;
    font-size: 11px;
    line-height: 1.6;
}

@media(max-width: 850px) {
    .db-layout {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {
    .db-page {
        padding: 16px;
    }

    .db-card {
        padding: 18px;
    }

    .db-product-top {
        flex-wrap: wrap;
    }

    .db-product-title h3 {
        font-size: 19px;
    }

    .db-info-grid {
        grid-template-columns: 1fr;
    }

    .db-heading h2 {
        font-size: 22px;
    }
}
</style>

<div class="db-page">

    <a href="katalog_barang.php" class="db-back">
        ← Kembali ke Katalog
    </a>

    <div class="db-heading">
        <h2>Detail Barang</h2>
        <p>Lihat informasi lengkap barang sebelum mengajukan peminjaman.</p>
    </div>

    <div class="db-layout">

        <!-- INFORMASI BARANG -->
        <div class="db-card">

            <div class="db-product-top">

                <div class="db-product-icon">📦</div>

                <div class="db-product-title">
                    <h3>
                        <?= peminjamEscape($barang['nama_barang']) ?>
                    </h3>

                    <span class="db-code">
                        Kode: <?= peminjamEscape($barang['kode_barang']) ?>
                    </span>
                </div>

                <span class="db-status <?= $statusClass ?>">
                    <?= $statusIcon ?>
                    <?= peminjamEscape($statusBarang) ?>
                </span>

            </div>

            <div class="db-divider"></div>

            <h4 class="db-section-title">Informasi Barang</h4>

            <div class="db-info-grid">

                <div class="db-info-item">
                    <span class="db-info-label">Kode Barang</span>
                    <span class="db-info-value">
                        <?= peminjamEscape($barang['kode_barang']) ?>
                    </span>
                </div>

                <div class="db-info-item">
                    <span class="db-info-label">Barcode</span>
                    <span class="db-info-value">
                        <?= peminjamEscape($nilaiBarcode ?: '-') ?>
                    </span>
                </div>

                <div class="db-info-item">
                    <span class="db-info-label">Kategori</span>
                    <span class="db-info-value">
                        <?= peminjamEscape($barang['nama_kategori'] ?? '-') ?>
                    </span>
                </div>

                <div class="db-info-item">
                    <span class="db-info-label">Kondisi</span>
                    <span class="db-info-value">
                        <?= peminjamEscape(ucfirst($barang['kondisi'] ?? '-')) ?>
                    </span>
                </div>

            </div>

            <!-- BARCODE VISUAL -->
            <div class="db-divider"></div>

            <h4 class="db-section-title">Barcode Barang</h4>

            <div class="db-barcode-box">

                <?php if ($nilaiBarcode !== ''): ?>

                    <svg
                        id="barcodeDetail"
                        data-barcode="<?= peminjamEscape($nilaiBarcode) ?>"
                    ></svg>

                    <div class="db-barcode-number">
                        <?= peminjamEscape($nilaiBarcode) ?>
                    </div>

                    <div class="db-barcode-note">
                        Barcode identitas barang inventaris
                    </div>

                <?php else: ?>

                    <div class="db-barcode-note">
                        Barcode belum tersedia untuk barang ini.
                    </div>

                <?php endif; ?>

            </div>

            <div class="db-divider"></div>

            <h4 class="db-section-title">Keterangan Barang</h4>

            <div class="db-description">
                <?= nl2br(peminjamEscape(
                    $barang['keterangan'] ?: 'Tidak ada keterangan tambahan untuk barang ini.'
                )) ?>
            </div>

        </div>

        <!-- PANEL PEMINJAMAN -->
        <div class="db-card">

            <h4 class="db-side-title">Ketersediaan Barang</h4>

            <p class="db-side-desc">
                Periksa stok dan kondisi barang sebelum mengajukan peminjaman.
            </p>

            <div class="db-stock-box">
                <h3 class="db-stock-number"><?= $stok ?></h3>
                <span class="db-stock-label">Unit stok tersedia</span>
            </div>

            <div class="db-condition">
                <span>Status barang</span>
                <strong><?= peminjamEscape($statusBarang) ?></strong>
            </div>

            <div class="db-condition">
                <span>Kondisi</span>
                <strong>
                    <?= peminjamEscape(ucfirst($barang['kondisi'] ?? '-')) ?>
                </strong>
            </div>

            <div class="db-condition">
                <span>Kategori</span>
                <strong>
                    <?= peminjamEscape($barang['nama_kategori'] ?? '-') ?>
                </strong>
            </div>

            <div class="db-quota">
                <strong>Kuota Peminjaman</strong><br>
                Batas maksimal: <?= (int)$infoKuota['batas'] ?> pengajuan aktif.<br>
                Sedang digunakan: <?= (int)$infoKuota['aktif'] ?><br>
                Sisa kuota: <?= (int)$infoKuota['sisa'] ?>
            </div>

            <?php if (!$tersedia): ?>

                <div class="db-warning">
                    Barang ini belum dapat dipinjam karena stok habis atau kondisinya tidak memenuhi syarat.
                </div>

            <?php elseif ($kuotaPenuh): ?>

                <div class="db-warning">
                    Kuota peminjaman kamu sudah mencapai batas maksimal 3 pengajuan.
                    Selesaikan peminjaman yang masih aktif terlebih dahulu.
                </div>

                <a href="peminjaman_saya.php" class="db-btn">
                    Lihat Peminjaman Saya
                </a>

            <?php else: ?>

                <a
                    href="ajukan_peminjaman.php?id_barang=<?= $id ?>"
                    class="db-btn"
                >
                    Ajukan Peminjaman →
                </a>

                <p class="db-note">
                    Pengajuan akan diperiksa dan disetujui oleh petugas sebelum barang dapat dipinjam.
                </p>

            <?php endif; ?>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const barcode = document.getElementById('barcodeDetail');

    if (!barcode) return;

    const nilai = barcode.getAttribute('data-barcode');

    if (typeof JsBarcode === 'undefined') {
        barcode.outerHTML = '<p>Barcode gagal dimuat. Periksa koneksi internet.</p>';
        return;
    }

    try {
        JsBarcode(barcode, nilai, {
            format: 'CODE128',
            width: 2,
            height: 65,
            displayValue: false,
            margin: 5,
            background: '#fbfcff',
            lineColor: '#172b4d'
        });
    } catch (error) {
        barcode.outerHTML = '<p>Barcode tidak valid.</p>';
    }
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
