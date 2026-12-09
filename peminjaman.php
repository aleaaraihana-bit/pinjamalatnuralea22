
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();
require_once __DIR__ . '/../config/koneksi.php';

$cari = trim($_GET['cari'] ?? '');
$status = trim($_GET['status'] ?? '');
$tanggalMulai = trim($_GET['mulai'] ?? '');
$tanggalAkhir = trim($_GET['akhir'] ?? '');

$statusValid = ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'];

$where = [];
$params = [];
$types = '';

if ($cari !== '') {
    $where[] = "(u.nama_lengkap LIKE ? OR b.nama_barang LIKE ? OR b.kode_barang LIKE ?)";
    $keyword = "%{$cari}%";
    array_push($params, $keyword, $keyword, $keyword);
    $types .= 'sss';
}

if (in_array($status, $statusValid, true)) {
    $where[] = "p.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($tanggalMulai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) {
    $where[] = "DATE(p.tgl_pengajuan) >= ?";
    $params[] = $tanggalMulai;
    $types .= 's';
}

if ($tanggalAkhir !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir)) {
    $where[] = "DATE(p.tgl_pengajuan) <= ?";
    $params[] = $tanggalAkhir;
    $types .= 's';
}

$sql = "SELECT
            p.*,
            u.nama_lengkap AS nama_peminjam,
            u.username,
            b.nama_barang,
            b.kode_barang,
            pet.nama_lengkap AS nama_petugas
        FROM peminjaman p
        INNER JOIN users u ON p.id_user = u.id_user
        INNER JOIN barang b ON p.id_barang = b.id_barang
        LEFT JOIN users pet ON p.id_petugas = pet.id_user";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY p.tgl_pengajuan DESC, p.id_peminjaman DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($params) {
    $bind = [$types];
    foreach ($params as $key => $value) {
        $bind[] = &$params[$key];
    }
    call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt], $bind));
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$statQuery = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        SUM(status='menunggu') AS menunggu,
        SUM(status='disetujui') AS disetujui,
        SUM(status='ditolak') AS ditolak,
        SUM(status='dikembalikan') AS dikembalikan
    FROM peminjaman
");
$stat = mysqli_fetch_assoc($statQuery);

