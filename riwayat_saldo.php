
<?php
require_once __DIR__ . '/fungsi.php';

// =============================================
// AMBIL RIWAYAT TRANSAKSI SALDO
// =============================================

$stmt = $conn->prepare("
    SELECT
        jenis,
        jumlah,
        saldo_sebelum,
        saldo_sesudah,
        keterangan,
        dibuat_pada
    FROM transaksi_saldo
    WHERE id_user = ?
    ORDER BY id_transaksi_saldo DESC
");

$stmt->bind_param("i", $idPeminjam);
$stmt->execute();

$transaksi = $stmt->get_result();

$daftarTransaksi = [];
$totalTransaksi = 0;
$totalMasuk = 0;
$totalKeluar = 0;

while ($r = $transaksi->fetch_assoc()) {

    $daftarTransaksi[] = $r;
    $totalTransaksi++;

    $jenis = strtolower($r['jenis']);

    if (
        strpos($jenis, 'masuk') !== false ||
        strpos($jenis, 'topup') !== false ||
        strpos($jenis, 'top_up') !== false
    ) {
        $totalMasuk += (float) $r['jumlah'];
    } else {
        $totalKeluar += (float) $r['jumlah'];
    }
}

// =============================================
// AMBIL RIWAYAT TOP UP
// =============================================

$stmtTopup = $conn->prepare("
    SELECT
        nominal,
        metode,
        status,
        catatan,
        dibuat_pada,
        diproses_pada
    FROM pengajuan_topup
    WHERE id_user = ?
    ORDER BY id_topup DESC
");

$stmtTopup->bind_param("i", $idPeminjam);
$stmtTopup->execute();

$topup = $stmtTopup->get_result();

$daftarTopup = [];
$totalTopup = 0;
$totalTopupBerhasil = 0;
$totalTopupMenunggu = 0;

while ($r = $topup->fetch_assoc()) {

    $daftarTopup[] = $r;
    $totalTopup++;

    if (strtolower($r['status']) === 'disetujui') {
        $totalTopupBerhasil++;
    }

    if (strtolower($r['status']) === 'menunggu') {
        $totalTopupMenunggu++;
    }
}

// =============================================
// FUNGSI TAMPILAN
// =============================================

function labelJenisTransaksiSaldo($jenis)
{
    return ucwords(str_replace(
        ['_', '-'],
        ' ',
        $jenis
    ));
}

function classJenisTransaksiSaldo($jenis)
{
    $jenis = strtolower($jenis);

    if (
        strpos($jenis, 'masuk') !== false ||
        strpos($jenis, 'topup') !== false ||
        strpos($jenis, 'top_up') !== false
    ) {
        return 'rs-masuk';
    }

    return 'rs-keluar';
}

function classStatusTopup($status)
{
    $status = strtolower($status);

    if (in_array($status, ['disetujui', 'berhasil', 'diterima'])) {
        return 'rs-disetujui';
    }

    if (in_array($status, ['ditolak', 'gagal'])) {
        return 'rs-ditolak';
    }

    return 'rs-menunggu';
}

// =============================================
// HEADER
// =============================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<style>
.rs-page {
    min-height: 100vh;
    padding: 28px;
    background: #f4f6fb;
    color: #172b4d;
}

.rs-heading {
    margin-bottom: 23px;
}

.rs-heading h2 {
    margin: 0 0 7px;
    font-size: 25px;
    font-weight: 800;
}

.rs-heading p {
    margin: 0;
    color: #8993a5;
    font-size: 13px;
}

/* STATISTIK */
.rs-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 23px;
}

.rs-stat {
    padding: 19px;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(23,43,77,.04);
}

.rs-stat-icon {
    margin-bottom: 11px;
    font-size: 23px;
}

.rs-stat-label {
    color: #8993a5;
    font-size: 11px;
    font-weight: 700;
}

.rs-stat-value {
    margin-top: 6px;
    color: #172b4d;
    font-size: 20px;
    font-weight: 900;
    overflow-wrap: anywhere;
}

.rs-stat:nth-child(2) .rs-stat-value {
    color: #21945b;
}

.rs-stat:nth-child(3) .rs-stat-value {
    color: #d34b4b;
}

.rs-stat:nth-child(4) .rs-stat-value {
    color: #426da5;
}

/* PANEL */
.rs-panel {
    padding: 23px;
    margin-bottom: 22px;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 17px;
    box-shadow: 0 5px 20px rgba(23,43,77,.04);
}

.rs-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
}

