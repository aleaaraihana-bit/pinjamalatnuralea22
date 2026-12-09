
<?php
require_once __DIR__ . '/fungsi.php';

$tanggalAwal = trim($_GET['tanggal_awal'] ?? '');
$tanggalAkhir = trim($_GET['tanggal_akhir'] ?? '');

function validTanggalRiwayat($tanggal)
{
    if ($tanggal === '') return true;
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    return $d && $d->format('Y-m-d') === $tanggal;
}

if (!validTanggalRiwayat($tanggalAwal) || !validTanggalRiwayat($tanggalAkhir)) {
    $tanggalAwal = '';
    $tanggalAkhir = '';
}

if ($tanggalAwal && $tanggalAkhir && $tanggalAwal > $tanggalAkhir) {
    [$tanggalAwal, $tanggalAkhir] = [$tanggalAkhir, $tanggalAwal];
}

$sql = "SELECT p.*, b.nama_barang, b.kode_barang, b.barcode,
               pg.tgl_kembali AS tanggal_kembali_aktual,
               pg.kondisi_kembali, pg.hari_terlambat, pg.denda
        FROM peminjaman p
        JOIN barang b ON b.id_barang = p.id_barang
        LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
        WHERE p.id_user = ?";

if ($tanggalAwal !== '') {
    $sql .= " AND DATE(COALESCE(p.tgl_pinjam,p.tgl_pengajuan)) >= ?";
}
if ($tanggalAkhir !== '') {
    $sql .= " AND DATE(COALESCE(p.tgl_pinjam,p.tgl_pengajuan)) <= ?";
}
$sql .= " ORDER BY p.id_peminjaman DESC";

$stmt = $conn->prepare($sql);

if ($tanggalAwal && $tanggalAkhir) {
    $stmt->bind_param("iss", $idPeminjam, $tanggalAwal, $tanggalAkhir);
} elseif ($tanggalAwal) {
    $stmt->bind_param("is", $idPeminjam, $tanggalAwal);
} elseif ($tanggalAkhir) {
    $stmt->bind_param("is", $idPeminjam, $tanggalAkhir);
} else {
    $stmt->bind_param("i", $idPeminjam);
}

$stmt->execute();
$result = $stmt->get_result();

$daftarPeminjaman = [];
$totalMenunggu = $totalDisetujui = $totalSelesai = $totalDitolak = 0;
$totalUnit = $totalHari = 0;

while ($r = $result->fetch_assoc()) {
    $daftarPeminjaman[] = $r;
    $totalUnit += (int)$r['jumlah'];

    switch ($r['status']) {
        case 'menunggu': $totalMenunggu++; break;
        case 'disetujui': $totalDisetujui++; break;
        case 'dikembalikan': $totalSelesai++; break;
        case 'ditolak': $totalDitolak++; break;
    }

    if (!empty($r['tgl_pinjam'])) {
        $mulai = new DateTime($r['tgl_pinjam']);
        $akhir = !empty($r['tanggal_kembali_aktual'])
            ? new DateTime($r['tanggal_kembali_aktual'])
            : ($r['status'] === 'disetujui' ? new DateTime(date('Y-m-d')) : null);

        if ($akhir) {
            $totalHari += (int)$mulai->diff($akhir)->days;
        }
    }
}

$totalPeminjaman = count($daftarPeminjaman);

function statusPeminjamanClass($status)
{
    switch (strtolower($status)) {
        case 'menunggu': return 'menunggu';
        case 'disetujui': return 'disetujui';
        case 'ditolak': return 'ditolak';
        case 'dikembalikan': return 'selesai';
        default: return 'default';
    }
}

