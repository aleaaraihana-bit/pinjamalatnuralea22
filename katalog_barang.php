
<?php
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/../includes/barcode_helper.php';

// =============================================
// FILTER PENCARIAN
// =============================================

$cari = trim($_GET['cari'] ?? '');
$kategori = (int) ($_GET['kategori'] ?? 0);

// =============================================
// QUERY BARANG
// =============================================

$sql = "
    SELECT b.*, k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE b.stok > 0
";

$params = [];
$types = '';

if ($cari !== '') {
    $sql .= "
        AND (
            b.nama_barang LIKE ?
            OR b.kode_barang LIKE ?
            OR b.barcode LIKE ?
        )
    ";

    $keyword = '%' . $cari . '%';
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= 'sss';
}

if ($kategori > 0) {
    $sql .= " AND b.id_kategori = ?";
    $params[] = $kategori;
    $types .= 'i';
}

$sql .= " ORDER BY b.nama_barang ASC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die('Gagal menyiapkan pencarian barang.');
}

if (!empty($params)) {
    $bindParams = [$types];

    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }

    call_user_func_array([$stmt, 'bind_param'], $bindParams);
}

$stmt->execute();
$barang = $stmt->get_result();

// =============================================
// DATA KATEGORI
// =============================================

$kategoriData = $conn->query("
    SELECT *
    FROM kategori
    ORDER BY nama_kategori ASC
");

// =============================================
// STATISTIK KATALOG
// =============================================

$totalBarang = 0;
$totalStok = 0;
$totalKategori = 0;

$resultStatistik = $conn->query("
    SELECT
        COUNT(*) AS total_barang,
        COALESCE(SUM(stok), 0) AS total_stok,
        COUNT(DISTINCT id_kategori) AS total_kategori
    FROM barang
    WHERE stok > 0
");

if ($resultStatistik) {
    $stat = $resultStatistik->fetch_assoc();

    $totalBarang = (int) $stat['total_barang'];
    $totalStok = (int) $stat['total_stok'];
    $totalKategori = (int) $stat['total_kategori'];
}

// =============================================
// HEADER
// =============================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.kat-page {
    min-height: 100vh;
    padding: 28px;
    background: #f4f6fb;
    color: #172b4d;
}

.kat-heading {
    margin-bottom: 24px;
}

.kat-heading h2 {
    margin: 0 0 7px;
    font-size: 25px;
    font-weight: 800;
}

.kat-heading p {
    margin: 0;
    color: #8993a5;
    font-size: 14px;
}

.kat-summary {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 23px;
}

.kat-stat {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 19px;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(23,43,77,.04);
}

.kat-stat-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    border-radius: 13px;
    background: #ede6fa;
    font-size: 23px;
}

.kat-stat:nth-child(2) .kat-stat-icon {
    background: #e3f1ff;
}

.kat-stat:nth-child(3) .kat-stat-icon {
    background: #e2f7eb;
}

.kat-stat-label {
    color: #8993a5;
    font-size: 11px;
    font-weight: 700;
}

.kat-stat-value {
    margin-top: 5px;
    color: #172b4d;
    font-size: 21px;
    font-weight: 900;
}

.kat-filter {
    padding: 21px;
    margin-bottom: 24px;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 16px;
    box-shadow: 0 5px 20px rgba(23,43,77,.04);
}

.kat-filter-title {
    margin-bottom: 15px;
    font-size: 15px;
    font-weight: 800;
}

.kat-input,
.kat-select {
    width: 100%;
    min-height: 44px;
    padding: 10px 13px;
    border: 1px solid #e2e7f0;
    border-radius: 10px;
    background: #fff;
    color: #263b5c;
    font-size: 13px;
    outline: none;
}

.kat-input:focus,
.kat-select:focus {
    border-color: #748bb4;
    box-shadow: 0 0 0 3px rgba(116,139,180,.12);
}

.kat-search-btn {
    width: 100%;
    min-height: 44px;
    border: none;
    border-radius: 10px;
    background: #172b4d;
    color: white;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
}

.kat-search-btn:hover {
    background: #405b87;
}

.kat-reset {
    display: inline-block;
    margin-top: 12px;
    color: #71809a;
    font-size: 12px;
    text-decoration: none;
}

.kat-reset:hover {
    color: #172b4d;
}

.kat-result-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 17px;
}

.kat-result-heading h4 {
    margin: 0;
    font-size: 17px;
    font-weight: 800;
}

.kat-result-count {
    color: #8993a5;
    font-size: 12px;
}

