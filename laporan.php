
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();

require_once __DIR__ . '/../config/koneksi.php';

/* =====================================================
   FILTER LAPORAN
===================================================== */

$mulai = $_GET['mulai'] ?? date('Y-m-01');
$akhir = $_GET['akhir'] ?? date('Y-m-d');
$status = $_GET['status'] ?? '';
$cari = trim($_GET['cari'] ?? '');

function tanggalValid($tanggal)
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        return false;
    }

    $bagian = explode('-', $tanggal);
    return checkdate((int)$bagian[1], (int)$bagian[2], (int)$bagian[0]);
}

if (!tanggalValid($mulai)) {
    $mulai = date('Y-m-01');
}

if (!tanggalValid($akhir)) {
    $akhir = date('Y-m-d');
}

if ($mulai > $akhir) {
    [$mulai, $akhir] = [$akhir, $mulai];
}

$statusDiizinkan = ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'];

if (!in_array($status, $statusDiizinkan, true)) {
    $status = '';
}

/* =====================================================
   MEMBUAT KONDISI FILTER
===================================================== */

$where = ["DATE(p.tgl_pengajuan) BETWEEN ? AND ?"];
$params = [$mulai, $akhir];
$types = "ss";

if ($status !== '') {
    $where[] = "p.status = ?";
    $params[] = $status;
    $types .= "s";
}

if ($cari !== '') {
    $where[] = "(
        u.nama_lengkap LIKE ?
        OR b.nama_barang LIKE ?
        OR b.kode_barang LIKE ?
    )";

    $keyword = "%{$cari}%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;

    $types .= "sss";
}

$whereSQL = implode(" AND ", $where);

/* =====================================================
   FUNGSI BIND PARAMETER DINAMIS
===================================================== */

function bindLaporan($stmt, $types, &$params)
{
    $referensi = [];

    foreach ($params as $key => &$value) {
        $referensi[$key] = &$value;
    }

    array_unshift($referensi, $types);

    return call_user_func_array(
        [$stmt, 'bind_param'],
        $referensi
    );
}

/* =====================================================
   STATISTIK LAPORAN
===================================================== */

$sqlStatistik = "
    SELECT
        COUNT(*) AS total_transaksi,

        COALESCE(SUM(
            p.status = 'disetujui'
        ), 0) AS sedang_dipinjam,

        COALESCE(SUM(
            p.status = 'dikembalikan'
        ), 0) AS sudah_dikembalikan,

        COALESCE(SUM(
            p.status = 'menunggu'
        ), 0) AS menunggu,

        COALESCE(SUM(
            p.status = 'ditolak'
        ), 0) AS ditolak,

        COALESCE(SUM(pg.denda), 0) AS total_denda,

        COALESCE(SUM(p.jumlah), 0) AS total_unit

    FROM peminjaman p
    LEFT JOIN pengembalian pg
        ON pg.id_peminjaman = p.id_peminjaman
    LEFT JOIN users u
        ON u.id_user = p.id_user
    LEFT JOIN barang b
        ON b.id_barang = p.id_barang

    WHERE $whereSQL
";

$stmtStat = $conn->prepare($sqlStatistik);

if (!$stmtStat) {
    die("Gagal menyiapkan statistik: " . e($conn->error));
}

$paramsStat = $params;

bindLaporan($stmtStat, $types, $paramsStat);
$stmtStat->execute();

$statistik = $stmtStat->get_result()->fetch_assoc();

$stmtStat->close();

/* =====================================================
   RINCIAN PEMINJAMAN
===================================================== */

$sqlData = "
    SELECT
        p.id_peminjaman,
        p.id_user,
        p.id_barang,
        p.id_petugas,
        p.tgl_pengajuan,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        p.jumlah,
        p.status,
        p.catatan,

        u.nama_lengkap,

        b.nama_barang,
        b.kode_barang,

        pg.tgl_kembali,
        pg.kondisi_kembali,
        pg.hari_terlambat,
        COALESCE(pg.denda, 0) AS denda

    FROM peminjaman p

    LEFT JOIN users u
        ON u.id_user = p.id_user

    LEFT JOIN barang b
        ON b.id_barang = p.id_barang

    LEFT JOIN pengembalian pg
        ON pg.id_peminjaman = p.id_peminjaman

    WHERE $whereSQL

    ORDER BY p.tgl_pengajuan DESC
