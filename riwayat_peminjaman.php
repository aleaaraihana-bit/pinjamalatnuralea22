
<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Riwayat Peminjaman';
$activeMenu = 'riwayat_peminjaman';

$sql = "SELECT
            p.id_peminjaman,
            p.tgl_pengajuan,
            p.tgl_pinjam,
            p.tgl_kembali_rencana,
            p.jumlah,
            p.status,
            p.catatan,
            b.kode_barang,
            b.nama_barang,
            k.nama_kategori,
            pg.tgl_kembali,
            pg.kondisi_kembali,
            pg.hari_terlambat,
            pg.denda
        FROM peminjaman p
        JOIN barang b ON p.id_barang = b.id_barang
        LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
        LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
        WHERE p.id_user = ?
        ORDER BY p.tgl_pengajuan DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idPeminjam);
$stmt->execute();
$result = $stmt->get_result();

$riwayat = [];
$total = 0;
$selesai = 0;
$berjalan = 0;

while ($row = $result->fetch_assoc()) {
    $riwayat[] = $row;
    $total++;

    if ($row['status'] === 'dikembalikan') {
        $selesai++;
    } elseif (in_array($row['status'], ['menunggu', 'disetujui'], true)) {
        $berjalan++;
    }
}
$stmt->close();

function labelRiwayatPinjam($status)
{
    $labels = [
        'menunggu' => 'Menunggu Persetujuan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'dikembalikan' => 'Selesai Dikembalikan'
    ];

    return $labels[$status] ?? ucfirst($status);
}

function warnaRiwayatPinjam($status)
{
    $warna = [
        'menunggu' => 'warning',
        'disetujui' => 'primary',
        'ditolak' => 'danger',
        'dikembalikan' => 'success'
    ];

    return $warna[$status] ?? 'secondary';
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.rh-wrap{padding:24px;color:#172B4D}
.rh-title{font-size:25px;font-weight:800;margin-bottom:5px}
.rh-sub{color:#718096;margin-bottom:22px}
.rh-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px;margin-bottom:22px}
.rh-card{background:#fff;border:1px solid #e8edf4;border-radius:15px;padding:18px;box-shadow:0 4px 15px #172b4d08}
.rh-card small{color:#718096}
.rh-number{font-size:27px;font-weight:800;margin-top:7px}
.rh-table-wrap{overflow-x:auto}
.rh-table{width:100%;border-collapse:collapse;min-width:850px}
.rh-table th,.rh-table td{padding:13px 12px;border-bottom:1px solid #edf0f5;text-align:left;font-size:13px}
.rh-table th{background:#f7f8fc;color:#52617a}
.rh-badge{display:inline-block;padding:6px 10px;border-radius:20px;font-size:11px;font-weight:700}
.rh-warning{background:#fff4d6;color:#946200}
.rh-primary{background:#e6efff;color:#2458a6}
.rh-danger{background:#ffe6e6;color:#b42318}
.rh-success{background:#e1f6e9;color:#187443}
.rh-secondary{background:#edf0f4;color:#52617a}
.rh-btn{display:inline-block;padding:8px 11px;border-radius:8px;background:#172B4D;color:white;text-decoration:none;font-size:12px}
.rh-empty{text-align:center;padding:35px;color:#718096}
@media(max-width:700px){.rh-stats{grid-template-columns:1fr}.rh-wrap{padding:15px}}
</style>

<div class="rh-wrap">
    <div class="rh-title">Riwayat Peminjaman</div>
    <div class="rh-sub">Catatan seluruh barang yang pernah kamu pinjam.</div>

    <div class="rh-stats">
        <div class="rh-card">
            <small>Total Peminjaman</small>
            <div class="rh-number"><?= $total ?></div>
        </div>
        <div class="rh-card">
            <small>Masih Berjalan / Menunggu</small>
            <div class="rh-number"><?= $berjalan ?></div>
        </div>
        <div class="rh-card">
            <small>Selesai Dikembalikan</small>
            <div class="rh-number"><?= $selesai ?></div>
        </div>
    </div>

    <div class="rh-card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:15px">
            <strong>Daftar Riwayat</strong>
            <a class="rh-btn" href="laporan_peminjaman.php">Cetak Laporan / PDF</a>
        </div>

        <div class="rh-table-wrap">
            <table class="rh-table">
                <thead>
                    <tr>
                        <th>No. Bukti</th>
                        <th>Barang</th>
                        <th>Tgl Pengajuan</th>
                        <th>Tgl Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Aktual Kembali</th>
                        <th>Status</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$riwayat): ?>
                    <tr><td colspan="8" class="rh-empty">Belum ada riwayat peminjaman.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td>#<?= (int)$r['id_peminjaman'] ?></td>
                            <td>
                                <strong><?= peminjamEscape($r['nama_barang']) ?></strong><br>
                                <small><?= peminjamEscape($r['kode_barang']) ?> · Qty <?= (int)$r['jumlah'] ?></small>
                            </td>
                            <td><?= $r['tgl_pengajuan'] ? date('d-m-Y H:i', strtotime($r['tgl_pengajuan'])) : '-' ?></td>
                            <td><?= $r['tgl_pinjam'] ? date('d-m-Y', strtotime($r['tgl_pinjam'])) : '-' ?></td>
                            <td><?= $r['tgl_kembali_rencana'] ? date('d-m-Y', strtotime($r['tgl_kembali_rencana'])) : '-' ?></td>
                            <td><?= $r['tgl_kembali'] ? date('d-m-Y', strtotime($r['tgl_kembali'])) : '-' ?></td>
                            <td>
                                <span class="rh-badge rh-<?= warnaRiwayatPinjam($r['status']) ?>">
                                    <?= peminjamEscape(labelRiwayatPinjam($r['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <a class="rh-btn" href="struk_peminjaman.php?id=<?= (int)$r['id_peminjaman'] ?>">Lihat Struk</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
