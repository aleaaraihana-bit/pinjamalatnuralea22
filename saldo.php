
<?php
require_once __DIR__ . '/fungsi.php';

// =============================================
// AMBIL SALDO PEMINJAM
// =============================================

$saldo = saldoPeminjam($conn, $idPeminjam);

// =============================================
// AMBIL TRANSAKSI TERBARU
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
    LIMIT 5
");

$stmt->bind_param("i", $idPeminjam);
$stmt->execute();

$riwayat = $stmt->get_result();

$daftarRiwayat = [];

$totalMasuk = 0;
$totalKeluar = 0;

while ($r = $riwayat->fetch_assoc()) {

    $daftarRiwayat[] = $r;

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
// FUNGSI TAMPILAN
// =============================================

function classJenisSaldoSaya($jenis)
{
    $jenis = strtolower($jenis);

    if (
        strpos($jenis, 'masuk') !== false ||
        strpos($jenis, 'topup') !== false ||
        strpos($jenis, 'top_up') !== false
    ) {
        return 'sl-masuk';
    }

    return 'sl-keluar';
}

function labelJenisSaldoSaya($jenis)
{
    return ucwords(str_replace(
        ['_', '-'],
        ' ',
        $jenis
    ));
}

// =============================================
// HEADER
// =============================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<style>
.sl-page {
    min-height: 100vh;
    padding: 28px;
    background: #f4f6fb;
    color: #172b4d;
}

.sl-heading {
    margin-bottom: 24px;
}

.sl-heading h2 {
    margin: 0 0 7px;
    font-size: 25px;
    font-weight: 800;
}

.sl-heading p {
    margin: 0;
    color: #8993a5;
    font-size: 13px;
}

/* KARTU SALDO */
.sl-wallet {
    position: relative;
    overflow: hidden;
    padding: 28px;
    margin-bottom: 22px;
    border-radius: 20px;
    background: linear-gradient(120deg, #172b4d, #345d91);
    color: white;
    box-shadow: 0 10px 28px rgba(23,43,77,.16);
}

.sl-wallet::before {
    position: absolute;
    top: -75px;
    right: -45px;
    width: 220px;
    height: 220px;
    border: 35px solid rgba(255,255,255,.07);
    border-radius: 50%;
    content: "";
}

.sl-wallet::after {
    position: absolute;
    right: 105px;
    bottom: -130px;
    width: 210px;
    height: 210px;
    border: 28px solid rgba(255,255,255,.05);
    border-radius: 50%;
    content: "";
}

.sl-wallet-content {
    position: relative;
    z-index: 1;
}

.sl-wallet-label {
    display: flex;
    align-items: center;
    gap: 9px;
    color: rgba(255,255,255,.78);
    font-size: 13px;
    font-weight: 600;
}

.sl-wallet-icon {
    display: flex;
    width: 42px;
    height: 42px;
    align-items: center;
    justify-content: center;
    margin-bottom: 18px;
    border-radius: 12px;
    background: rgba(255,255,255,.15);
    font-size: 22px;
}

.sl-wallet-value {
    margin: 13px 0 22px;
    font-size: clamp(27px, 4vw, 38px);
    font-weight: 900;
    overflow-wrap: anywhere;
}

.sl-wallet-caption {
    color: rgba(255,255,255,.7);
    font-size: 11px;
}

.sl-wallet-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.sl-btn {
    display: inline-flex;
    min-height: 43px;
    align-items: center;
    justify-content: center;
    padding: 11px 17px;
    border: none;
    border-radius: 10px;
    background: #fff;
    color: #172b4d;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    transition: .2s;
}

.sl-btn:hover {
    background: #ede6fa;
    color: #172b4d;
}

.sl-btn-outline {
    border: 1px solid rgba(255,255,255,.5);
    background: transparent;
    color: white;
}

.sl-btn-outline:hover {
    background: rgba(255,255,255,.15);
    color: white;
}

/* INFORMASI */
.sl-info {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    padding: 17px 19px;
    margin-bottom: 22px;
    border: 1px solid #e4dafa;
    border-radius: 13px;
    background: #f1ecfb;
}

.sl-info-icon {
    font-size: 23px;
}

.sl-info strong {
    display: block;
    margin-bottom: 5px;
    font-size: 12px;
}

.sl-info p {
    margin: 0;
    color: #74688e;
    font-size: 11px;
    line-height: 1.7;
}

/* RINGKASAN */
.sl-summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.sl-stat {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 18px;
    border: 1px solid #e9edf5;
    border-radius: 15px;
    background: white;
    box-shadow: 0 5px 20px rgba(23,43,77,.04);
}

.sl-stat-icon {
    display: flex;
    width: 46px;
    height: 46px;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    background: #e2f7eb;
    font-size: 21px;
}

.sl-stat:nth-child(2) .sl-stat-icon {
    background: #ffe8e8;
}

.sl-stat-label {
    color: #8993a5;
    font-size: 11px;
    font-weight: 700;
}

.sl-stat-value {
    margin-top: 5px;
    color: #21945b;
    font-size: 19px;
    font-weight: 900;
    overflow-wrap: anywhere;
}

.sl-stat:nth-child(2) .sl-stat-value {
    color: #d34b4b;
}

/* PANEL */
.sl-panel {
    padding: 23px;
    border: 1px solid #e9edf5;
    border-radius: 17px;
    background: white;
    box-shadow: 0 5px 20px rgba(23,43,77,.04);
}

.sl-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 19px;
}

.sl-panel-header h4 {
    margin: 0 0 5px;
    font-size: 17px;
    font-weight: 800;
}

.sl-panel-header p {
    margin: 0;
    color: #8993a5;
    font-size: 12px;
}

.sl-link {
    color: #426da5;
    font-size: 11px;
    font-weight: 800;
    text-decoration: none;
    white-space: nowrap;
}

.sl-link:hover {
    color: #172b4d;
}

/* TABEL */
.sl-table {
    width: 100%;
    border-collapse: collapse;
}

.sl-table th {
    padding: 14px;
    background: #f5f6fb;
    color: #71809a;
    font-size: 11px;
    text-align: left;
    white-space: nowrap;
}

.sl-table td {
    padding: 15px 14px;
    border-bottom: 1px solid #edf0f5;
    color: #526078;
    font-size: 12px;
    vertical-align: middle;
}

.sl-table tr:last-child td {
    border-bottom: none;
}

.sl-date {
    color: #172b4d;
    font-weight: 700;
    white-space: nowrap;
}

.sl-amount {
    color: #172b4d;
    font-weight: 800;
    white-space: nowrap;
}

.sl-masuk,
.sl-keluar {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
}

.sl-masuk {
    background: #e2f7eb;
    color: #218653;
}

.sl-keluar {
    background: #ffe8e8;
    color: #c13d3d;
}

.sl-empty {
    padding: 40px 15px !important;
    text-align: center;
}

.sl-empty-icon {
    display: block;
    margin-bottom: 10px;
    font-size: 38px;
}

.sl-empty strong {
    display: block;
    color: #172b4d;
    font-size: 14px;
}

.sl-empty p {
    margin: 6px 0 0;
    color: #8993a5;
    font-size: 11px;
}

@media(max-width: 750px) {
    .sl-page {
        padding: 17px;
    }

    .sl-heading h2 {
        font-size: 22px;
    }

    .sl-wallet {
        padding: 23px;
    }

    .sl-panel {
        padding: 15px;
    }
}

@media(max-width: 480px) {
    .sl-summary {
        grid-template-columns: 1fr;
    }

    .sl-wallet-value {
        font-size: 27px;
    }

    .sl-panel-header {
        align-items: flex-start;
    }
}
</style>

<div class="sl-page">

    <!-- JUDUL -->
    <div class="sl-heading">
        <h2>Saldo Saya</h2>
        <p>Kelola saldo akun untuk membantu pembayaran denda peminjaman.</p>
    </div>

    <!-- KARTU SALDO -->
    <div class="sl-wallet">

        <div class="sl-wallet-content">

            <div class="sl-wallet-icon">💳</div>

            <div class="sl-wallet-label">
                Saldo Tersedia
            </div>

            <div class="sl-wallet-value">
                <?= rupiahPeminjam($saldo) ?>
            </div>

            <div class="sl-wallet-caption">
                Saldo akun Peminjam
            </div>

            <div class="sl-wallet-actions" style="margin-top:23px">

                <a href="topup_saldo.php" class="sl-btn">
                    ＋ Ajukan Top Up
                </a>

                <a href="riwayat_saldo.php" class="sl-btn sl-btn-outline">
                    Lihat Riwayat
                </a>

            </div>

        </div>

    </div>

    <!-- INFORMASI -->
    <div class="sl-info">
        <div class="sl-info-icon">💡</div>

        <div>
            <strong>Informasi Penggunaan Saldo</strong>

            <p>
                Saldo dapat digunakan untuk membayar denda keterlambatan
                pengembalian barang. Untuk menambah saldo, ajukan top up
                terlebih dahulu dan tunggu Petugas menyetujui pengajuanmu.
            </p>
        </div>
    </div>

    <!-- RINGKASAN TRANSAKSI -->
    <div class="sl-summary">

        <div class="sl-stat">

            <div class="sl-stat-icon">📥</div>

            <div>
                <div class="sl-stat-label">
                    Saldo Masuk (5 Transaksi Terbaru)
                </div>

                <div class="sl-stat-value">
                    <?= rupiahPeminjam($totalMasuk) ?>
                </div>
            </div>

        </div>

        <div class="sl-stat">

            <div class="sl-stat-icon">📤</div>

            <div>
                <div class="sl-stat-label">
                    Saldo Keluar (5 Transaksi Terbaru)
                </div>

                <div class="sl-stat-value">
                    <?= rupiahPeminjam($totalKeluar) ?>
                </div>
            </div>

        </div>

    </div>

    <!-- TRANSAKSI TERBARU -->
    <div class="sl-panel">

        <div class="sl-panel-header">

            <div>
                <h4>🧾 Transaksi Terbaru</h4>
                <p>Lima transaksi saldo terakhir pada akunmu.</p>
            </div>

            <a href="riwayat_saldo.php" class="sl-link">
                Lihat Semua →
            </a>

        </div>

        <div class="table-responsive">

            <table class="sl-table">

                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis Transaksi</th>
                        <th>Jumlah</th>
                        <th>Saldo Akhir</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($daftarRiwayat)): ?>

                    <?php foreach ($daftarRiwayat as $r): ?>

                        <tr>

                            <td class="sl-date">
                                <?= !empty($r['dibuat_pada'])
                                    ? date('d-m-Y H:i', strtotime($r['dibuat_pada']))
                                    : '-' ?>
                            </td>

                            <td>
                                <span class="<?= classJenisSaldoSaya($r['jenis']) ?>">
                                    <?= peminjamEscape(labelJenisSaldoSaya($r['jenis'])) ?>
                                </span>
                            </td>

                            <td class="sl-amount">
                                <?= rupiahPeminjam($r['jumlah']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= rupiahPeminjam($r['saldo_sesudah']) ?>
                                </strong>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="sl-empty">

                            <span class="sl-empty-icon">💰</span>

                            <strong>Belum Ada Transaksi Saldo</strong>

                            <p>
                                Transaksi saldo akan muncul setelah ada aktivitas pada akunmu.
                            </p>

                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php
$stmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
