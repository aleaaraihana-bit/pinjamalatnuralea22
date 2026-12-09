
<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Data Barang';
$activeMenu = 'data_barang';

$error = '';

/* =====================================================
   PROSES TAMBAH BARANG
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_barang'])) {

    $idKategori = (int)($_POST['id_kategori'] ?? 0);
    $kode = trim($_POST['kode_barang'] ?? '');
    $nama = trim($_POST['nama_barang'] ?? '');
    $stok = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);
    $kondisi = $_POST['kondisi'] ?? 'baik';
    $keterangan = trim($_POST['keterangan'] ?? '');

    $kondisiValid = ['baik', 'rusak ringan', 'rusak berat'];

    if (
        $idKategori <= 0 ||
        $kode === '' ||
        $nama === '' ||
        $stok === false ||
        $stok === null ||
        $stok < 0 ||
        !in_array($kondisi, $kondisiValid, true)
    ) {
        $error = 'Data barang belum lengkap atau tidak valid.';
    } else {

        // Periksa kategori
        $cekKategori = petugasQuery(
            $conn,
            "SELECT id_kategori FROM kategori WHERE id_kategori = ?",
            [$idKategori],
            'i'
        );

        $kategoriAda = $cekKategori && $cekKategori->get_result()->num_rows > 0;

        if ($cekKategori) {
            $cekKategori->close();
        }

        if (!$kategoriAda) {
            $error = 'Kategori yang dipilih tidak ditemukan.';
        } else {

            // Periksa kode barang duplikat
            $cekKode = petugasQuery(
                $conn,
                "SELECT id_barang FROM barang WHERE kode_barang = ?",
                [$kode],
                's'
            );

            $kodeAda = $cekKode && $cekKode->get_result()->num_rows > 0;

            if ($cekKode) {
                $cekKode->close();
            }

            if ($kodeAda) {
                $error = 'Kode barang sudah digunakan. Gunakan kode lain.';
            } else {

                $stmt = petugasQuery(
                    $conn,
                    "INSERT INTO barang
                    (
                        id_kategori,
                        kode_barang,
                        nama_barang,
                        stok,
                        kondisi,
                        keterangan
                    )
                    VALUES (?, ?, ?, ?, ?, ?)",
                    [
                        $idKategori,
                        $kode,
                        $nama,
                        $stok,
                        $kondisi,
                        $keterangan
                    ],
                    'ississ'
                );

                if ($stmt) {
                    $stmt->close();

                    petugasFlash(
                        'Barang berhasil ditambahkan. Periksa barcode pada daftar inventaris.'
                    );

                    header('Location: data_barang.php');
                    exit;
                } else {
                    $error = 'Gagal menyimpan barang. Periksa kembali data dan trigger database.';
                }
            }
        }
    }
}

/* =====================================================
   PENCARIAN DAN FILTER
===================================================== */
$cari = trim($_GET['cari'] ?? '');
$filterKategori = (int)($_GET['kategori'] ?? 0);
$filterKondisi = $_GET['kondisi'] ?? '';

$sql = "
    SELECT
        b.*,
        k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k
        ON b.id_kategori = k.id_kategori
    WHERE 1=1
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

    $like = "%{$cari}%";

    $params[] = $like;
    $params[] = $like;
    $params[] = $like;

    $types .= 'sss';
}

if ($filterKategori > 0) {
    $sql .= " AND b.id_kategori = ?";
    $params[] = $filterKategori;
    $types .= 'i';
}

