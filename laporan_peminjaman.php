
<?php
require_once __DIR__ . '/fungsi.php';

$sql = "SELECT
            p.id_peminjaman,
            p.tgl_pengajuan,
            p.tgl_pinjam,
            p.tgl_kembali_rencana,
            p.jumlah,
            p.status,
            b.kode_barang,
            b.nama_barang,
            pg.tgl_kembali,
            pg.kondisi_kembali,
            pg.hari_terlambat,
            pg.denda
        FROM peminjaman p
        JOIN barang b ON p.id_barang = b.id_barang
        LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
        WHERE p.id_user = ?
        ORDER BY p.tgl_pengajuan DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idPeminjam);
$stmt->execute();
$result = $stmt->get_result();

$laporan = [];
$totalDenda = 0;
$totalSelesai = 0;

while ($row = $result->fetch_assoc()) {
    $laporan[] = $row;
    $totalDenda += (float)($row['denda'] ?? 0);

    if ($row['status'] === 'dikembalikan') {
        $totalSelesai++;
    }
}
$stmt->close();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.lp-wrap{padding:24px;color:#172B4D}
.lp-paper{background:#fff;border:1px solid #e5eaf1;border-radius:15px;padding:25px}
.lp-title{text-align:center;margin-bottom:22px}
.lp-title h2{margin:0 0 6px}
.lp-muted{font-size:12px;color:#718096}
.lp-info{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:20px 0}
.lp-info div{padding:14px;background:#f7f8fc;border-radius:10px}
.lp-info small{display:block;color:#718096}
.lp-info strong{display:block;font-size:18px;margin-top:5px}
.lp-table-wrap{overflow-x:auto}
.lp-table{width:100%;border-collapse:collapse;min-width:850px}
.lp-table th,.lp-table td{padding:10px;border:1px solid #e5eaf1;text-align:left;font-size:12px}
.lp-table th{background:#f1f4f9}
.lp-actions{display:flex;gap:10px;margin-bottom:15px}
.lp-btn{border:0;border-radius:8px;padding:10px 15px;background:#172B4D;color:white;text-decoration:none;cursor:pointer}
@media(max-width:650px){.lp-wrap{padding:12px}.lp-info{grid-template-columns:1fr}}
@media print{
    @page{size:landscape;margin:12mm}
    body{background:white!important}
    .sidebar,.lp-actions,header,nav,footer{display:none!important}
    .main-area{margin:0!important;padding:0!important}
    .lp-wrap{padding:0!important}
    .lp-paper{border:0;box-shadow:none;padding:0}
    .lp-table{min-width:0}
}
</style>

<div class="lp-wrap">
    <div class="lp-actions">
        <button class="lp-btn" onclick="window.print()">Cetak / Simpan PDF</button>
        <a class="lp-btn" href="riwayat_peminjaman.php">Kembali</a>
    </div>

    <div class="lp-paper">
        <div class="lp-title">
            <h2>LAPORAN RIWAYAT PEMINJAMAN</h2>
            <div class="lp-muted">Sistem Informasi Peminjaman Alat - PinjamAlat</div>
            <div class="lp-muted">Tanggal cetak: <?= date('d-m-Y H:i') ?></div>
        </div>

        <div class="lp-info">
            <div>
                <small>Total Peminjaman</small>
                <strong><?= count($laporan) ?></strong>
            </div>
            <div>
                <small>Peminjaman Selesai</small>
                <strong><?= $totalSelesai ?></strong>
            </div>
            <div>
                <small>Total Denda Tercatat</small>
                <strong><?= rupiahPeminjam($totalDenda) ?></strong>
            </div>
        </div>

        <h3>Daftar Riwayat</h3>

        <div class="lp-table-wrap">
            <table class="lp-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>No. Bukti</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Tanggal Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Aktual Kembali</th>
                        <th>Kondisi Kembali</th>
                        <th>Terlambat</th>
                        <th>Denda</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$laporan): ?>
                    <tr>
                        <td colspan="12" style="text-align:center">Belum ada data peminjaman.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($laporan as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>PMJ-<?= str_pad((string)$r['id_peminjaman'], 5, '0', STR_PAD_LEFT) ?></td>
                            <td>
                                <?= peminjamEscape($r['nama_barang']) ?><br>
                                <small><?= peminjamEscape($r['kode_barang']) ?></small>
                            </td>
                            <td><?= (int)$r['jumlah'] ?></td>
                            <td><?= $r['tgl_pengajuan'] ? date('d-m-Y H:i', strtotime($r['tgl_pengajuan'])) : '-' ?></td>
                            <td><?= $r['tgl_pinjam'] ? date('d-m-Y', strtotime($r['tgl_pinjam'])) : '-' ?></td>
                            <td><?= $r['tgl_kembali_rencana'] ? date('d-m-Y', strtotime($r['tgl_kembali_rencana'])) : '-' ?></td>
                            <td><?= $r['tgl_kembali'] ? date('d-m-Y', strtotime($r['tgl_kembali'])) : '-' ?></td>
                            <td><?= peminjamEscape($r['kondisi_kembali'] ?: '-') ?></td>
                            <td><?= (int)($r['hari_terlambat'] ?? 0) ?> hari</td>
                            <td><?= rupiahPeminjam((float)($r['denda'] ?? 0)) ?></td>
                            <td><?= peminjamEscape(ucfirst($r['status'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p class="lp-muted" style="margin-top:18px">
            Laporan ini dibuat berdasarkan data peminjaman yang tercatat pada akun peminjam.
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