.kat-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.kat-card {
    display: flex;
    flex-direction: column;
    min-width: 0;
    overflow: hidden;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 17px;
    box-shadow: 0 5px 20px rgba(23,43,77,.04);
    transition: .2s ease;
}

.kat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(23,43,77,.09);
}

.kat-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 19px 19px 0;
}

.kat-product-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 55px;
    height: 55px;
    border-radius: 15px;
    background: #ede6fa;
    font-size: 27px;
}

.kat-category {
    max-width: 65%;
    padding: 7px 10px;
    overflow: hidden;
    border-radius: 20px;
    background: #f0ecfa;
    color: #7950a9;
    font-size: 10px;
    font-weight: 800;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.kat-card-body {
    flex: 1;
    padding: 17px 19px;
}

.kat-card-body h5 {
    margin: 0 0 7px;
    color: #172b4d;
    font-size: 16px;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.kat-code {
    margin-bottom: 15px;
    color: #8993a5;
    font-size: 11px;
}

.kat-detail {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid #edf0f5;
    font-size: 12px;
}

.kat-detail:last-child {
    border-bottom: none;
}

.kat-detail span {
    color: #8993a5;
}

.kat-detail strong {
    color: #354a68;
    text-align: right;
}

.kat-condition {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #e2f7eb;
    color: #218653;
    font-size: 10px;
    font-weight: 800;
}

.kat-condition.bad {
    background: #fff1d9;
    color: #a66b00;
}

/* BARCODE */
.kat-barcode {
    margin: 5px 0 16px;
    padding: 12px 8px;
    border: 1px dashed #dce2ed;
    border-radius: 10px;
    background: #fbfcff;
    text-align: center;
}

.kat-barcode svg {
    display: block;
    width: 100%;
    max-width: 230px;
    height: 55px;
    margin: 0 auto;
}

.kat-barcode-text {
    margin-top: 5px;
    color: #52617a;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
}

.kat-barcode-empty {
    color: #8993a5;
    font-size: 11px;
}

.kat-card-footer {
    padding: 0 19px 19px;
}

.kat-detail-btn {
    display: block;
    width: 100%;
    padding: 11px;
    border-radius: 10px;
    background: #172b4d;
    color: white;
    text-align: center;
    text-decoration: none;
    font-size: 12px;
    font-weight: 800;
    transition: .2s;
}

.kat-detail-btn:hover {
    background: #405b87;
    color: white;
}

.kat-empty {
    grid-column: 1 / -1;
    padding: 55px 20px;
    border: 1px dashed #d8deea;
    border-radius: 16px;
    background: white;
    text-align: center;
}

.kat-empty-icon {
    margin-bottom: 13px;
    font-size: 42px;
}

.kat-empty h5 {
    color: #172b4d;
    font-weight: 800;
}

.kat-empty p {
    margin: 5px 0 0;
    color: #8993a5;
    font-size: 13px;
}

@media(max-width: 1000px) {
    .kat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 700px) {
    .kat-page {
        padding: 16px;
    }

    .kat-summary {
        gap: 10px;
    }

    .kat-stat {
        padding: 13px;
        gap: 9px;
    }

    .kat-stat-icon {
        width: 38px;
        height: 38px;
        font-size: 18px;
    }

    .kat-stat-value {
        font-size: 16px;
    }

    .kat-stat-label {
        font-size: 10px;
    }

    .kat-grid {
        grid-template-columns: 1fr;
    }

    .kat-heading h2 {
        font-size: 22px;
    }
}
</style>

<div class="kat-page">

    <div class="kat-heading">
        <h2>Katalog Barang</h2>
        <p>Temukan barang inventaris yang tersedia untuk dipinjam.</p>
    </div>

    <?php tampilkanFlashPeminjam(); ?>

    <!-- STATISTIK -->
    <div class="kat-summary">

        <div class="kat-stat">
            <div class="kat-stat-icon">📦</div>
            <div>
                <div class="kat-stat-label">Jenis Barang Tersedia</div>
                <div class="kat-stat-value"><?= $totalBarang ?></div>
            </div>
        </div>

        <div class="kat-stat">
            <div class="kat-stat-icon">📊</div>
            <div>
                <div class="kat-stat-label">Total Stok Tersedia</div>
                <div class="kat-stat-value"><?= $totalStok ?> Unit</div>
            </div>
        </div>

        <div class="kat-stat">
            <div class="kat-stat-icon">🏷️</div>
            <div>
                <div class="kat-stat-label">Jumlah Kategori</div>
                <div class="kat-stat-value"><?= $totalKategori ?></div>
            </div>
        </div>

    </div>

    <!-- PENCARIAN -->
    <div class="kat-filter">

        <div class="kat-filter-title">🔎 Cari Barang</div>

        <form method="GET">
            <div class="row g-3">

                <div class="col-md-5">
                    <input
                        type="text"
                        name="cari"
                        class="kat-input"
                        placeholder="Nama, kode, atau barcode barang..."
                        value="<?= peminjamEscape($cari) ?>"
                    >
                </div>

                <div class="col-md-5">
                    <select name="kategori" class="kat-select">
                        <option value="0">Semua Kategori</option>

                        <?php while ($k = $kategoriData->fetch_assoc()): ?>
                            <option
                                value="<?= (int)$k['id_kategori'] ?>"
                                <?= $kategori === (int)$k['id_kategori'] ? 'selected' : '' ?>
                            >
                                <?= peminjamEscape($k['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="kat-search-btn">
                        Cari Barang
                    </button>
                </div>

            </div>

            <a href="katalog_barang.php" class="kat-reset">
                ↻ Reset pencarian
            </a>
        </form>
    </div>

    <!-- DAFTAR BARANG -->
    <div class="kat-result-heading">
        <h4>Daftar Barang</h4>
        <span class="kat-result-count">
            <?= $barang->num_rows ?> barang ditemukan
        </span>
    </div>

    <div class="kat-grid">

        <?php if ($barang->num_rows > 0): ?>

            <?php while ($b = $barang->fetch_assoc()): ?>

                <?php
                $kondisi = strtolower(trim($b['kondisi'] ?? ''));
                $kondisiBaik = $kondisi === 'baik';

                $nilaiBarcode = trim($b['barcode'] ?? '');
                if ($nilaiBarcode === '') {
                    $nilaiBarcode = trim($b['kode_barang'] ?? '');
                }
                ?>

                <div class="kat-card">

                    <div class="kat-card-top">
                        <div class="kat-product-icon">📦</div>

                        <span class="kat-category">
                            <?= peminjamEscape($b['nama_kategori'] ?? 'Tanpa kategori') ?>
                        </span>
                    </div>

                    <div class="kat-card-body">

                        <h5><?= peminjamEscape($b['nama_barang']) ?></h5>

                        <div class="kat-code">
                            Kode: <?= peminjamEscape($b['kode_barang']) ?>
                        </div>

                        <div class="kat-detail">
                            <span>Stok tersedia</span>
                            <strong><?= (int)$b['stok'] ?> Unit</strong>
                        </div>

                        <div class="kat-detail">
                            <span>Kondisi</span>
                            <strong>
                                <span class="kat-condition <?= $kondisiBaik ? '' : 'bad' ?>">
                                    <?= peminjamEscape(ucfirst($b['kondisi'] ?? '-')) ?>
                                </span>
                            </strong>
                        </div>

                        <!-- BARCODE BARANG -->
                        <div class="kat-barcode">
                            <?php if ($nilaiBarcode !== ''): ?>
                                <svg
                                    class="kat-barcode-svg"
                                    data-barcode="<?= peminjamEscape($nilaiBarcode) ?>"
                                ></svg>

                                <div class="kat-barcode-text">
                                    <?= peminjamEscape($nilaiBarcode) ?>
                                </div>
                            <?php else: ?>
                                <div class="kat-barcode-empty">
                                    Barcode belum tersedia
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>

                    <div class="kat-card-footer">
                        <a
                            href="detail_barang.php?id=<?= (int)$b['id_barang'] ?>"
                            class="kat-detail-btn"
                        >
                            Lihat Detail →
                        </a>
                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="kat-empty">
                <div class="kat-empty-icon">🔍</div>
                <h5>Barang Tidak Ditemukan</h5>
                <p>
                    Coba gunakan kata kunci lain atau pilih kategori yang berbeda.
                </p>
            </div>

        <?php endif; ?>

    </div>

</div>

<!-- GENERATOR BARCODE -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof JsBarcode === 'undefined') {
        document.querySelectorAll('.kat-barcode-svg').forEach(function (svg) {
            svg.outerHTML = '<div class="kat-barcode-empty">Barcode gagal dimuat</div>';
        });
        return;
    }

    document.querySelectorAll('.kat-barcode-svg').forEach(function (svg) {
        const nilai = svg.getAttribute('data-barcode');

        if (!nilai) return;

        try {
            JsBarcode(svg, nilai, {
                format: 'CODE128',
                width: 1.5,
                height: 48,
                displayValue: false,
                margin: 2,
                background: '#fbfcff',
                lineColor: '#172b4d'
            });
        } catch (error) {
            svg.outerHTML = '<div class="kat-barcode-empty">Barcode tidak valid</div>';
        }
    });
});
</script>

<?php
$stmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
