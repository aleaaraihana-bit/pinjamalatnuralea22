
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();
require_once __DIR__ . '/../config/koneksi.php';

$judulHalaman = 'Pembayaran Denda';
$deskripsiHalaman = 'Kelola pembayaran dan sisa tagihan denda pengembalian barang.';
$activeMenu = 'pembayaran_denda';

if (empty($_SESSION['csrf_pembayaran'])) {
    $_SESSION['csrf_pembayaran'] = bin2hex(random_bytes(32));
}

$pesan = '';
$jenisPesan = 'success';

// PROSES PEMBAYARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $idPengembalian = (int)($_POST['id_pengembalian'] ?? 0);
    $jumlahBayar = (float)($_POST['jumlah_bayar'] ?? 0);
    $metode = $_POST['metode_pembayaran'] ?? 'Tunai';
    $keterangan = trim($_POST['keterangan'] ?? '');

    $metodeValid = ['Tunai', 'Transfer', 'Lainnya'];

    if (!hash_equals($_SESSION['csrf_pembayaran'], $token)) {
        $pesan = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
        $jenisPesan = 'error';
    } elseif ($idPengembalian <= 0 || $jumlahBayar <= 0) {
        $pesan = 'Data pembayaran tidak valid.';
        $jenisPesan = 'error';
    } elseif (!in_array($metode, $metodeValid, true)) {
        $pesan = 'Metode pembayaran tidak valid.';
        $jenisPesan = 'error';
    } else {
        try {
            mysqli_begin_transaction($conn);

            // Kunci data pengembalian selama transaksi
            $stmt = mysqli_prepare(
                $conn,
                "SELECT id_pengembalian, denda
                 FROM pengembalian
                 WHERE id_pengembalian = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($stmt, "i", $idPengembalian);
            mysqli_stmt_execute($stmt);
            $pengembalian = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );
            mysqli_stmt_close($stmt);

            if (!$pengembalian) {
                throw new Exception('Data pengembalian tidak ditemukan.');
            }

            // Hitung pembayaran yang sudah masuk
            $stmt = mysqli_prepare(
                $conn,
                "SELECT COALESCE(SUM(jumlah_bayar), 0) AS sudah_bayar
                 FROM pembayaran_denda
                 WHERE id_pengembalian = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $idPengembalian);
            mysqli_stmt_execute($stmt);
            $dataBayar = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );
            mysqli_stmt_close($stmt);

            $totalDenda = (float)$pengembalian['denda'];
            $sudahBayar = (float)$dataBayar['sudah_bayar'];
            $sisa = $totalDenda - $sudahBayar;

            if ($sisa <= 0) {
                throw new Exception('Denda sudah lunas.');
            }

            if ($jumlahBayar > $sisa) {
                throw new Exception(
                    'Pembayaran melebihi sisa tagihan Rp ' .
                    number_format($sisa, 0, ',', '.')
                );
            }

            $idPetugas = (int)($_SESSION['id_user'] ?? 0);

            if ($idPetugas <= 0) {
                throw new Exception('Identitas pengguna tidak ditemukan.');
            }

            // Simpan pembayaran
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO pembayaran_denda
                (id_pengembalian, id_petugas, jumlah_bayar,
                 metode_pembayaran, keterangan)
                VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "iidss",
                $idPengembalian,
                $idPetugas,
                $jumlahBayar,
                $metode,
                $keterangan
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Gagal menyimpan pembayaran.');
            }

            mysqli_stmt_close($stmt);
            mysqli_commit($conn);

            $_SESSION['csrf_pembayaran'] = bin2hex(random_bytes(32));

            $_SESSION['flash_pembayaran'] =
                'Pembayaran denda berhasil dicatat.';

            header('Location: pembayaran_denda.php');
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $pesan = $e->getMessage();
            $jenisPesan = 'error';
        }
    }
}

// PESAN SETELAH REDIRECT
if (!empty($_SESSION['flash_pembayaran'])) {
    $pesan = $_SESSION['flash_pembayaran'];
    $jenisPesan = 'success';
    unset($_SESSION['flash_pembayaran']);
}

// PENCARIAN
$cari = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        pg.id_pengembalian,
        pg.tgl_kembali,
        pg.hari_terlambat,
        pg.denda,
        pg.kondisi_kembali,
        u.nama_lengkap AS nama_peminjam,
        b.nama_barang,
        b.kode_barang,
        COALESCE(bayar.total_bayar, 0) AS total_bayar
    FROM pengembalian pg
    INNER JOIN peminjaman p
        ON pg.id_peminjaman = p.id_peminjaman
    INNER JOIN users u
        ON p.id_user = u.id_user
    INNER JOIN barang b
        ON p.id_barang = b.id_barang
    LEFT JOIN (
        SELECT
            id_pengembalian,
            SUM(jumlah_bayar) AS total_bayar
        FROM pembayaran_denda
        GROUP BY id_pengembalian
    ) bayar ON pg.id_pengembalian = bayar.id_pengembalian