";

$stmtData = $conn->prepare($sqlData);

if (!$stmtData) {
    die("Gagal mengambil laporan: " . e($conn->error));
}

$paramsData = $params;

bindLaporan($stmtData, $types, $paramsData);
$stmtData->execute();

$dataLaporan = $stmtData->get_result();

function tanggalLaporan($tanggal)
{
    if (!$tanggal || $tanggal === '0000-00-00') {
        return '-';
    }

    return date('d M Y', strtotime($tanggal));
}

function rupiahLaporan($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function statusClassLaporan($status)
{
    $class = [
        'menunggu' => 'menunggu',
        'disetujui' => 'disetujui',
        'ditolak' => 'ditolak',
        'dikembalikan' => 'dikembalikan'
    ];

    return $class[$status] ?? 'menunggu';
}

$judulHalaman = 'Laporan Peminjaman';
$deskripsiHalaman = 'Rekap transaksi peminjaman dan pengembalian alat.';
$activeMenu = 'laporan';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.report-page {
    padding: 24px;
    background: #f4f6f9;
    min-height: 85vh;
}

.report-heading {
    margin-bottom: 22px;
}

.report-heading h2 {
    color: #172b4d;
    font-size: 25px;
    font-weight: 800;
    margin: 0 0 5px;
}

.report-heading p {
    color: #8490a2;
    font-size: 12px;
    margin: 0;
}

.report-filter {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr 1.3fr auto auto auto;
    align-items: end;
    gap: 10px;
    background: #fff;
    border: 1px solid #e1e7ed;
    border-radius: 15px;
    padding: 17px;
    margin-bottom: 20px;
}

.report-field label {
    display: block;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 7px;
}

.report-field input,
.report-field select {
    width: 100%;
    min-width: 0;
    height: 40px;
    border: 1px solid #dce3ec;
    border-radius: 9px;
    padding: 0 10px;
    font-size: 12px;
    background: #fff;
    color: #334155;
}

.report-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    height: 40px;
    padding: 0 14px;
    border: 0;
    border-radius: 9px;
    background: #087f73;
    color: white;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    white-space: nowrap;
}

.report-btn:hover {
    opacity: .88;
    color: white;
}

.report-btn.dark {
    background: #172b4d;
}

.report-btn.light {
    background: #edf0f5;
    color: #475569;
}

.report-info {
    color: #64748b;
    font-size: 12px;
    margin-bottom: 15px;
}

.report-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 13px;
    margin-bottom: 20px;
}

.report-card {
    background: white;
    border: 1px solid #e1e7ed;
    border-radius: 15px;
    padding: 17px;
    box-shadow: 0 3px 12px rgba(23,43,77,.035);
}

.report-card span {
    display: block;
    color: #8490a2;
    font-size: 11px;
    margin-bottom: 9px;
}

.report-card strong {
    color: #172b4d;
    font-size: 25px;
    font-weight: 800;
}

.report-card.danger strong {
    color: #e11d48;
}

.report-section {
    background: white;
    border: 1px solid #e1e7ed;
    border-radius: 15px;
    padding: 19px;
    margin-bottom: 20px;
}

.report-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 17px;
}

.report-section-header h3 {
    color: #172b4d;
    font-size: 15px;
    font-weight: 800;
    margin: 0;
}

.report-table-wrap {
    overflow-x: auto;
}

.report-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

.report-table th {
    background: #f5f7fa;
    color: #8490a2;
    text-align: left;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: .4px;
    padding: 13px 10px;
    white-space: nowrap;
}

.report-table td {
    padding: 13px 10px;
    border-bottom: 1px solid #edf0f5;
    color: #34435a;
    font-size: 11px;
    vertical-align: middle;
}

