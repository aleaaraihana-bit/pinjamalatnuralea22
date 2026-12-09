
<?php
require_once __DIR__ . '/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bayar_denda'])) {
    $idPengembalian = (int) ($_POST['id_pengembalian'] ?? 0);

    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare("
            SELECT g.id_pengembalian, g.denda
            FROM pengembalian g
            JOIN peminjaman p ON p.id_peminjaman=g.id_peminjaman
            WHERE g.id_pengembalian=? AND p.id_user=?
            FOR UPDATE
        ");
        $stmt->bind_param("ii", $idPengembalian, $idPeminjam);
        $stmt->execute();
        $pengembalian = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pengembalian || (float)$pengembalian['denda'] <= 0) {
            throw new Exception('Data denda tidak ditemukan.');
        }

        $stmt = $conn->prepare("
            SELECT COALESCE(SUM(jumlah_bayar),0) total
            FROM pembayaran_denda WHERE id_pengembalian=?
        ");
        $stmt->bind_param("i", $idPengembalian);
        $stmt->execute();
        $terbayar = (float)$stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        $sisa = (float)$pengembalian['denda'] - $terbayar;

        if ($sisa <= 0) {
            throw new Exception('Denda sudah lunas.');
        }

        $stmt = $conn->prepare("
            SELECT saldo FROM saldo_peminjam
            WHERE id_user=? FOR UPDATE
        ");
        $stmt->bind_param("i", $idPeminjam);
        $stmt->execute();
        $saldoData = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $saldoSebelum = (float)($saldoData['saldo'] ?? 0);

        if ($saldoSebelum < $sisa) {
            throw new Exception(
                'Saldo tidak mencukupi. Sisa denda ' . rupiahPeminjam($sisa)
            );
        }

        $saldoSesudah = $saldoSebelum - $sisa;

        $stmt = $conn->prepare("
            UPDATE saldo_peminjam SET saldo=? WHERE id_user=?
        ");
        $stmt->bind_param("di", $saldoSesudah, $idPeminjam);
        $stmt->execute();
        $stmt->close();

        $keterangan = 'Pembayaran denda #' . $idPengembalian;
        $stmt = $conn->prepare("
            INSERT INTO pembayaran_denda
            (id_pengembalian,id_petugas,jumlah_bayar,metode_pembayaran,keterangan)
            VALUES (?,NULL,?,'Saldo',?)
        ");
        $stmt->bind_param("ids", $idPengembalian, $sisa, $keterangan);
        $stmt->execute();
        $stmt->close();

        $jenis = 'pembayaran_denda';
        $stmt = $conn->prepare("
            INSERT INTO transaksi_saldo
            (id_user,jenis,jumlah,saldo_sebelum,saldo_sesudah,keterangan)
            VALUES (?,?,?,?,?,?)
        ");
        $stmt->bind_param(
            "isddds",
            $idPeminjam,
            $jenis,
            $sisa,
            $saldoSebelum,
            $saldoSesudah,
            $keterangan
        );
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        peminjamFlash('Denda berhasil dibayar menggunakan saldo.');
    } catch (Throwable $e) {
        $conn->rollback();
        peminjamFlash($e->getMessage(), 'danger');
    }

    header('Location: denda_saya.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT g.id_pengembalian,g.tgl_kembali,g.denda,
           g.hari_terlambat,b.nama_barang,
           COALESCE(SUM(pd.jumlah_bayar),0) AS sudah_bayar
    FROM pengembalian g
    JOIN peminjaman p ON p.id_peminjaman=g.id_peminjaman
    JOIN barang b ON b.id_barang=p.id_barang
    LEFT JOIN pembayaran_denda pd ON pd.id_pengembalian=g.id_pengembalian
    WHERE p.id_user=?
    GROUP BY g.id_pengembalian
    ORDER BY g.id_pengembalian DESC
");
$stmt->bind_param("i", $idPeminjam);
$stmt->execute();
$data = $stmt->get_result();

$saldo = saldoPeminjam($conn, $idPeminjam);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <h3>Denda Saya</h3>
    <?php tampilkanFlashPeminjam(); ?>

    <div class="alert alert-info">
        Saldo tersedia: <strong><?= rupiahPeminjam($saldo) ?></strong>
        · Tarif keterlambatan: Rp2.000 per hari.
    </div>

    <div class="card p-3 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th>Barang</th><th>Terlambat</th><th>Total Denda</th>
                    <th>Sudah Dibayar</th><th>Sisa</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php if ($data->num_rows): ?>
                    <?php while ($r = $data->fetch_assoc()):
                        $sisa = max(0, (float)$r['denda'] - (float)$r['sudah_bayar']);
                    ?>
                    <tr>
                        <td><?= peminjamEscape($r['nama_barang']) ?></td>
                        <td><?= (int)$r['hari_terlambat'] ?> hari</td>
                        <td><?= rupiahPeminjam($r['denda']) ?></td>
                        <td><?= rupiahPeminjam($r['sudah_bayar']) ?></td>
                        <td><?= rupiahPeminjam($sisa) ?></td>
                        <td>
                        <?php if ($sisa > 0): ?>
                            <form method="POST" onsubmit="return confirm('Bayar denda menggunakan saldo?')">
                                <input type="hidden" name="id_pengembalian"
                                    value="<?= (int)$r['id_pengembalian'] ?>">
                                <button name="bayar_denda" class="btn btn-sm btn-primary"
                                    <?= $saldo < $sisa ? 'disabled' : '' ?>>
                                    Bayar dengan Saldo
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="badge bg-success">Lunas</span>
                        <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
<?php
require_once __DIR__ . '/fungsi.php';

// =============================================
// SALDO PEMINJAM
// =============================================

$saldo = saldoPeminjam($conn, $idPeminjam);

// =============================================
// PROSES PEMBAYARAN DENDA
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bayar_denda'])) {

    $idPengembalian = (int) ($_POST['id_pengembalian'] ?? 0);

    try {

        if ($idPengembalian <= 0) {
            throw new Exception('Data pembayaran tidak valid.');
        }

        $conn->begin_transaction();

        // Kunci data pengembalian agar pembayaran tidak diproses ganda
        $stmt = $conn->prepare("
            SELECT
                g.id_pengembalian,
                g.denda
            FROM pengembalian g
            JOIN peminjaman p
                ON p.id_peminjaman = g.id_peminjaman
            WHERE g.id_pengembalian = ?
            AND p.id_user = ?
            FOR UPDATE
        ");

        $stmt->bind_param("ii", $idPengembalian, $idPeminjam);
        $stmt->execute();

        $pengembalian = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pengembalian || (float) $pengembalian['denda'] <= 0) {
            throw new Exception('Data denda tidak ditemukan.');
        }

        // Hitung pembayaran yang sudah dilakukan
        $stmt = $conn->prepare("
            SELECT COALESCE(SUM(jumlah_bayar), 0) AS total
            FROM pembayaran_denda
            WHERE id_pengembalian = ?
        ");

        $stmt->bind_param("i", $idPengembalian);
        $stmt->execute();

        $terbayar = (float) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        $totalDenda = (float) $pengembalian['denda'];
        $sisa = max(0, $totalDenda - $terbayar);

        if ($sisa <= 0) {
            throw new Exception('Denda sudah lunas.');
        }

        // Kunci saldo peminjam
        $stmt = $conn->prepare("
            SELECT saldo
            FROM saldo_peminjam
            WHERE id_user = ?
            FOR UPDATE
        ");

        $stmt->bind_param("i", $idPeminjam);
        $stmt->execute();

        $saldoData = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $saldoSebelum = (float) ($saldoData['saldo'] ?? 0);

        if ($saldoSebelum < $sisa) {
            throw new Exception(
                'Saldo tidak mencukupi. Sisa denda: ' . rupiahPeminjam($sisa)
            );
        }

        $saldoSesudah = $saldoSebelum - $sisa;

        // Kurangi saldo
        $stmt = $conn->prepare("
            UPDATE saldo_peminjam
            SET saldo = ?
            WHERE id_user = ?
        ");

        $stmt->bind_param("di", $saldoSesudah, $idPeminjam);

        if (!$stmt->execute() || $stmt->affected_rows < 0) {
            throw new Exception('Gagal memperbarui saldo.');
        }

        $stmt->close();

        // Simpan pembayaran denda
        $keterangan = 'Pembayaran denda #' . $idPengembalian;

        $stmt = $conn->prepare("
            INSERT INTO pembayaran_denda
            (
                id_pengembalian,
                id_petugas,
                jumlah_bayar,
                metode_pembayaran,
                keterangan
            )
            VALUES (?, NULL, ?, 'Saldo', ?)
        ");

        $stmt->bind_param(
            "ids",
            $idPengembalian,
            $sisa,
            $keterangan
        );

        if (!$stmt->execute()) {
            throw new Exception('Gagal menyimpan pembayaran denda.');
        }

        $stmt->close();

        // Catat transaksi saldo
        $jenis = 'pembayaran_denda';

        $stmt = $conn->prepare("
            INSERT INTO transaksi_saldo
            (
                id_user,
                jenis,
                jumlah,
                saldo_sebelum,
                saldo_sesudah,
                keterangan
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "isddds",
            $idPeminjam,
            $jenis,
            $sisa,
            $saldoSebelum,
            $saldoSesudah,
            $keterangan
        );

        if (!$stmt->execute()) {
            throw new Exception('Gagal mencatat riwayat saldo.');
        }

        $stmt->close();

        $conn->commit();

        peminjamFlash(
            'Pembayaran denda berhasil! Saldo kamu telah diperbarui.'
        );

    } catch (Throwable $e) {

        $conn->rollback();

        peminjamFlash(
            'Pembayaran gagal: ' . $e->getMessage(),
            'danger'
        );
    }

    header('Location: denda_saya.php');
    exit;
}

// =============================================
// AMBIL DATA DENDA
// =============================================

$stmt = $conn->prepare("
    SELECT
        g.id_pengembalian,
        g.tgl_kembali,
        g.denda,
        g.hari_terlambat,
        b.nama_barang,
        b.kode_barang,
        COALESCE(SUM(pd.jumlah_bayar), 0) AS sudah_bayar
    FROM pengembalian g
    JOIN peminjaman p
        ON p.id_peminjaman = g.id_peminjaman
    JOIN barang b
        ON b.id_barang = p.id_barang
    LEFT JOIN pembayaran_denda pd
        ON pd.id_pengembalian = g.id_pengembalian
    WHERE p.id_user = ?
    GROUP BY g.id_pengembalian
    ORDER BY g.id_pengembalian DESC
");

$stmt->bind_param("i", $idPeminjam);
$stmt->execute();

$data = $stmt->get_result();

// Hitung ringkasan denda
$totalDenda = 0;
$totalTerbayar = 0;
$totalSisa = 0;

foreach ($data as $item) {
    $dendaItem = (float) $item['denda'];
    $bayarItem = (float) $item['sudah_bayar'];
    $sisaItem = max(0, $dendaItem - $bayarItem);

    $totalDenda += $dendaItem;
    $totalTerbayar += min($dendaItem, $bayarItem);
    $totalSisa += $sisaItem;
}

$data->data_seek(0);

// =============================================
// HEADER
// =============================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.ds-page {
    min-height: 100vh;
    padding: 28px;
    background: #f4f6fb;
    color: #172b4d;
}

.ds-heading {
    margin-bottom: 23px;
}

.ds-heading h2 {
    margin: 0 0 7px;
    font-size: 25px;
    font-weight: 800;
}

.ds-heading p {
    margin: 0;
    color: #8993a5;
    font-size: 14px;
}

/* RINGKASAN */
.ds-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 23px;
}

.ds-card {
    padding: 21px;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 16px;
    box-shadow: 0 5px 20px rgba(23,43,77,.05);
}

.ds-card-label {
    color: #7d899e;
    font-size: 12px;
    font-weight: 700;
}

.ds-card-value {
    margin: 12px 0 0;
    font-size: 23px;
    font-weight: 800;
    color: #172b4d;
    overflow-wrap: anywhere;
}

.ds-card-icon {
    font-size: 22px;
    margin-bottom: 10px;
}

.ds-purple { color: #7950c7; }
.ds-green { color: #21945b; }
.ds-red { color: #d34b4b; }
.ds-blue { color: #2875d5; }

/* INFORMASI SALDO */
.ds-info {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 18px 22px;
    margin-bottom: 22px;
    background: #e9f1ff;
    border: 1px solid #d9e6fa;
    border-radius: 15px;
}

.ds-info-icon {
    font-size: 30px;
}

.ds-info strong {
    display: block;
    color: #172b4d;
    font-size: 14px;
}

.ds-info p {
    margin: 4px 0 0;
    color: #65758f;
    font-size: 12px;
}

/* TABEL */
.ds-panel {
    padding: 23px;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 17px;
    box-shadow: 0 5px 20px rgba(23,43,77,.05);
}

.ds-panel h4 {
    margin: 0 0 5px;
    font-size: 18px;
    font-weight: 800;
}

.ds-panel-desc {
    margin-bottom: 22px;
    color: #8993a5;
    font-size: 13px;
}

.ds-table {
    width: 100%;
    border-collapse: collapse;
}

.ds-table th {
    padding: 14px;
    background: #f5f6fb;
    color: #6f7b91;
    font-size: 12px;
    text-align: left;
    white-space: nowrap;
}

.ds-table td {
    padding: 15px 14px;
    border-bottom: 1px solid #edf0f5;
    color: #526078;
    font-size: 13px;
    vertical-align: middle;
}

.ds-table tr:last-child td {
    border-bottom: none;
}

.ds-name {
    color: #172b4d;
    font-weight: 700;
}

.ds-code {
    display: block;
    margin-top: 4px;
    color: #929bad;
    font-size: 11px;
}

.ds-badge {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.ds-lunas {
    background: #e2f7eb;
    color: #218653;
}

.ds-belum {
    background: #fff1d9;
    color: #a66b00;
}

.ds-btn {
    padding: 9px 13px;
    border: 0;
    border-radius: 9px;
    background: #172b4d;
    color: white;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.ds-btn:hover {
    background: #405b87;
}

.ds-btn:disabled {
    background: #c4cad5;
    cursor: not-allowed;
}

.ds-empty {
    padding: 40px 15px !important;
    text-align: center;
    color: #8993a5 !important;
}

.ds-empty-icon {
    display: block;
    margin-bottom: 10px;
    font-size: 38px;
}

@media(max-width: 1100px) {
    .ds-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 600px) {
    .ds-page {
        padding: 16px;
    }

    .ds-summary {
        gap: 10px;
    }

    .ds-card {
        padding: 15px;
    }

    .ds-card-value {
        font-size: 18px;
    }

    .ds-info {
        align-items: flex-start;
        padding: 15px;
    }

    .ds-panel {
        padding: 15px;
    }
}
</style>

<div class="ds-page">

    <div class="ds-heading">
        <h2>Denda Saya</h2>
        <p>Pantau tagihan keterlambatan dan lakukan pembayaran menggunakan saldo.</p>
    </div>

    <?php tampilkanFlashPeminjam(); ?>

    <!-- RINGKASAN DENDA -->
    <div class="ds-summary">

        <div class="ds-card">
            <div class="ds-card-icon ds-purple">📋</div>
            <div class="ds-card-label">Total Denda</div>
            <h3 class="ds-card-value">
                <?= rupiahPeminjam($totalDenda) ?>
            </h3>
        </div>

        <div class="ds-card">
            <div class="ds-card-icon ds-green">✓</div>
            <div class="ds-card-label">Sudah Dibayar</div>
            <h3 class="ds-card-value">
                <?= rupiahPeminjam($totalTerbayar) ?>
            </h3>
        </div>

        <div class="ds-card">
            <div class="ds-card-icon ds-red">⚠️</div>
            <div class="ds-card-label">Sisa Denda</div>
            <h3 class="ds-card-value">
                <?= rupiahPeminjam($totalSisa) ?>
            </h3>
        </div>

        <div class="ds-card">
            <div class="ds-card-icon ds-blue">💰</div>
            <div class="ds-card-label">Saldo Tersedia</div>
            <h3 class="ds-card-value">
                <?= rupiahPeminjam($saldo) ?>
            </h3>
        </div>

    </div>

    <!-- INFORMASI -->
    <div class="ds-info">
        <div class="ds-info-icon">ℹ️</div>
        <div>
            <strong>Informasi Pembayaran Denda</strong>
            <p>
                Tarif keterlambatan adalah Rp2.000 per hari.
                Pembayaran dilakukan menggunakan saldo akun kamu.
            </p>
        </div>
    </div>

    <!-- TABEL DENDA -->
    <div class="ds-panel">

        <h4>Riwayat Denda</h4>
        <p class="ds-panel-desc">
            Daftar denda dari barang yang sudah dikembalikan.
        </p>

        <div class="table-responsive">

            <table class="ds-table">

                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Terlambat</th>
                        <th>Total Denda</th>
                        <th>Sudah Dibayar</th>
                        <th>Sisa Denda</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($data->num_rows > 0): ?>

                    <?php while ($r = $data->fetch_assoc()): ?>

                        <?php
                        $sisa = max(
                            0,
                            (float) $r['denda'] - (float) $r['sudah_bayar']
                        );
                        ?>

                        <tr>

                            <td>
                                <span class="ds-name">
                                    <?= peminjamEscape($r['nama_barang']) ?>
                                </span>

                                <span class="ds-code">
                                    <?= peminjamEscape($r['kode_barang']) ?>
                                </span>
                            </td>

                            <td>
                                <?= (int) $r['hari_terlambat'] ?> hari
                            </td>

                            <td>
                                <?= rupiahPeminjam($r['denda']) ?>
                            </td>

                            <td>
                                <?= rupiahPeminjam($r['sudah_bayar']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= rupiahPeminjam($sisa) ?>
                                </strong>
                            </td>

                            <td>
                                <?php if ($sisa <= 0): ?>
                                    <span class="ds-badge ds-lunas">
                                        Lunas
                                    </span>
                                <?php else: ?>
                                    <span class="ds-badge ds-belum">
                                        Belum Lunas
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($sisa > 0): ?>

                                    <form method="POST"
                                        onsubmit="return confirm('Bayar <?= rupiahPeminjam($sisa) ?> menggunakan saldo?')">

                                        <input
                                            type="hidden"
                                            name="id_pengembalian"
                                            value="<?= (int) $r['id_pengembalian'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="bayar_denda"
                                            class="ds-btn"
                                            <?= $saldo < $sisa ? 'disabled' : '' ?>
                                        >
                                            Bayar Sekarang
                                        </button>

                                    </form>

                                    <?php if ($saldo < $sisa): ?>
                                        <small style="display:block;color:#c43c3c;margin-top:6px">
                                            Saldo tidak cukup
                                        </small>
                                    <?php endif; ?>

                                <?php else: ?>

                                    <span class="ds-badge ds-lunas">
                                        Selesai
                                    </span>

                                <?php endif; ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="ds-empty">
                            <span class="ds-empty-icon">🎉</span>
                            <strong>Belum Ada Catatan Denda</strong>
                            <p>Kamu belum memiliki tagihan denda.</p>
                        </td>
                    </tr>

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

                <?php else: ?>
                    <tr><td colspan="6" class="text-center">Belum ada catatan denda.</td></tr>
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
