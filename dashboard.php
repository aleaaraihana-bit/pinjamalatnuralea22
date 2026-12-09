
<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Dashboard Petugas';
$activeMenu = 'dashboard';

/* =====================================================
   FUNGSI DASHBOARD
===================================================== */

function hitungPetugas($conn, $sql)
{
    $result = $conn->query($sql);

    if (!$result) {
        return 0;
    }

    $row = $result->fetch_row();
    return (int)($row[0] ?? 0);
}

function queryDashboardPetugas($conn, $sql)
{
    $result = $conn->query($sql);
    return $result ?: false;
}

/* =====================================================
   STATISTIK
===================================================== */

$totalBarang = hitungPetugas($conn, "
    SELECT COUNT(*) FROM barang
");

$totalStok = hitungPetugas($conn, "
    SELECT COALESCE(SUM(stok), 0) FROM barang
");

$totalKategori = hitungPetugas($conn, "
    SELECT COUNT(*) FROM kategori
");

$totalPengajuan = hitungPetugas($conn, "
    SELECT COUNT(*) FROM peminjaman
    WHERE status = 'menunggu'
");

$totalAktif = hitungPetugas($conn, "
    SELECT COUNT(*) FROM peminjaman
    WHERE status = 'disetujui'
");

$totalKembali = hitungPetugas($conn, "
    SELECT COUNT(*) FROM pengembalian
");

$totalTerlambat = hitungPetugas($conn, "
    SELECT COUNT(*) FROM peminjaman
    WHERE status = 'disetujui'
    AND tgl_kembali_rencana < CURDATE()
");

$totalTopup = hitungPetugas($conn, "
    SELECT COUNT(*) FROM pengajuan_topup
    WHERE status = 'menunggu'
");

$totalPengajuanKembali = hitungPetugas($conn, "
    SELECT COUNT(*) FROM pengajuan_pengembalian
    WHERE status = 'menunggu'
");

/* =====================================================
   DATA AKTIVITAS TERBARU
===================================================== */

$aktivitas = queryDashboardPetugas($conn, "
    SELECT l.*, u.nama_lengkap
    FROM log_aktivitas l
    LEFT JOIN users u ON l.id_user = u.id_user
    ORDER BY l.waktu DESC
    LIMIT 7
");

/* =====================================================
   PEMINJAMAN TERBARU
===================================================== */

$peminjamanTerbaru = queryDashboardPetugas($conn, "
    SELECT
        p.*,
        u.nama_lengkap,
        b.nama_barang,
        b.kode_barang
    FROM peminjaman p
    LEFT JOIN users u ON p.id_user = u.id_user
    LEFT JOIN barang b ON p.id_barang = b.id_barang
    ORDER BY p.tgl_pengajuan DESC
    LIMIT 8
");

/* =====================================================
   TOP UP TERBARU
===================================================== */

$topupTerbaru = queryDashboardPetugas($conn, "
    SELECT t.*, u.nama_lengkap
    FROM pengajuan_topup t
    LEFT JOIN users u ON t.id_user = u.id_user
    WHERE t.status = 'menunggu'
    ORDER BY t.dibuat_pada DESC
    LIMIT 5
");

/* =====================================================
   PENGAJUAN PENGEMBALIAN TERBARU
===================================================== */

$pengembalianTerbaru = queryDashboardPetugas($conn, "
    SELECT
        pp.*,
        u.nama_lengkap,
        b.nama_barang,
        b.kode_barang,
        p.jumlah
    FROM pengajuan_pengembalian pp
    JOIN peminjaman p
        ON pp.id_peminjaman = p.id_peminjaman
    JOIN users u
        ON pp.id_user = u.id_user
    JOIN barang b
        ON p.id_barang = b.id_barang
    WHERE pp.status = 'menunggu'
    ORDER BY pp.tanggal_pengajuan DESC
    LIMIT 5
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.petugas-content {
    padding: 25px;
    background: #f6f7fb;
    min-height: 85vh;
}

.petugas-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.petugas-title {
    font-size: 27px;
    font-weight: 800;
    color: #172B4D;
    margin-bottom: 5px;
}

.petugas-subtitle {
    color: #718096;
    font-size: 14px;
    margin: 0;
}

.petugas-date {
    background: #fff;
    padding: 11px 16px;
    border-radius: 12px;
    border: 1px solid #e8eaf0;
    color: #475569;
    font-size: 13px;
}

.petugas-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 17px;
    margin-bottom: 25px;
}

.petugas-card {
    background: #fff;
    border: 1px solid #e8eaf0;
    border-radius: 17px;
    padding: 20px;
    box-shadow: 0 4px 14px rgba(23,43,77,.05);
    transition: .2s;
}

.petugas-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(23,43,77,.09);
}

.petugas-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.petugas-card small {
    color: #718096;
    font-size: 13px;
}

.petugas-icon {
    width: 43px;
    height: 43px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.petugas-card h2 {
    font-size: 28px;
    color: #172B4D;
    margin: 15px 0 0;
    font-weight: 800;
}

.petugas-shortcuts {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 13px;
}

.petugas-shortcut {
    background: #fff;
    padding: 17px;
    border-radius: 15px;
    border: 1px solid #e8eaf0;
    color: #172B4D;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: .2s;
}

.petugas-shortcut:hover {
    background: #f0f3ff;
    border-color: #cbd5ff;
    color: #334c91;
    transform: translateY(-2px);
}

.petugas-shortcut-icon {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    background: #ede6fa;
    color: #6651a5;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.petugas-shortcut strong {
    font-size: 13px;
}

.petugas-panel {
    background: white;
    border: 1px solid #e8eaf0;
    border-radius: 17px;
    padding: 21px;
    margin-bottom: 22px;
    box-shadow: 0 4px 14px rgba(23,43,77,.04);
}

.petugas-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 17px;
    flex-wrap: wrap;
}

.petugas-panel h3 {
    color: #172B4D;
    font-size: 17px;
    font-weight: 750;
    margin: 0;
}

.petugas-link {
    font-size: 12px;
    color: #5269a9;
    text-decoration: none;
    font-weight: 700;
}

.petugas-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

.petugas-table th,
.petugas-table td {
    padding: 13px 12px;
    border-bottom: 1px solid #edf0f5;
    text-align: left;
    font-size: 13px;
}

.petugas-table th {
    background: #f7f8fc;
    color: #475569;
    font-weight: 700;
}

.petugas-table tr:last-child td {
    border-bottom: none;
}

.petugas-badge {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.status-menunggu {
    background: #fff5d9;
    color: #956500;
}

.status-disetujui {
    background: #dcfce7;
    color: #15803d;
}

.status-ditolak {
    background: #fee2e2;
    color: #b91c1c;
}

.status-dikembalikan {
    background: #ede6fa;
    color: #6d45a5;
}

.petugas-empty {
    text-align: center !important;
    color: #94a3b8;
    padding: 25px !important;
}

@media(max-width: 600px) {
    .petugas-content {
        padding: 14px;
    }

    .petugas-title {
        font-size: 22px;
    }

    .petugas-panel {
        padding: 15px;
    }

    .petugas-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .petugas-card {
        padding: 14px;
    }

    .petugas-card h2 {
        font-size: 23px;
    }
}
</style>

<div class="petugas-content">

    <!-- HEADER -->
    <div class="petugas-header">
        <div>
            <div class="petugas-title">Dashboard Petugas</div>

            <p class="petugas-subtitle">
                Selamat datang, <?= e(getNamaUser()) ?>.
                Kelola inventaris dan aktivitas peminjaman di sini.
            </p>
        </div>

        <div class="petugas-date">
            <i class="fa-regular fa-calendar"></i>
            <?= date('d F Y') ?>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="petugas-grid">

        <?php
        $statistik = [
            ['Total Jenis Barang', $totalBarang, 'fa-box', '#e0eaff', '#3159a6'],
            ['Total Stok Barang', $totalStok, 'fa-cubes', '#dcfce7', '#15803d'],
            ['Kategori Barang', $totalKategori, 'fa-layer-group', '#ede6fa', '#7654a8'],
            ['Pengajuan Menunggu', $totalPengajuan, 'fa-file-circle-question', '#fff5d9', '#b7791f'],
            ['Peminjaman Aktif', $totalAktif, 'fa-clock', '#dbeafe', '#2563eb'],
            ['Total Pengembalian', $totalKembali, 'fa-rotate-left', '#ede6fa', '#7654a8'],
            ['Peminjaman Terlambat', $totalTerlambat, 'fa-triangle-exclamation', '#fee2e2', '#b91c1c'],
            ['Top Up Menunggu', $totalTopup, 'fa-wallet', '#dcfce7', '#15803d'],
            ['Pengembalian Menunggu', $totalPengajuanKembali, 'fa-clipboard-check', '#fff5d9', '#b7791f']
        ];

        foreach ($statistik as $s):
        ?>
            <div class="petugas-card">
                <div class="petugas-card-top">
                    <small><?= e($s[0]) ?></small>

                    <div class="petugas-icon"
                         style="background:<?= e($s[3]) ?>;color:<?= e($s[4]) ?>;">
                        <i class="fa-solid <?= e($s[2]) ?>"></i>
                    </div>
                </div>

                <h2>
                    <?= number_format((int)$s[1], 0, ',', '.') ?>
                </h2>
            </div>
        <?php endforeach; ?>

    </div>

    <!-- AKSES CEPAT -->
    <div class="petugas-panel">

        <div class="petugas-panel-header">
            <h3>Akses Cepat</h3>
        </div>

        <div class="petugas-shortcuts">

            <a href="data_barang.php" class="petugas-shortcut">
                <div class="petugas-shortcut-icon">
                    <i class="fa-solid fa-box"></i>
                </div>
                <strong>Data Barang</strong>
            </a>

            <a href="barcode.php" class="petugas-shortcut">
                <div class="petugas-shortcut-icon">
                    <i class="fa-solid fa-barcode"></i>
                </div>
                <strong>Barcode Barang</strong>
            </a>

            <a href="scan_barang.php" class="petugas-shortcut">
                <div class="petugas-shortcut-icon">
                    <i class="fa-solid fa-camera"></i>
                </div>
                <strong>Scan Barcode</strong>
            </a>

            <a href="pengajuan.php" class="petugas-shortcut">
                <div class="petugas-shortcut-icon">
                    <i class="fa-solid fa-file-lines"></i>
                </div>
                <strong>Pengajuan Peminjaman</strong>
            </a>

            <a href="persetujuan.php" class="petugas-shortcut">
                <div class="petugas-shortcut-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <strong>Persetujuan</strong>
            </a>

            <a href="pengembalian.php" class="petugas-shortcut">
                <div class="petugas-shortcut-icon">
                    <i class="fa-solid fa-rotate-left"></i>
                </div>
                <strong>Pengembalian</strong>
            </a>

            <a href="pengajuan_pengembalian.php" class="petugas-shortcut">
                <div class="petugas-shortcut-icon">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
                <strong>Pengajuan Pengembalian</strong>
            </a>

            <a href="topup_saldo.php" class="petugas-shortcut">
                <div class="petugas-shortcut-icon">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <strong>Pengajuan Top Up</strong>
            </a>

        </div>
    </div>

    <!-- PENGAJUAN PENGEMBALIAN TERBARU -->
    <div class="petugas-panel">

        <div class="petugas-panel-header">
            <h3>Pengajuan Pengembalian Menunggu</h3>

            <a href="pengajuan_pengembalian.php" class="petugas-link">
                Proses Pengembalian →
            </a>
        </div>

        <div style="overflow-x:auto;">
            <table class="petugas-table">
                <thead>
                    <tr>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($pengembalianTerbaru && $pengembalianTerbaru->num_rows > 0): ?>

                    <?php while ($r = $pengembalianTerbaru->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($r['nama_lengkap'] ?? '-') ?></td>

                        <td>
                            <strong><?= e($r['nama_barang'] ?? '-') ?></strong><br>
                            <small style="color:#94a3b8;">
                                <?= e($r['kode_barang'] ?? '-') ?>
                            </small>
                        </td>

                        <td><?= (int)$r['jumlah'] ?></td>

                        <td><?= e($r['tanggal_pengajuan'] ?? '-') ?></td>

                        <td>
                            <span class="petugas-badge status-menunggu">
                                Menunggu
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="petugas-empty">
                            Tidak ada pengajuan pengembalian yang menunggu.
                        </td>
                    </tr>

                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PEMINJAMAN TERBARU -->
    <div class="petugas-panel">

        <div class="petugas-panel-header">
            <h3>Pengajuan Peminjaman Terbaru</h3>

            <a href="pengajuan.php" class="petugas-link">
                Lihat Semua →
            </a>
        </div>

        <div style="overflow-x:auto;">
            <table class="petugas-table">
                <thead>
                    <tr>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($peminjamanTerbaru && $peminjamanTerbaru->num_rows > 0): ?>

                    <?php while ($p = $peminjamanTerbaru->fetch_assoc()): ?>

                        <?php
                        $statusClass = 'status-menunggu';

                        if ($p['status'] === 'disetujui') {
                            $statusClass = 'status-disetujui';
                        } elseif ($p['status'] === 'ditolak') {
                            $statusClass = 'status-ditolak';
                        } elseif ($p['status'] === 'dikembalikan') {
                            $statusClass = 'status-dikembalikan';
                        }
                        ?>

                        <tr>
                            <td><?= e($p['nama_lengkap'] ?? '-') ?></td>

                            <td>
                                <strong><?= e($p['nama_barang'] ?? '-') ?></strong><br>
                                <small style="color:#94a3b8;">
                                    <?= e($p['kode_barang'] ?? '-') ?>
                                </small>
                            </td>

                            <td><?= (int)$p['jumlah'] ?></td>

                            <td><?= e($p['tgl_pengajuan'] ?? '-') ?></td>

                            <td>
                                <span class="petugas-badge <?= e($statusClass) ?>">
                                    <?= e(ucfirst($p['status'])) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="petugas-empty">
                            Belum ada data peminjaman.
                        </td>
                    </tr>

                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TOP UP TERBARU -->
    <div class="petugas-panel">

        <div class="petugas-panel-header">
            <h3>Pengajuan Top Up Menunggu</h3>

            <a href="topup_saldo.php" class="petugas-link">
                Proses Top Up →
            </a>
        </div>

        <div style="overflow-x:auto;">
            <table class="petugas-table">
                <thead>
                    <tr>
                        <th>Nama Peminjam</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Tanggal Pengajuan</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($topupTerbaru && $topupTerbaru->num_rows > 0): ?>

                    <?php while ($t = $topupTerbaru->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($t['nama_lengkap'] ?? '-') ?></td>

                        <td>
                            <strong>
                                Rp <?= number_format((float)$t['nominal'], 0, ',', '.') ?>
                            </strong>
                        </td>

                        <td><?= e($t['metode'] ?? '-') ?></td>

                        <td><?= e($t['dibuat_pada'] ?? '-') ?></td>
                    </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="petugas-empty">
                            Tidak ada pengajuan top-up yang menunggu.
                        </td>
                    </tr>

                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- AKTIVITAS TERBARU -->
    <div class="petugas-panel">

        <div class="petugas-panel-header">
            <h3>Aktivitas Terbaru</h3>
        </div>

        <div style="overflow-x:auto;">
            <table class="petugas-table">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Aktivitas</th>
                        <th>Keterangan</th>
                        <th>Waktu</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($aktivitas && $aktivitas->num_rows > 0): ?>

                    <?php while ($a = $aktivitas->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($a['nama_lengkap'] ?? 'Sistem') ?></td>
                        <td><?= e($a['aktivitas'] ?? '-') ?></td>
                        <td><?= e($a['keterangan'] ?? '-') ?></td>
                        <td><?= e($a['waktu'] ?? '-') ?></td>
                    </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="petugas-empty">
                            Belum ada aktivitas.
                        </td>
                    </tr>

                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