.report-table tr:last-child td {
    border-bottom: none;
}

.report-table strong {
    color: #172b4d;
}

.report-subtext {
    display: block;
    color: #94a3b8;
    font-size: 10px;
    margin-top: 4px;
}

.report-badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.report-badge.menunggu {
    background: #fff5d9;
    color: #956500;
}

.report-badge.disetujui {
    background: #dbeafe;
    color: #2563eb;
}

.report-badge.ditolak {
    background: #fee2e2;
    color: #b91c1c;
}

.report-badge.dikembalikan {
    background: #dcfce7;
    color: #15803d;
}

.report-action {
    display: flex;
    gap: 6px;
}

.report-action a {
    padding: 7px 9px;
    border: 1px solid #b9d9d5;
    color: #087f73;
    background: #fff;
    border-radius: 7px;
    text-decoration: none;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.report-action a:hover {
    background: #e9f7f5;
}

.report-empty {
    text-align: center !important;
    color: #94a3b8 !important;
    padding: 30px !important;
}

.report-footer {
    color: #94a3b8;
    text-align: right;
    font-size: 10px;
    margin: 15px 0;
}

@media(max-width:1100px) {
    .report-filter {
        grid-template-columns: repeat(2, 1fr);
    }

    .report-cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width:600px) {
    .report-page {
        padding: 14px;
    }

    .report-heading h2 {
        font-size: 21px;
    }

    .report-filter {
        grid-template-columns: 1fr;
    }

    .report-cards {
        grid-template-columns: repeat(2, 1fr);
        gap: 9px;
    }

    .report-card {
        padding: 13px;
    }

    .report-card strong {
        font-size: 20px;
    }

    .report-section {
        padding: 13px;
    }
}

@media print {
    @page {
        size: A4 landscape;
        margin: 12mm;
    }

    body {
        background: white !important;
    }

    .sidebar,
    .topbar,
    .page-heading,
    .report-filter,
    .app-sidebar,
    .report-action,
    .no-print {
        display: none !important;
    }

    .app-layout,
    .main-area,
    .content-area {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .report-page {
        padding: 0 !important;
        background: white !important;
    }

    .report-section,
    .report-card {
        box-shadow: none !important;
        break-inside: avoid;
    }

    .report-table {
        min-width: 0;
    }

    .report-table th,
    .report-table td {
        font-size: 9px;
        padding: 8px 5px;
    }

    .report-heading h2 {
        font-size: 20px;
    }
}
</style>

<div class="report-page">

    <div class="report-heading">
        <h2>Laporan Peminjaman</h2>
        <p>Rekap transaksi peminjaman dan pengembalian alat.</p>
    </div>

    <!-- FILTER -->
    <form method="GET" class="report-filter">

        <div class="report-field">
            <label>Status</label>
            <select name="status">
                <option value="">Semua Status</option>
                <option value="menunggu" <?= $status === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                <option value="disetujui" <?= $status === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                <option value="ditolak" <?= $status === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                <option value="dikembalikan" <?= $status === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
            </select>
        </div>

        <div class="report-field">
            <label>Tgl Pinjam Dari</label>
            <input type="date" name="mulai" value="<?= e($mulai) ?>">
        </div>

        <div class="report-field">
            <label>Tgl Pinjam Sampai</label>
            <input type="date" name="akhir" value="<?= e($akhir) ?>">
        </div>

        <div class="report-field">
            <label>Cari Peminjam / Alat</label>
            <input type="text" name="cari"
                   value="<?= e($cari) ?>"
                   placeholder="Nama peminjam atau alat...">
        </div>

        <button type="submit" class="report-btn">
            <i class="fa-solid fa-filter"></i> Terapkan
        </button>

        <a href="laporan.php" class="report-btn light">
            Reset
        </a>

        <button type="button" onclick="window.print()" class="report-btn dark">
            <i class="fa-solid fa-print"></i> PDF
        </button>

    </form>

    <div class="report-info">
        Periode:
        <strong><?= e(tanggalLaporan($mulai)) ?></strong>
        sampai
        <strong><?= e(tanggalLaporan($akhir)) ?></strong>
        · <?= number_format((int)$statistik['total_transaksi']) ?> transaksi ditemukan
    </div>

    <!-- KARTU STATISTIK -->
    <div class="report-cards">

        <div class="report-card">
            <span>Total Transaksi</span>
            <strong><?= number_format((int)$statistik['total_transaksi']) ?></strong>
            <span><?= number_format((int)$statistik['total_unit']) ?> total unit dipinjam</span>
        </div>

        <div class="report-card">
            <span>Sedang Dipinjam</span>
            <strong><?= number_format((int)$statistik['sedang_dipinjam']) ?></strong>
            <span><?= number_format((int)$statistik['menunggu']) ?> menunggu persetujuan</span>
        </div>

        <div class="report-card">
            <span>Sudah Dikembalikan</span>
            <strong><?= number_format((int)$statistik['sudah_dikembalikan']) ?></strong>
            <span><?= number_format((int)$statistik['ditolak']) ?> ditolak</span>
        </div>

        <div class="report-card danger">
            <span>Total Denda</span>
            <strong style="font-size:21px">
                <?= e(rupiahLaporan($statistik['total_denda'])) ?>
            </strong>
            <span>Dari transaksi yang ditampilkan</span>
        </div>

    </div>

    <!-- TABEL PEMINJAMAN -->
    <section class="report-section">

        <div class="report-section-header">
            <h3>
                <i class="fa-solid fa-clipboard-list"></i>
                Rincian Peminjaman
            </h3>
        </div>

        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Peminjam</th>
                        <th>Alat</th>
                        <th>Jumlah</th>
                        <th>Tgl Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Tgl Kembali</th>
                        <th>Denda</th>
                        <th>Status</th>
                        <th class="no-print">Struk</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($dataLaporan && $dataLaporan->num_rows > 0): ?>

                    <?php while ($r = $dataLaporan->fetch_assoc()): ?>

                    <tr>
                        <td>#<?= (int)$r['id_peminjaman'] ?></td>

                        <td>
                            <strong><?= e($r['nama_lengkap'] ?? '-') ?></strong>
                        </td>

                        <td>
                            <strong><?= e($r['nama_barang'] ?? '-') ?></strong>
                            <span class="report-subtext">
                                <?= e($r['kode_barang'] ?? '-') ?>
                            </span>
                        </td>

                        <td><?= (int)$r['jumlah'] ?></td>

                        <td><?= e(tanggalLaporan($r['tgl_pinjam'])) ?></td>

                        <td><?= e(tanggalLaporan($r['tgl_kembali_rencana'])) ?></td>

                        <td><?= e(tanggalLaporan($r['tgl_kembali'])) ?></td>

                        <td>
                            <strong><?= e(rupiahLaporan($r['denda'])) ?></strong>
                        </td>

                        <td>
                            <span class="report-badge <?= e(statusClassLaporan($r['status'])) ?>">
                                <?= e(ucfirst($r['status'])) ?>
                            </span>
                        </td>

                        <td class="no-print">
                            <div class="report-action">
                                <a target="_blank"
                                   href="cetak_bukti.php?id=<?= (int)$r['id_peminjaman'] ?>">
                                    <i class="fa-solid fa-receipt"></i> Cetak Struk
                                </a>

                                <a target="_blank"
                                   href="cetak_bukti.php?id=<?= (int)$r['id_peminjaman'] ?>&pdf=1">
                                    PDF
                                </a>
                            </div>
                        </td>
                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="report-empty">
                            Tidak ada data peminjaman sesuai filter.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

    <div class="report-footer">
        Dicetak pada <?= e(date('d-m-Y H:i:s')) ?>
        · Lab RPL - Sistem Peminjaman Alat
    </div>

</div>

<?php
$stmtData->close();
require_once __DIR__ . '/../includes/footer.php';
?>
