<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Riwayat Peminjaman';
$activeMenu = 'riwayat';

$cari = trim($_GET['cari'] ?? '');

$sql = "
    SELECT p.*, u.nama_lengkap, b.nama_barang, b.kode_barang,
           k.tgl_kembali, k.kondisi_kembali, k.hari_terlambat, k.denda
    FROM peminjaman p
    JOIN users u ON p.id_user=u.id_user
    JOIN barang b ON p.id_barang=b.id_barang
    LEFT JOIN pengembalian k ON p.id_peminjaman=k.id_peminjaman
    WHERE p.status IN ('dikembalikan','ditolak')
";

$params = [];
$types = '';

if ($cari !== '') {
    $sql .= " AND (u.nama_lengkap LIKE ? OR b.nama_barang LIKE ? OR b.kode_barang LIKE ?)";
    $like = "%{$cari}%";
    $params = [$like, $like, $like];
    $types = 'sss';
}

$sql .= " ORDER BY p.tgl_pengajuan DESC";

$stmt = petugasQuery($conn, $sql, $params, $types);
$data = $stmt ? $stmt->get_result() : false;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.rw-wrap{padding:24px}
.rw-title{font-size:25px;font-weight:800;color:#172B4D;margin-bottom:20px}
.rw-card{background:#fff;border:1px solid #e8eaf0;border-radius:16px;padding:20px}
.rw-filter{display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap}
.rw-filter input{padding:11px;border:1px solid #dce1ea;border-radius:9px;min-width:240px}
.rw-btn{background:#172B4D;color:white;padding:10px 14px;border:0;border-radius:9px;text-decoration:none;cursor:pointer}
.rw-table{width:100%;border-collapse:collapse;min-width:850px}
.rw-table th,.rw-table td{padding:12px;border-bottom:1px solid #edf0f5;text-align:left;font-size:13px}
.rw-table th{background:#f7f8fc}
.rw-table-wrap{overflow-x:auto}
@media(max-width:600px){.rw-wrap{padding:14px}}
</style>

<div class="rw-wrap">
    <div class="rw-title">Riwayat Peminjaman dan Pengembalian</div>

    <div class="rw-card">
        <form method="GET" class="rw-filter">
            <input type="text" name="cari" placeholder="Cari peminjam atau barang..."
                   value="<?= e($cari) ?>">
            <button class="rw-btn">Cari</button>
            <a class="rw-btn" href="riwayat.php">Reset</a>
        </form>

        <div class="rw-table-wrap">
            <table class="rw-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                        <th>Tanggal Kembali</th>
                        <th>Kondisi</th>
                        <th>Denda</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($data && $data->num_rows): $no=1; ?>
                    <?php while ($r=$data->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($r['nama_lengkap']) ?></td>
                            <td><?= e($r['nama_barang']) ?></td>
                            <td><?= (int)$r['jumlah'] ?></td>
                            <td><?= e($r['tgl_pengajuan']) ?></td>
                            <td><?= e(ucfirst($r['status'])) ?></td>
                            <td><?= e($r['tgl_kembali'] ?? '-') ?></td>
                            <td><?= e($r['kondisi_kembali'] ?? '-') ?></td>
                            <td><?= formatRupiahPetugas($r['denda'] ?? 0) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="9">Belum ada riwayat peminjaman.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($stmt) $stmt->close(); ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>