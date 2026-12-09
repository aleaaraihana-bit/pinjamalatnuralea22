
<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Pengajuan Peminjaman';
$activeMenu = 'pengajuan';

$status = trim($_GET['status'] ?? '');
$kata = trim($_GET['cari'] ?? '');

$allowedStatus = ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'];

$sql = "
    SELECT
        p.*,
        u.nama_lengkap,
        u.username,
        b.nama_barang,
        b.kode_barang,
        b.stok,
        (
            SELECT COUNT(*)
            FROM peminjaman pa
            WHERE pa.id_user = p.id_user
              AND pa.status = 'disetujui'
        ) AS pinjaman_disetujui
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    WHERE 1=1
";

$params = [];
$types = '';

if (in_array($status, $allowedStatus, true)) {
    $sql .= " AND p.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($kata !== '') {
    $sql .= "
        AND (
            u.nama_lengkap LIKE ?
            OR u.username LIKE ?
            OR b.nama_barang LIKE ?
            OR b.kode_barang LIKE ?
        )
    ";

    $like = "%{$kata}%";
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

$sql .= " ORDER BY
    CASE WHEN p.status = 'menunggu' THEN 0 ELSE 1 END,
    p.tgl_pengajuan DESC
";

$stmt = petugasQuery($conn, $sql, $params, $types);
$data = $stmt ? $stmt->get_result() : false;

$pesanHalaman = $_GET['pesan'] ?? '';
$jenisHalaman = $_GET['jenis'] ?? 'success';

$daftarPesan = [
    'disetujui' => 'Pengajuan berhasil disetujui.',
    'ditolak' => 'Pengajuan berhasil ditolak.',
    'kuota' => 'Pengajuan tidak dapat disetujui karena peminjam sudah memiliki 3 peminjaman aktif.',
    'stok' => 'Stok barang tidak mencukupi.',
    'gagal' => 'Proses pengajuan gagal. Silakan periksa kembali.',
    'tidak_valid' => 'Pengajuan tidak ditemukan atau sudah diproses.'
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.pg-wrap {
    padding: 24px;
    background: #f5f6fa;
    min-height: 100vh;
}

.pg-title {
    font-size: 25px;
    font-weight: 800;
    color: #172B4D;
    margin-bottom: 6px;
}

.pg-subtitle {
    color: #8490a5;
    font-size: 13px;
    margin-bottom: 20px;
}

.pg-card {
    background: white;
    border: 1px solid #e8eaf0;
    border-radius: 16px;
    padding: 20px;
}

.pg-filter {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.pg-filter input,
.pg-filter select {
    padding: 10px 12px;
    border: 1px solid #dce1ea;
    border-radius: 9px;
    outline: none;
}

.pg-filter input {
    min-width: 230px;
    flex: 1;
}

.pg-btn {
    display: inline-block;
    background: #172B4D;
    color: white;
    padding: 9px 13px;
    border: 0;
    border-radius: 8px;
    text-decoration: none;
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
}

.pg-btn:hover {
    opacity: .85;
    color: white;
}

.pg-btn-light {
    background: #e9edf5;
    color: #40516c;
}

.pg-btn-success {
    background: #16845b;
}

.pg-btn-danger {
    background: #c84343;
}

.pg-table-wrap {
    overflow-x: auto;
}

.pg-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1100px;
}

.pg-table th,
.pg-table td {
    padding: 12px;
    border-bottom: 1px solid #edf0f5;
    text-align: left;
    font-size: 12px;
    vertical-align: middle;
}

.pg-table th {
    background: #f7f8fc;
    color: #53617a;
    white-space: nowrap;
}

.pg-table td {
    color: #42516b;
}

.pg-badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.pg-menunggu {
    background: #fff1cf;
    color: #9a6810;
}

.pg-disetujui {
    background: #d9f5e8;
    color: #14794e;
}

.pg-ditolak {
    background: #ffe1e1;
    color: #b52e2e;
}

.pg-dikembalikan {
    background: #e3eafa;
    color: #425d91;
}

.pg-kuota {
    display: block;
    margin-top: 5px;
    color: #8490a5;
    font-size: 11px;
}

.pg-action {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.pg-action form {
    margin: 0;
}

.pg-alert {
    padding: 13px 16px;
    border-radius: 10px;
    margin-bottom: 16px;
    font-size: 13px;
    font-weight: 600;
}

.pg-alert-success {
    background: #d9f5e8;
    color: #14794e;
}

.pg-alert-danger {
    background: #ffe1e1;
    color: #b52e2e;
}

.pg-empty {
    text-align: center !important;
    padding: 30px !important;
    color: #929bad !important;
}

@media(max-width:600px) {
    .pg-wrap {
        padding: 14px;
    }

    .pg-card {
        padding: 13px;
    }

    .pg-filter {
        flex-direction: column;
    }

    .pg-filter input,
    .pg-filter select,
    .pg-filter button,
    .pg-filter a {
        width: 100%;
    }
}
</style>

<div class="pg-wrap">

    <div class="pg-title">Pengajuan Peminjaman</div>
    <div class="pg-subtitle">
        Periksa pengajuan dan setujui sesuai batas maksimal 3 peminjaman aktif per pengguna.
    </div>

    <?php if (isset($daftarPesan[$pesanHalaman])): ?>
        <div class="pg-alert <?= $jenisHalaman === 'danger' ? 'pg-alert-danger' : 'pg-alert-success' ?>">
            <?= e($daftarPesan[$pesanHalaman]) ?>
        </div>
    <?php endif; ?>

    <div class="pg-card">

        <form method="GET" class="pg-filter">

            <input
                type="text"
                name="cari"
                placeholder="Cari nama, barang, atau kode..."
                value="<?= e($kata) ?>"
            >

            <select name="status">
                <option value="">Semua Status</option>

                <?php foreach ($allowedStatus as $s): ?>
                    <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>>
                        <?= e(ucfirst($s)) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="pg-btn">Cari</button>

            <a href="pengajuan.php" class="pg-btn pg-btn-light">Reset</a>

        </form>

        <div class="pg-table-wrap">

            <table class="pg-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Pinjaman Aktif</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Rencana Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Status</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($data && $data->num_rows > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($p = $data->fetch_assoc()): ?>

                        <?php
                        $statusClass = 'pg-menunggu';

                        if ($p['status'] === 'disetujui') {
                            $statusClass = 'pg-disetujui';
                        } elseif ($p['status'] === 'ditolak') {
                            $statusClass = 'pg-ditolak';
                        } elseif ($p['status'] === 'dikembalikan') {
                            $statusClass = 'pg-dikembalikan';
                        }
                        ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>
                                <strong><?= e($p['nama_lengkap']) ?></strong><br>
                                <small><?= e($p['username']) ?></small>
                            </td>

                            <td>
                                <strong><?= e($p['nama_barang']) ?></strong><br>
                                <small><?= e($p['kode_barang']) ?></small>
                            </td>

                            <td><?= (int)$p['jumlah'] ?> unit</td>

                            <td>
                                <?= (int)$p['pinjaman_disetujui'] ?> / 3
                                <span class="pg-kuota">Sudah disetujui</span>
                            </td>

                            <td><?= e($p['tgl_pengajuan']) ?></td>

                            <td><?= e($p['tgl_pinjam']) ?></td>

                            <td><?= e($p['tgl_kembali_rencana']) ?></td>

                            <td>
                                <span class="pg-badge <?= $statusClass ?>">
                                    <?= e(ucfirst($p['status'])) ?>
                                </span>
                            </td>

                            <td><?= e($p['catatan'] ?: '-') ?></td>

                            <td>
                                <?php if ($p['status'] === 'menunggu'): ?>

                                    <div class="pg-action">

                                        <form
                                            method="POST"
                                            action="proses_pengajuan.php"
                                            onsubmit="return confirm('Setujui pengajuan peminjaman ini?')"
                                        >
                                            <input type="hidden" name="id_peminjaman" value="<?= (int)$p['id_peminjaman'] ?>">
                                            <input type="hidden" name="aksi" value="setujui">

                                            <button type="submit" class="pg-btn pg-btn-success">
                                                Setujui
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="proses_pengajuan.php"
                                            onsubmit="return confirm('Tolak pengajuan peminjaman ini?')"
                                        >
                                            <input type="hidden" name="id_peminjaman" value="<?= (int)$p['id_peminjaman'] ?>">
                                            <input type="hidden" name="aksi" value="tolak">

                                            <button type="submit" class="pg-btn pg-btn-danger">
                                                Tolak
                                            </button>
                                        </form>

                                    </div>

                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="11" class="pg-empty">
                            Tidak ada pengajuan ditemukan.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>
</div>

<?php
if ($stmt) {
    $stmt->close();
}

require_once __DIR__ . '/../includes/footer.php';
?>