if (in_array($filterKondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
    $sql .= " AND b.kondisi = ?";
    $params[] = $filterKondisi;
    $types .= 's';
}

$sql .= " ORDER BY b.id_barang DESC";

$stmtBarang = petugasQuery($conn, $sql, $params, $types);
$barang = $stmtBarang ? $stmtBarang->get_result() : false;

/* =====================================================
   DATA KATEGORI
===================================================== */
$kategori = $conn->query("
    SELECT id_kategori, nama_kategori
    FROM kategori
    ORDER BY nama_kategori ASC
");

/* =====================================================
   STATISTIK BARANG
===================================================== */
$statistik = $conn->query("
    SELECT
        COUNT(*) AS total_barang,
        COALESCE(SUM(stok), 0) AS total_stok,
        SUM(CASE WHEN kondisi = 'baik' THEN 1 ELSE 0 END) AS barang_baik,
        SUM(CASE WHEN kondisi != 'baik' THEN 1 ELSE 0 END) AS barang_rusak
    FROM barang
");

$stat = $statistik ? $statistik->fetch_assoc() : [
    'total_barang' => 0,
    'total_stok' => 0,
    'barang_baik' => 0,
    'barang_rusak' => 0
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.pt-wrap {
    padding: 25px;
    color: #334155;
}

.pt-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.pt-title {
    font-size: 26px;
    font-weight: 800;
    color: #172B4D;
    margin: 0 0 6px;
}

.pt-subtitle {
    color: #8490a3;
    font-size: 13px;
}

.pt-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 23px;
}

.pt-stat {
    background: white;
    padding: 20px;
    border-radius: 15px;
    border: 1px solid #e8eaf0;
    box-shadow: 0 4px 15px rgba(23,43,77,.04);
}

.pt-stat-label {
    font-size: 13px;
    color: #8490a3;
}

.pt-stat-value {
    font-size: 27px;
    font-weight: 800;
    color: #172B4D;
    margin-top: 9px;
}

.pt-card {
    background: white;
    border: 1px solid #e8eaf0;
    border-radius: 16px;
    padding: 22px;
    margin-bottom: 22px;
    box-shadow: 0 4px 15px rgba(23,43,77,.035);
}

.pt-card-title {
    color: #172B4D;
    font-size: 17px;
    font-weight: 800;
    margin: 0 0 5px;
}

.pt-card-desc {
    color: #94a0b2;
    font-size: 12px;
    margin-bottom: 20px;
}

.pt-form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.pt-field label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #475569;
    margin-bottom: 8px;
}

.pt-field input,
.pt-field select,
.pt-field textarea {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #dce2eb;
    border-radius: 10px;
    background: #fff;
    outline: none;
    font-size: 13px;
    color: #334155;
    box-sizing: border-box;
}

.pt-field input:focus,
.pt-field select:focus,
.pt-field textarea:focus {
    border-color: #6479a4;
    box-shadow: 0 0 0 3px rgba(100,121,164,.10);
}

.pt-field textarea {
    resize: vertical;
    min-height: 45px;
}

.pt-full {
    grid-column: 1 / -1;
}

.pt-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    padding: 11px 15px;
    border: none;
    border-radius: 9px;
    background: #172B4D;
    color: white;
    font-weight: 700;
    font-size: 12px;
    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.pt-btn:hover {
    background: #29446f;
    color: white;
}

.pt-btn-light {
    background: #ede6fa;
    color: #55427f;
}

.pt-btn-light:hover {
    background: #ded2f4;
    color: #49356f;
}

.pt-btn-small {
    padding: 8px 11px;
    font-size: 11px;
}

.pt-error {
    padding: 13px 16px;
    background: #fee2e2;
    border: 1px solid #fecaca;
    color: #991b1b;
    border-radius: 10px;
    margin-bottom: 17px;
    font-size: 13px;
}

.pt-filter {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto auto;
    gap: 10px;
    margin-bottom: 18px;
}

.pt-filter input,
.pt-filter select {
    width: 100%;
    min-width: 0;
    padding: 11px;
    border: 1px solid #dce2eb;
    border-radius: 9px;
    font-size: 12px;
    background: white;
}

.pt-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.pt-table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
}

.pt-table th {
    background: #f7f8fc;
    color: #64748b;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .4px;
    padding: 14px 12px;
    text-align: left;
    white-space: nowrap;
}

.pt-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf0f5;
    font-size: 12px;
    vertical-align: middle;
}

.pt-table tbody tr:hover {
    background: #fafbfe;
}

.pt-kode {
    font-weight: 800;
    color: #172B4D;
}

.pt-barcode {
    font-family: monospace;
    color: #64748b;
    font-size: 11px;
}

.pt-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
}

.pt-baik {
    background: #dcfce7;
    color: #166534;
}

.pt-ringan {
    background: #fef3c7;
    color: #92400e;
}