.rs-panel-header h4 {
    margin: 0 0 5px;
    font-size: 17px;
    font-weight: 800;
}

.rs-panel-header p {
    margin: 0;
    color: #8993a5;
    font-size: 12px;
}

.rs-count {
    padding: 7px 11px;
    border-radius: 20px;
    background: #ede6fa;
    color: #67509a;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

/* TABEL */
.rs-table {
    width: 100%;
    border-collapse: collapse;
}

.rs-table th {
    padding: 14px;
    background: #f5f6fb;
    color: #71809a;
    font-size: 11px;
    text-align: left;
    white-space: nowrap;
}

.rs-table td {
    padding: 15px 14px;
    border-bottom: 1px solid #edf0f5;
    color: #526078;
    font-size: 12px;
    vertical-align: middle;
}

.rs-table tr:last-child td {
    border-bottom: none;
}

.rs-date {
    color: #172b4d;
    font-weight: 700;
    white-space: nowrap;
}

.rs-amount {
    color: #172b4d;
    font-weight: 800;
    white-space: nowrap;
}

.rs-masuk {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #e2f7eb;
    color: #218653;
    font-size: 10px;
    font-weight: 800;
}

.rs-keluar {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #ffe8e8;
    color: #c13d3d;
    font-size: 10px;
    font-weight: 800;
}

.rs-disetujui {
    background: #e2f7eb;
    color: #218653;
}

.rs-ditolak {
    background: #ffe8e8;
    color: #c13d3d;
}

.rs-menunggu {
    background: #fff1d9;
    color: #a66b00;
}

.rs-badge {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.rs-empty {
    padding: 45px 15px !important;
    text-align: center;
}

.rs-empty-icon {
    display: block;
    margin-bottom: 10px;
    font-size: 38px;
}

.rs-empty strong {
    display: block;
    color: #172b4d;
    font-size: 14px;
}

.rs-empty p {
    margin: 6px 0 0;
    color: #8993a5;
    font-size: 12px;
}

.rs-note {
    padding: 14px 16px;
    border-radius: 11px;
    background: #f8f9fc;
    color: #71809a;
    font-size: 11px;
    line-height: 1.7;
}

@media(max-width: 1000px) {
    .rs-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 600px) {
    .rs-page {
        padding: 16px;
    }

    .rs-heading h2 {
        font-size: 22px;
    }

    .rs-panel {
        padding: 15px;
    }

    .rs-stat {
        padding: 14px;
    }

    .rs-stat-value {
        font-size: 17px;
    }

    .rs-panel-header {
        align-items: flex-start;
    }
}
</style>

<div class="rs-page">

    <!-- JUDUL -->
    <div class="rs-heading">
        <h2>Riwayat Saldo</h2>
        <p>Pantau seluruh aktivitas transaksi dan pengajuan top up saldo akunmu.</p>
    </div>

    <!-- STATISTIK -->
    <div class="rs-summary">

        <div class="rs-stat">
            <div class="rs-stat-icon">📋</div>
            <div class="rs-stat-label">Total Transaksi</div>
            <div class="rs-stat-value">
                <?= $totalTransaksi ?>
            </div>
        </div>

        <div class="rs-stat">
            <div class="rs-stat-icon">📥</div>
            <div class="rs-stat-label">Total Saldo Masuk</div>
            <div class="rs-stat-value">
                <?= rupiahPeminjam($totalMasuk) ?>
            </div>
        </div>

        <div class="rs-stat">
            <div class="rs-stat-icon">📤</div>
            <div class="rs-stat-label">Total Saldo Keluar</div>
            <div class="rs-stat-value">
                <?= rupiahPeminjam($totalKeluar) ?>
            </div>
        </div>

        <div class="rs-stat">
            <div class="rs-stat-icon">⏳</div>
            <div class="rs-stat-label">Top Up Menunggu</div>
            <div class="rs-stat-value">
                <?= $totalTopupMenunggu ?>
            </div>
        </div>

    </div>

    <!-- RIWAYAT TRANSAKSI -->
    <div class="rs-panel">

        <div class="rs-panel-header">
            <div>
                <h4>💳 Riwayat Transaksi Saldo</h4>
                <p>Daftar seluruh perubahan saldo akunmu.</p>
            </div>

            <span class="rs-count">
                <?= $totalTransaksi ?> Transaksi
            </span>
        </div>

        <div class="table-responsive">

            <table class="rs-table">

                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis Transaksi</th>
                        <th>Jumlah</th>
                        <th>Saldo Sebelum</th>
                        <th>Saldo Sesudah</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($daftarTransaksi)): ?>

                    <?php foreach ($daftarTransaksi as $r): ?>

                        <tr>

                            <td class="rs-date">
                                <?= !empty($r['dibuat_pada'])
                                    ? date('d-m-Y H:i', strtotime($r['dibuat_pada']))
                                    : '-' ?>
                            </td>

                            <td>
                                <span class="<?= classJenisTransaksiSaldo($r['jenis']) ?>">
                                    <?= peminjamEscape(labelJenisTransaksiSaldo($r['jenis'])) ?>
                                </span>
                            </td>

                            <td class="rs-amount">
                                <?= rupiahPeminjam($r['jumlah']) ?>
                            </td>

                            <td>
                                <?= rupiahPeminjam($r['saldo_sebelum']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= rupiahPeminjam($r['saldo_sesudah']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= peminjamEscape($r['keterangan'] ?? '-') ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="rs-empty">
                            <span class="rs-empty-icon">💰</span>
                            <strong>Belum Ada Transaksi Saldo</strong>
                            <p>Transaksi saldo akan muncul setelah ada aktivitas pada akunmu.</p>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- RIWAYAT TOP UP -->
    <div class="rs-panel">

        <div class="rs-panel-header">
            <div>
                <h4>📥 Riwayat Pengajuan Top Up</h4>
                <p>Pantau status permintaan penambahan saldo.</p>
            </div>

            <span class="rs-count">
                <?= $totalTopup ?> Pengajuan
            </span>
        </div>

        <div class="table-responsive">

            <table class="rs-table">

                <thead>
                    <tr>
                        <th>Tanggal Pengajuan</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Catatan Petugas</th>
                        <th>Tanggal Diproses</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($daftarTopup)): ?>

                    <?php foreach ($daftarTopup as $r): ?>

                        <tr>

                            <td class="rs-date">
                                <?= !empty($r['dibuat_pada'])
                                    ? date('d-m-Y H:i', strtotime($r['dibuat_pada']))
                                    : '-' ?>
                            </td>

                            <td class="rs-amount">
                                <?= rupiahPeminjam($r['nominal']) ?>
                            </td>

                            <td>
                                <?= peminjamEscape($r['metode']) ?>
                            </td>

                            <td>
                                <span class="rs-badge <?= classStatusTopup($r['status']) ?>">
                                    <?= peminjamEscape(ucfirst($r['status'])) ?>
                                </span>
                            </td>

                            <td>
                                <?= peminjamEscape($r['catatan'] ?? '-') ?>
                            </td>

                            <td>
                                <?= !empty($r['diproses_pada'])
                                    ? date('d-m-Y H:i', strtotime($r['diproses_pada']))
                                    : '-' ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="rs-empty">
                            <span class="rs-empty-icon">📭</span>
                            <strong>Belum Ada Pengajuan Top Up</strong>
                            <p>Pengajuan top up yang kamu buat akan muncul di sini.</p>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="rs-note">
            <strong>Informasi:</strong>
            Pengajuan top up yang masih menunggu harus diproses Petugas.
            Saldo baru bertambah setelah pengajuan disetujui.
        </div>

    </div>

</div>

<?php
$stmt->close();
$stmtTopup->close();

require_once __DIR__ . '/../includes/footer.php';
?>