$judulHalaman = 'Data Peminjaman';
$deskripsiHalaman = 'Pantau seluruh pengajuan peminjaman alat dan barang.';
$activeMenu = 'peminjaman';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.pm-stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:20px}
.pm-stat{background:#fff;border:1px solid #e9edf3;border-radius:15px;padding:16px}
.pm-stat span{display:block;color:#8792a5;font-size:10px;margin-bottom:8px}
.pm-stat strong{font-size:23px;color:#172b4d}
.pm-icon{width:35px;height:35px;border-radius:10px;display:grid;place-items:center;margin-bottom:10px}
.pm-toolbar{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:17px}
.pm-filter{display:flex;gap:8px;flex-wrap:wrap}
.pm-filter input,.pm-filter select{padding:10px 11px;border:1px solid #e3e8f0;border-radius:9px;font-family:inherit;font-size:11px;background:#fff;outline:none}
.pm-btn{padding:10px 13px;border:0;border-radius:9px;background:#172b4d;color:#fff;font-size:11px;font-weight:700;text-decoration:none;cursor:pointer}
.pm-btn.light{background:#edf0f5;color:#64748b}
.pm-table-wrap{background:#fff;border:1px solid #e9edf3;border-radius:16px;padding:18px;overflow-x:auto}
.pm-table{width:100%;min-width:1050px;border-collapse:collapse}
.pm-table th{background:#f8f9fc;color:#8792a5;text-align:left;font-size:10px;padding:13px}
.pm-table td{padding:13px;border-bottom:1px solid #edf0f5;font-size:11px;color:#34435a}
.pm-table tr:hover{background:#fafbfe}
.pm-badge{display:inline-block;padding:6px 9px;border-radius:8px;font-size:10px;font-weight:800;white-space:nowrap}
.pm-menunggu{background:#fff5d9;color:#94702b}
.pm-disetujui{background:#e4f5ec;color:#278a68}
.pm-ditolak{background:#fdebec;color:#c34e5a}
.pm-dikembalikan{background:#ede6fa;color:#765eb0}
.pm-empty{text-align:center;padding:35px!important;color:#8792a5!important}
@media(max-width:1000px){.pm-stats{grid-template-columns:repeat(3,1fr)}}
@media(max-width:600px){.pm-stats{grid-template-columns:repeat(2,1fr)}}
</style>

<section class="pm-stats">
    <?php
    $kartu = [
        ['Total Pengajuan', 'total', 'fa-clipboard-list', '#ede6fa', '#8971c5'],
        ['Menunggu', 'menunggu', 'fa-clock', '#fff5d9', '#b28a36'],
        ['Disetujui', 'disetujui', 'fa-circle-check', '#e4f5ec', '#278a68'],
        ['Ditolak', 'ditolak', 'fa-circle-xmark', '#fdebec', '#c34e5a'],
        ['Dikembalikan', 'dikembalikan', 'fa-box', '#e5effd', '#4d79b9']
    ];
    foreach ($kartu as $k):
    ?>
    <div class="pm-stat">
        <div class="pm-icon" style="background:<?= $k[3] ?>;color:<?= $k[4] ?>">
            <i class="fa-solid <?= $k[2] ?>"></i>
        </div>
        <span><?= e($k[0]) ?></span>
        <strong><?= number_format((int)$stat[$k[1]]) ?></strong>
    </div>
    <?php endforeach; ?>
</section>

<form method="GET" class="pm-toolbar">
    <div class="pm-filter">
        <input type="text" name="cari" placeholder="Cari peminjam atau barang..." value="<?= e($cari) ?>">

        <select name="status">
            <option value="">Semua Status</option>
            <?php foreach ($statusValid as $s): ?>
                <option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>

        <input type="date" name="mulai" value="<?= e($tanggalMulai) ?>" title="Tanggal mulai">
        <input type="date" name="akhir" value="<?= e($tanggalAkhir) ?>" title="Tanggal akhir">

        <button class="pm-btn" type="submit"><i class="fa-solid fa-search"></i> Filter</button>
        <a class="pm-btn light" href="peminjaman.php">Reset</a>
    </div>
</form>

<section class="pm-table-wrap">
    <h3 style="font-size:15px;color:#172b4d;margin-bottom:16px">Seluruh Data Peminjaman</h3>

    <table class="pm-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Peminjam</th>
                <th>Barang</th>
                <th>Jumlah</th>
                <th>Tanggal Pengajuan</th>
                <th>Tanggal Pinjam</th>
                <th>Rencana Kembali</th>
                <th>Petugas</th>
                <th>Status</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
        <?php if (mysqli_num_rows($result)>0): ?>
            <?php $no=1; while ($row=mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <strong><?= e($row['nama_peminjam']) ?></strong>
                        <div style="color:#8792a5;font-size:10px">@<?= e($row['username']) ?></div>
                    </td>
                    <td>
                        <strong><?= e($row['nama_barang']) ?></strong>
                        <div style="color:#8792a5;font-size:10px"><?= e($row['kode_barang']) ?></div>
                    </td>
                    <td><?= number_format((int)$row['jumlah']) ?></td>
                    <td><?= e(date('d-m-Y H:i', strtotime($row['tgl_pengajuan']))) ?></td>
                    <td><?= e(date('d-m-Y', strtotime($row['tgl_pinjam']))) ?></td>
                    <td><?= e(date('d-m-Y', strtotime($row['tgl_kembali_rencana']))) ?></td>
                    <td><?= e($row['nama_petugas'] ?? 'Belum ditentukan') ?></td>
                    <td><span class="pm-badge pm-<?= e($row['status']) ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                    <td><?= e($row['catatan'] ?: '-') ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="10" class="pm-empty">Belum ada data peminjaman yang cocok.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</section>

<?php
mysqli_stmt_close($stmt);
require_once __DIR__ . '/../includes/footer.php';
?>