function statusPeminjamanLabel($status)
{
    return ucfirst($status);
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.ps-page{padding:25px;background:#f4f6fb;color:#172b4d;min-height:100vh}
.ps-title{margin-bottom:22px}
.ps-title h2{font-size:25px;font-weight:800;margin:0 0 6px}
.ps-title p{color:#8993a5;margin:0;font-size:13px}
.ps-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:13px;margin-bottom:20px}
.ps-card,.ps-panel{background:white;border:1px solid #e8edf5;border-radius:14px;padding:18px;box-shadow:0 4px 15px #172b4d08}
.ps-card small{color:#8993a5;font-weight:700}
.ps-card strong{display:block;font-size:25px;margin-top:7px}
.ps-panel{margin-bottom:20px}
.ps-panel h4{margin:0 0 6px;font-size:17px}
.ps-muted{color:#8993a5;font-size:12px;margin-bottom:15px}
.ps-filter{display:flex;gap:10px;flex-wrap:wrap;align-items:end}
.ps-filter label{display:block;font-size:12px;margin-bottom:6px;font-weight:700}
.ps-filter input{padding:10px;border:1px solid #dce3ee;border-radius:8px}
.ps-btn{display:inline-block;padding:10px 14px;border:0;border-radius:8px;background:#172b4d;color:white;text-decoration:none;font-weight:700;font-size:12px;cursor:pointer}
.ps-btn.green{background:#218653}
.ps-btn.gray{background:#e9edf4;color:#34445e}
.ps-table{width:100%;border-collapse:collapse;min-width:950px}
.ps-table th{background:#f4f6fa;color:#64748b;padding:13px;text-align:left;font-size:11px}
.ps-table td{padding:13px;border-bottom:1px solid #edf0f5;font-size:12px;color:#526078}
.ps-table td strong{color:#172b4d}
.ps-badge{padding:6px 10px;border-radius:20px;font-size:10px;font-weight:800;white-space:nowrap}
.ps-badge.menunggu{background:#fff1d9;color:#a66b00}
.ps-badge.disetujui{background:#e3f1ff;color:#2875d5}
.ps-badge.ditolak{background:#ffe8e8;color:#c13d3d}
.ps-badge.selesai{background:#e2f7eb;color:#218653}
.ps-badge.default{background:#edf0f5;color:#64748b}
.ps-receipt{display:inline-block;padding:8px 11px;background:#172b4d;color:white;text-decoration:none;border-radius:7px;font-size:11px;font-weight:700}
.ps-empty{text-align:center;padding:35px!important}
@media(max-width:900px){.ps-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){.ps-page{padding:13px}.ps-grid{grid-template-columns:repeat(2,1fr)}}
@media print{.sidebar,.ps-filter,.ps-actions,header,nav,footer{display:none!important}.ps-page{padding:0;background:white}}
</style>

<div class="ps-page">
    <div class="ps-title">
        <h2>Peminjaman Saya</h2>
        <p>Riwayat peminjaman, tanggal pengembalian, dan bukti peminjaman.</p>
    </div>

    <?php tampilkanFlashPeminjam(); ?>

    <div class="ps-grid">
        <div class="ps-card"><small>Total Peminjaman</small><strong><?= $totalPeminjaman ?></strong></div>
        <div class="ps-card"><small>Menunggu</small><strong><?= $totalMenunggu ?></strong></div>
        <div class="ps-card"><small>Masih Dipinjam</small><strong><?= $totalDisetujui ?></strong></div>
        <div class="ps-card"><small>Dikembalikan</small><strong><?= $totalSelesai ?></strong></div>
        <div class="ps-card"><small>Ditolak</small><strong><?= $totalDitolak ?></strong></div>
    </div>

    <div class="ps-panel">
        <h4>Filter dan Laporan</h4>
        <p class="ps-muted">Pilih periode riwayat peminjaman.</p>

        <form method="GET" class="ps-filter">
            <div>
                <label>Dari tanggal</label>
                <input type="date" name="tanggal_awal" value="<?= peminjamEscape($tanggalAwal) ?>">
            </div>
            <div>
                <label>Sampai tanggal</label>
                <input type="date" name="tanggal_akhir" value="<?= peminjamEscape($tanggalAkhir) ?>">
            </div>
            <button class="ps-btn" type="submit">Tampilkan</button>
            <a href="peminjaman_saya.php" class="ps-btn gray">Reset</a>
            <a class="ps-btn green"
               href="/pinjamalat/peminjam/laporan_peminjaman.php?<?= http_build_query(['tanggal_awal'=>$tanggalAwal,'tanggal_akhir'=>$tanggalAkhir]) ?>"
               target="_blank">Cetak Laporan</a>
        </form>
    </div>

    <div class="ps-panel">
        <h4>Ringkasan Periode</h4>
        <p class="ps-muted">
            <?= $tanggalAwal ? date('d-m-Y',strtotime($tanggalAwal)) : 'Semua tanggal' ?>
            sampai <?= $tanggalAkhir ? date('d-m-Y',strtotime($tanggalAkhir)) : 'sekarang' ?>
        </p>
        <div class="ps-grid" style="grid-template-columns:repeat(3,1fr)">
            <div class="ps-card"><small>Total Transaksi</small><strong><?= $totalPeminjaman ?></strong></div>
            <div class="ps-card"><small>Total Unit</small><strong><?= $totalUnit ?></strong></div>
            <div class="ps-card"><small>Akumulasi Hari Pinjam</small><strong><?= $totalHari ?></strong></div>
        </div>
    </div>

    <div class="ps-panel">
        <h4>Daftar Riwayat Peminjaman</h4>
        <p class="ps-muted">Tekan tombol Struk untuk membuka bukti peminjaman.</p>

        <div style="overflow-x:auto">
            <table class="ps-table">
                <thead>
                    <tr>
                        <th>No.</th><th>Barang</th><th>Jumlah</th>
                        <th>Tanggal Pinjam</th><th>Rencana Kembali</th>
                        <th>Aktual Kembali</th><th>Lama Pinjam</th>
                        <th>Status</th><th>Struk</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($daftarPeminjaman): ?>
                    <?php foreach ($daftarPeminjaman as $i=>$r): ?>
                        <?php
                        $lama = '-';
                        if (!empty($r['tgl_pinjam'])) {
                            $awal = new DateTime($r['tgl_pinjam']);
                            $akhir = !empty($r['tanggal_kembali_aktual'])
                                ? new DateTime($r['tanggal_kembali_aktual'])
                                : ($r['status']==='disetujui' ? new DateTime(date('Y-m-d')) : null);
                            if ($akhir) $lama = $awal->diff($akhir)->days . ' hari';
                        }
                        ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td>
                                <strong><?= peminjamEscape($r['nama_barang']) ?></strong><br>
                                Kode: <?= peminjamEscape($r['kode_barang']) ?><br>
                                Barcode: <?= peminjamEscape($r['barcode'] ?: '-') ?>
                            </td>
                            <td><?= (int)$r['jumlah'] ?> unit</td>
                            <td><?= $r['tgl_pinjam'] ? date('d-m-Y',strtotime($r['tgl_pinjam'])) : '-' ?></td>
                            <td><?= $r['tgl_kembali_rencana'] ? date('d-m-Y',strtotime($r['tgl_kembali_rencana'])) : '-' ?></td>
                            <td><?= $r['tanggal_kembali_aktual'] ? date('d-m-Y',strtotime($r['tanggal_kembali_aktual'])) : '-' ?></td>
                            <td><?= peminjamEscape($lama) ?></td>
                            <td><span class="ps-badge <?= statusPeminjamanClass($r['status']) ?>"><?= peminjamEscape(statusPeminjamanLabel($r['status'])) ?></span></td>
                            <td>
                                <a class="ps-receipt"
                                   href="/pinjamalat/peminjam/struk_peminjaman.php?id=<?= (int)$r['id_peminjaman'] ?>"
                                   target="_blank">🧾 Struk</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="ps-empty">Belum ada data peminjaman pada periode ini.</td></tr>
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