.pt-berat {
    background: #fee2e2;
    color: #991b1b;
}

.pt-stok {
    font-weight: 800;
    color: #172B4D;
}

.pt-empty {
    text-align: center;
    padding: 35px !important;
    color: #94a3b8;
}

.pt-action {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

@media(max-width:1000px) {
    .pt-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .pt-filter {
        grid-template-columns: 1fr 1fr;
    }
}

@media(max-width:600px) {
    .pt-wrap {
        padding: 14px;
    }

    .pt-title {
        font-size: 22px;
    }

    .pt-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .pt-stat {
        padding: 15px;
    }

    .pt-stat-value {
        font-size: 22px;
    }

    .pt-form {
        grid-template-columns: 1fr;
    }

    .pt-full {
        grid-column: auto;
    }

    .pt-filter {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="pt-wrap">

    <!-- JUDUL -->
    <div class="pt-heading">
        <div>
            <h1 class="pt-title">Data Barang</h1>
            <div class="pt-subtitle">
                Kelola inventaris, stok, kondisi, dan barcode barang.
            </div>
        </div>
    </div>

    <?php tampilkanFlashPetugas(); ?>

    <?php if ($error): ?>
        <div class="pt-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <!-- STATISTIK -->
    <div class="pt-grid">

        <div class="pt-stat">
            <div class="pt-stat-label">Total Jenis Barang</div>
            <div class="pt-stat-value">
                <?= number_format((int)$stat['total_barang']) ?>
            </div>
        </div>

        <div class="pt-stat">
            <div class="pt-stat-label">Total Stok</div>
            <div class="pt-stat-value">
                <?= number_format((int)$stat['total_stok']) ?>
            </div>
        </div>

        <div class="pt-stat">
            <div class="pt-stat-label">Barang Kondisi Baik</div>
            <div class="pt-stat-value">
                <?= number_format((int)$stat['barang_baik']) ?>
            </div>
        </div>

        <div class="pt-stat">
            <div class="pt-stat-label">Barang Perlu Perhatian</div>
            <div class="pt-stat-value">
                <?= number_format((int)$stat['barang_rusak']) ?>
            </div>
        </div>

    </div>

    <!-- FORM TAMBAH BARANG -->
    <div class="pt-card">

        <h3 class="pt-card-title">Tambah Barang Baru</h3>

        <div class="pt-card-desc">
            Masukkan informasi barang yang akan ditambahkan ke inventaris.
        </div>

        <form method="POST" class="pt-form">

            <div class="pt-field">
                <label>Kategori Barang *</label>

                <select name="id_kategori" required>
                    <option value="">-- Pilih Kategori --</option>

                    <?php if ($kategori): ?>
                        <?php while ($k = $kategori->fetch_assoc()): ?>
                            <option value="<?= (int)$k['id_kategori'] ?>">
                                <?= e($k['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>

                </select>
            </div>

            <div class="pt-field">
                <label>Kode Barang *</label>

                <input
                    type="text"
                    name="kode_barang"
                    placeholder="Contoh: BRG-009"
                    maxlength="50"
                    required
                >
            </div>

            <div class="pt-field">
                <label>Nama Barang *</label>

                <input
                    type="text"
                    name="nama_barang"
                    placeholder="Masukkan nama barang"
                    maxlength="150"
                    required
                >
            </div>

            <div class="pt-field">
                <label>Jumlah Stok *</label>

                <input
                    type="number"
                    name="stok"
                    min="0"
                    value="1"
                    required
                >
            </div>

            <div class="pt-field">
                <label>Kondisi Barang *</label>

                <select name="kondisi" required>
                    <option value="baik">Baik</option>
                    <option value="rusak ringan">Rusak Ringan</option>
                    <option value="rusak berat">Rusak Berat</option>
                </select>
            </div>

            <div class="pt-field">
                <label>Keterangan</label>

                <input
                    type="text"
                    name="keterangan"
                    placeholder="Keterangan tambahan (opsional)"
                    maxlength="255"
                >
            </div>

            <div class="pt-full">
                <button
                    type="submit"
                    name="tambah_barang"
                    class="pt-btn"
                >
                    + Simpan Barang
                </button>
            </div>

        </form>
    </div>

    <!-- DAFTAR BARANG -->
    <div class="pt-card">

        <h3 class="pt-card-title">Daftar Inventaris Barang</h3>

        <div class="pt-card-desc">
            Seluruh barang yang sudah tercatat di dalam sistem inventaris.
        </div>

        <!-- FILTER -->
        <form method="GET" class="pt-filter">

            <input
                type="text"
                name="cari"
                placeholder="Cari nama, kode, atau barcode..."
                value="<?= e($cari) ?>"
            >

            <select name="kategori">
                <option value="0">Semua Kategori</option>

                <?php
                $kategoriFilter = $conn->query("
                    SELECT id_kategori, nama_kategori
                    FROM kategori
                    ORDER BY nama_kategori
                ");

                if ($kategoriFilter):
                    while ($k = $kategoriFilter->fetch_assoc()):
                ?>
                    <option
                        value="<?= (int)$k['id_kategori'] ?>"
                        <?= $filterKategori === (int)$k['id_kategori'] ? 'selected' : '' ?>
                    >
                        <?= e($k['nama_kategori']) ?>
                    </option>
                <?php
                    endwhile;
                endif;
                ?>
            </select>

            <select name="kondisi">
                <option value="">Semua Kondisi</option>
                <option value="baik" <?= $filterKondisi === 'baik' ? 'selected' : '' ?>>
                    Baik
                </option>
                <option value="rusak ringan" <?= $filterKondisi === 'rusak ringan' ? 'selected' : '' ?>>
                    Rusak Ringan
                </option>
                <option value="rusak berat" <?= $filterKondisi === 'rusak berat' ? 'selected' : '' ?>>
                    Rusak Berat
                </option>
            </select>

            <button type="submit" class="pt-btn">
                Cari
            </button>

            <a href="data_barang.php" class="pt-btn pt-btn-light">
                Reset
            </a>

        </form>

        <!-- TABEL -->
        <div class="pt-table-wrap">

            <table class="pt-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Barcode</th>
                        <th>Stok</th>
                        <th>Kondisi</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($barang && $barang->num_rows > 0): ?>

                    <?php $no = 1; ?>

                    <?php while ($b = $barang->fetch_assoc()): ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>
                                <span class="pt-kode">
                                    <?= e($b['kode_barang']) ?>
                                </span>
                            </td>

                            <td>
                                <strong><?= e($b['nama_barang']) ?></strong>
                            </td>

                            <td>
                                <?= e($b['nama_kategori'] ?? '-') ?>
                            </td>

                            <td>
                                <span class="pt-barcode">
                                    <?= e($b['barcode'] ?? '-') ?>
                                </span>
                            </td>

                            <td>
                                <span class="pt-stok">
                                    <?= number_format((int)$b['stok']) ?>
                                </span>
                            </td>

                            <td>
                                <?php
                                $classKondisi = 'pt-baik';

                                if ($b['kondisi'] === 'rusak ringan') {
                                    $classKondisi = 'pt-ringan';
                                } elseif ($b['kondisi'] === 'rusak berat') {
                                    $classKondisi = 'pt-berat';
                                }
                                ?>

                                <span class="pt-badge <?= $classKondisi ?>">
                                    <?= e(ucfirst($b['kondisi'])) ?>
                                </span>
                            </td>

                            <td>
                                <?= e($b['keterangan'] ?: '-') ?>
                            </td>

                            <td>
                                <div class="pt-action">

                                    <a
                                        href="edit_barang.php?id=<?= (int)$b['id_barang'] ?>"
                                        class="pt-btn pt-btn-small"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        href="barcode.php?id=<?= (int)$b['id_barang'] ?>"
                                        class="pt-btn pt-btn-light pt-btn-small"
                                    >
                                        Barcode
                                    </a>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="pt-empty">
                            <strong>Belum ada barang ditemukan.</strong>
                            <br>
                            Coba ubah pencarian atau tambahkan barang baru.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php
if ($stmtBarang) {
    $stmtBarang->close();
}

require_once __DIR__ . '/../includes/footer.php';
?>
