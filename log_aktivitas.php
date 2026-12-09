
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();
require_once __DIR__ . '/../config/koneksi.php';

$cari = trim($_GET['cari'] ?? '');
$mulai = trim($_GET['mulai'] ?? '');
$akhir = trim($_GET['akhir'] ?? '');

$where = [];
$params = [];
$types = '';

if ($cari !== '') {
    $where[] = "(u.nama_lengkap LIKE ? OR l.aktivitas LIKE ? OR l.keterangan LIKE ?)";
    $keyword = "%{$cari}%";
    array_push($params, $keyword, $keyword, $keyword);
    $types .= 'sss';
}

if ($mulai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $mulai)) {
    $where[] = "DATE(l.waktu) >= ?";
    $params[] = $mulai;
    $types .= 's';
}

if ($akhir !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $akhir)) {
    $where[] = "DATE(l.waktu) <= ?";
    $params[] = $akhir;
    $types .= 's';
}

$sql = "SELECT
            l.id_log,
            l.id_user,
            l.aktivitas,
            l.keterangan,
            l.waktu,
            u.nama_lengkap,
            u.username,
            u.role
        FROM log_aktivitas l
        LEFT JOIN users u ON l.id_user=u.id_user";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY l.waktu DESC, l.id_log DESC";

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

$stat = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        COUNT(DISTINCT id_user) AS pengguna,
        COUNT(DISTINCT DATE(waktu)) AS hari_aktif
    FROM log_aktivitas
");
$statistik = mysqli_fetch_assoc($stat);

$judulHalaman = 'Log Aktivitas';
$deskripsiHalaman = 'Pantau catatan aktivitas seluruh pengguna sistem.';
$activeMenu = 'log_aktivitas';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.log-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin-bottom:20px}
.log-stat{background:#fff;border:1px solid #e9edf3;border-radius:15px;padding:18px}
.log-stat .ico{width:39px;height:39px;border-radius:11px;display:grid;place-items:center;margin-bottom:11px}
.log-stat span{display:block;font-size:10px;color:#8792a5;margin-bottom:6px}
.log-stat strong{font-size:24px;color:#172b4d}
.log-filter{display:flex;gap:9px;flex-wrap:wrap;margin-bottom:17px}
.log-filter input{padding:11px;border:1px solid #e3e8f0;border-radius:9px;font-family:inherit;font-size:11px}
.log-btn{padding:11px 14px;border:0;border-radius:9px;background:#172b4d;color:white;font-size:11px;font-weight:700;text-decoration:none;cursor:pointer}
.log-btn.light{background:#edf0f5;color:#64748b}
.log-table-wrap{background:#fff;border:1px solid #e9edf3;border-radius:16px;padding:19px;overflow-x:auto}
.log-table{width:100%;min-width:750px;border-collapse:collapse}
.log-table th{background:#f8f9fc;color:#8792a5;text-align:left;font-size:10px;padding:13px}
.log-table td{padding:14px 13px;border-bottom:1px solid #edf0f5;font-size:11px;color:#34435a;vertical-align:top}
.log-table tr:hover{background:#fafbfe}
.log-activity{font-weight:800;color:#172b4d}
.log-user{font-weight:700;color:#34435a}
.log-role{display:inline-block;margin-top:5px;padding:5px 8px;border-radius:7px;background:#ede6fa;color:#765eb0;font-size:9px;font-weight:800}
.log-empty{text-align:center;padding:35px!important;color:#8792a5!important}
@media(max-width:700px){.log-stats{grid-template-columns:1fr}}
</style>

<section class="log-stats">
    <div class="log-stat">
        <div class="ico" style="background:#ede6fa;color:#8971c5"><i class="fa-solid fa-clock-rotate-left"></i></div>
        <span>Total Catatan Aktivitas</span>
        <strong><?= number_format((int)$statistik['total']) ?></strong>
    </div>

    <div class="log-stat">
        <div class="ico" style="background:#e5effd;color:#4d79b9"><i class="fa-solid fa-users"></i></div>
        <span>Pengguna Tercatat</span>
        <strong><?= number_format((int)$statistik['pengguna']) ?></strong>
    </div>

    <div class="log-stat">
        <div class="ico" style="background:#fff5d9;color:#b28a36"><i class="fa-solid fa-calendar-days"></i></div>
        <span>Hari dengan Aktivitas</span>
        <strong><?= number_format((int)$statistik['hari_aktif']) ?></strong>
    </div>
</section>

<form method="GET" class="log-filter">
    <input type="text" name="cari" placeholder="Cari pengguna atau aktivitas..." value="<?= e($cari) ?>">
    <input type="date" name="mulai" value="<?= e($mulai) ?>" title="Tanggal mulai">
    <input type="date" name="akhir" value="<?= e($akhir) ?>" title="Tanggal akhir">

    <button type="submit" class="log-btn">
        <i class="fa-solid fa-search"></i> Cari
    </button>

    <a href="log_aktivitas.php" class="log-btn light">
        <i class="fa-solid fa-rotate-left"></i> Reset
    </a>
</form>

<section class="log-table-wrap">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:16px">
        <h3 style="font-size:15px;color:#172b4d">
            <i class="fa-solid fa-list"></i> Riwayat Aktivitas
        </h3>
        <span style="font-size:10px;color:#8792a5">
            <?= number_format(mysqli_num_rows($result)) ?> catatan
        </span>
    </div>

    <table class="log-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Pengguna</th>
                <th>Aktivitas</th>
                <th>Keterangan</th>
                <th>Waktu</th>
            </tr>
        </thead>

        <tbody>
        <?php if (mysqli_num_rows($result)>0): ?>
            <?php $no=1; while ($row=mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++ ?></td>

                    <td>
                        <div class="log-user">
                            <?= e($row['nama_lengkap'] ?? 'Pengguna tidak ditemukan') ?>
                        </div>

                        <?php if ($row['username']): ?>
                            <div style="font-size:10px;color:#8792a5;margin-top:4px">
                                @<?= e($row['username']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($row['role']): ?>
                            <span class="log-role"><?= e(ucfirst($row['role'])) ?></span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <span class="log-activity"><?= e($row['aktivitas']) ?></span>
                    </td>

                    <td><?= nl2br(e($row['keterangan'] ?? '-')) ?></td>

                    <td style="white-space:nowrap">
                        <?= e(date('d-m-Y',strtotime($row['waktu']))) ?>
                        <div style="font-size:10px;color:#8792a5;margin-top:4px">
                            <?= e(date('H:i:s',strtotime($row['waktu']))) ?>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" class="log-empty">
                    <i class="fa-solid fa-clock-rotate-left" style="font-size:28px;display:block;margin-bottom:10px"></i>
                    Belum ada catatan aktivitas yang cocok.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</section>

<?php
mysqli_stmt_close($stmt);
require_once __DIR__ . '/../includes/footer.php';
?>
