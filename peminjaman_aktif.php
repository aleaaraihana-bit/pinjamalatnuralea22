<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Peminjaman Aktif';
$activeMenu = 'peminjaman_aktif';

$data = $conn->query("
    SELECT p.*, u.nama_lengkap, b.nama_barang, b.kode_barang
    FROM peminjaman p
    JOIN users u ON p.id_user=u.id_user
    JOIN barang b ON p.id_barang=b.id_barang
    WHERE p.status='disetujui'
    ORDER BY p.tgl_kembali_rencana ASC
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.pa-wrap{padding:24px}
.pa-title{font-size:25px;font-weight:800;color:#172B4D;margin-bottom:20px}
.pa-card{background:#fff;border:1px solid #e8eaf0;border-radius:16px;padding:20px;overflow-x:auto}
.pa-table{width:100%;border-collapse:collapse;min-width:800px}
.pa-table th,.pa-table td{padding:12px;border-bottom:1px solid #edf0f5;text-align:left;font-size:13px}
.pa-table th{background:#f7f8fc}
.pa-badge{display:inline-block;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:700}
.pa-aman{background:#dcfce7;color:#166534}
.pa-telat{background:#fee2e2;color:#991b1b}
@media(max-width:600px){.pa-wrap{padding:14px}}
</style>

<div class="pa-wrap">
    <div class="pa-title">Peminjaman Aktif</div>

    <div class="pa-card">
        <table class="pa-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Peminjam</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Tanggal Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($data && $data->num_rows): $no=1; ?>
                <?php while ($p=$data->fetch_assoc()):
                    $terlambat = $p['tgl_kembali_rencana'] < date('Y-m-d');
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= e($p['nama_lengkap']) ?></td>
                        <td>
                            <?= e($p['nama_barang']) ?><br>
                            <small><?= e($p['kode_barang']) ?></small>
                        </td>
                        <td><?= (int)$p['jumlah'] ?></td>
                        <td><?= e($p['tgl_pinjam']) ?></td>
                        <td><?= e($p['tgl_kembali_rencana']) ?></td>
                        <td>
                            <?php if ($terlambat): ?>
                                <span class="pa-badge pa-telat">Terlambat</span>
                            <?php else: ?>
                                <span class="pa-badge pa-aman">Belum Terlambat</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">Belum ada peminjaman aktif.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>