";

$params = [];
$types = '';

if ($cari !== '') {
    $sql .= "
        WHERE u.nama_lengkap LIKE ?
        OR b.nama_barang LIKE ?
        OR b.kode_barang LIKE ?
    ";

    $keyword = "%{$cari}%";
    $params = [$keyword, $keyword, $keyword];
    $types = 'sss';
}

$sql .= " ORDER BY pg.tgl_kembali DESC, pg.id_pengembalian DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param(
        $stmt,
        $types,
        $params[0],
        $params[1],
        $params[2]
    );
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// STATISTIK
$statQuery = mysqli_query($conn, "
    SELECT
        COALESCE(SUM(pg.denda), 0) AS total_denda,
        COALESCE(SUM(COALESCE(bayar.total_bayar, 0)), 0)
            AS total_bayar
    FROM pengembalian pg
    LEFT JOIN (
        SELECT
            id_pengembalian,
            SUM(jumlah_bayar) AS total_bayar
        FROM pembayaran_denda
        GROUP BY id_pengembalian
    ) bayar ON pg.id_pengembalian = bayar.id_pengembalian
");

$stat = mysqli_fetch_assoc($statQuery);

$totalDenda = (float)$stat['total_denda'];
$totalBayar = (float)$stat['total_bayar'];
$totalSisa = max(0, $totalDenda - $totalBayar);

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.pay-stats{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:15px;
    margin-bottom:22px;
}
.pay-stat{
    background:#fff;
    border:1px solid #e9edf3;
    border-radius:16px;
    padding:20px;
}
.pay-icon{
    width:42px;
    height:42px;
    display:grid;
    place-items:center;
    border-radius:12px;
    margin-bottom:12px;
}
.pay-stat span{
    display:block;
    font-size:11px;
    color:#8792a5;
    margin-bottom:7px;
}
.pay-stat strong{
    font-size:22px;
    color:#172b4d;
}
.pay-toolbar{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin-bottom:17px;
}
.pay-toolbar input{
    padding:11px 13px;
    border:1px solid #e3e8f0;
    border-radius:9px;
    font-family:inherit;
    font-size:12px;
}
.pay-btn{
    border:0;
    padding:10px 13px;
    background:#172b4d;
    color:#fff;
    border-radius:9px;
    cursor:pointer;
    font-size:11px;
    font-weight:700;
    text-decoration:none;
}
.pay-btn:disabled{
    opacity:.5;
    cursor:not-allowed;
}
.pay-table-wrap{
    background:#fff;
    border:1px solid #e9edf3;
    border-radius:16px;
    padding:18px;
    overflow-x:auto;
}
.pay-table{
    width:100%;
    min-width:1050px;
    border-collapse:collapse;
}
.pay-table th{
    background:#f8f9fc;
    color:#8792a5;
    padding:13px;
    text-align:left;
    font-size:10px;
}
.pay-table td{
    padding:14px 13px;
    border-bottom:1px solid #edf0f5;
    font-size:11px;
    color:#34435a;
}
.pay-badge{
    display:inline-block;
    padding:6px 9px;
    border-radius:8px;
    font-size:10px;
    font-weight:800;
}
.pay-lunas{
    background:#e4f5ec;
    color:#278a68;
}
.pay-belum{
    background:#fff5d9;
    color:#94702b;
}
.pay-empty{
    text-align:center;
    padding:35px!important;
    color:#8792a5!important;
}
.pay-alert{
    padding:13px 16px;
    border-radius:11px;
    margin-bottom:18px;
    font-size:12px;
}
.pay-success{
    background:#e4f5ec;
    color:#278a68;
}
.pay-error{
    background:#fdebec;
    color:#c34e5a;
}
.pay-form{
    display:flex;
    flex-wrap:wrap;
    gap:6px;
    min-width:270px;
}
.pay-form input,
.pay-form select{
    padding:8px;
    border:1px solid #e3e8f0;
    border-radius:7px;
    font-size:10px;
    max-width:125px;
}
.pay-form button{
    padding:8px 10px;
    border:0;
    background:#172b4d;
    color:#fff;
    border-radius:7px;
    font-size:10px;
    cursor:pointer;
}
.pay-note{
    font-size:10px;
    color:#8792a5;
    margin-top:5px;
}
@media(max-width:850px){
    .pay-stats{grid-template-columns:1fr}
}
</style>

<?php if ($pesan !== ''): ?>
    <div class="pay-alert <?= $jenisPesan === 'success' ? 'pay-success' : 'pay-error' ?>">
        <?= e($pesan) ?>
    </div>
<?php endif; ?>

<section class="pay-stats">
    <div class="pay-stat">
        <div class="pay-icon" style="background:#ede6fa;color:#8971c5">
            <i class="fa-solid fa-file-invoice-dollar"></i>
        </div>
        <span>Total Denda</span>
        <strong>Rp <?= number_format($totalDenda, 0, ',', '.') ?></strong>
    </div>

    <div class="pay-stat">
        <div class="pay-icon" style="background:#e4f5ec;color:#278a68">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <span>Total Sudah Dibayar</span>
        <strong>Rp <?= number_format($totalBayar, 0, ',', '.') ?></strong>
    </div>

    <div class="pay-stat">
        <div class="pay-icon" style="background:#fff5d9;color:#b28a36">
            <i class="fa-solid fa-wallet"></i>
        </div>
        <span>Total Sisa Tagihan</span>
        <strong>Rp <?= number_format($totalSisa, 0, ',', '.') ?></strong>
    </div>
</section>

<form method="GET" class="pay-toolbar">
    <input
        type="text"
        name="cari"
        placeholder="Cari nama peminjam atau barang..."
        value="<?= e($cari) ?>"
    >
    <button type="submit" class="pay-btn">
        <i class="fa-solid fa-search"></i> Cari
    </button>
    <a href="pembayaran_denda.php" class="pay-btn" style="background:#edf0f5;color:#64748b">
        Reset
    </a>
</form>

<section class="pay-table-wrap">
    <h3 style="font-size:15px;color:#172b4d;margin-bottom:16px">
        Daftar Tagihan Denda
    </h3>

    <table class="pay-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Peminjam</th>
                <th>Barang</th>
                <th>Terlambat</th>
                <th>Total Denda</th>
                <th>Sudah Dibayar</th>
                <th>Sisa Tagihan</th>
                <th>Status</th>
                <th>Catat Pembayaran</th>
            </tr>
        </thead>

        <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php $no = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php
                    $denda = (float)$row['denda'];
                    $dibayar = (float)$row['total_bayar'];
                    $sisa = max(0, $denda - $dibayar);
                    $lunas = $sisa <= 0;
                ?>

                <tr>
                    <td><?= $no++ ?></td>

                    <td>
                        <strong><?= e($row['nama_peminjam']) ?></strong>
                    </td>

                    <td>
                        <strong><?= e($row['nama_barang']) ?></strong>
                        <div class="pay-note">
                            <?= e($row['kode_barang']) ?>
                        </div>
                    </td>

                    <td><?= (int)$row['hari_terlambat'] ?> hari</td>

                    <td>
                        <strong>
                            Rp <?= number_format($denda, 0, ',', '.') ?>
                        </strong>
                    </td>

                    <td>
                        Rp <?= number_format($dibayar, 0, ',', '.') ?>
                    </td>

                    <td>
                        <strong style="color:<?= $lunas ? '#278a68' : '#c34e5a' ?>">
                            Rp <?= number_format($sisa, 0, ',', '.') ?>
                        </strong>
                    </td>

                    <td>
                        <?php if ($lunas): ?>
                            <span class="pay-badge pay-lunas">LUNAS</span>
                        <?php else: ?>
                            <span class="pay-badge pay-belum">BELUM LUNAS</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if (!$lunas): ?>
                            <form method="POST" class="pay-form"
                                  onsubmit="return confirm('Simpan pembayaran denda ini?')">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($_SESSION['csrf_pembayaran']) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id_pengembalian"
                                    value="<?= (int)$row['id_pengembalian'] ?>"
                                >

                                <input
                                    type="number"
                                    name="jumlah_bayar"
                                    min="1"
                                    max="<?= e(number_format($sisa, 2, '.', '')) ?>"
                                    step="0.01"
                                    placeholder="Jumlah bayar"
                                    required
                                >

                                <select name="metode_pembayaran">
                                    <option value="Tunai">Tunai</option>
                                    <option value="Transfer">Transfer</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>

                                <input
                                    type="text"
                                    name="keterangan"
                                    placeholder="Keterangan (opsional)"
                                    maxlength="255"
                                >

                                <button type="submit">
                                    <i class="fa-solid fa-money-bill-wave"></i>
                                    Bayar
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="color:#278a68;font-weight:700">
                                <i class="fa-solid fa-check-circle"></i>
                                Sudah lunas
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="9" class="pay-empty">
                    Belum ada data denda pengembalian.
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
