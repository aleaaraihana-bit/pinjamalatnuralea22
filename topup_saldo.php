
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

wajibPetugas();

$idPetugas = (int) getIdUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idTopup = (int) ($_POST['id_topup'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    try {
        if (!in_array($aksi, ['setujui', 'tolak'], true)) {
            throw new Exception('Aksi tidak valid.');
        }

        $conn->begin_transaction();

        $stmt = $conn->prepare("
            SELECT * FROM pengajuan_topup
            WHERE id_topup=? FOR UPDATE
        ");
        $stmt->bind_param("i", $idTopup);
        $stmt->execute();
        $topup = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$topup || $topup['status'] !== 'menunggu') {
            throw new Exception('Pengajuan tidak ditemukan atau sudah diproses.');
        }

        if ($aksi === 'setujui') {
            $idUser = (int)$topup['id_user'];
            $nominal = (float)$topup['nominal'];

            $stmt = $conn->prepare("
                INSERT IGNORE INTO saldo_peminjam (id_user,saldo)
                VALUES (?,0)
            ");
            $stmt->bind_param("i", $idUser);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("
                SELECT saldo FROM saldo_peminjam
                WHERE id_user=? FOR UPDATE
            ");
            $stmt->bind_param("i", $idUser);
            $stmt->execute();
            $saldoSebelum = (float)$stmt->get_result()->fetch_assoc()['saldo'];
            $stmt->close();

            $saldoSesudah = $saldoSebelum + $nominal;

            $stmt = $conn->prepare("
                UPDATE saldo_peminjam SET saldo=? WHERE id_user=?
            ");
            $stmt->bind_param("di", $saldoSesudah, $idUser);
            $stmt->execute();
            $stmt->close();

            $jenis = 'topup';
            $keterangan = 'Top-up saldo #' . $idTopup;

            $stmt = $conn->prepare("
                INSERT INTO transaksi_saldo
                (id_user,jenis,jumlah,saldo_sebelum,saldo_sesudah,keterangan,id_petugas)
                VALUES (?,?,?,?,?,?,?)
            ");
            $stmt->bind_param(
                "isdddsi",
                $idUser,
                $jenis,
                $nominal,
                $saldoSebelum,
                $saldoSesudah,
                $keterangan,
                $idPetugas
            );
            $stmt->execute();
            $stmt->close();

            $status = 'disetujui';
        } else {
            $status = 'ditolak';
        }

        $stmt = $conn->prepare("
            UPDATE pengajuan_topup
            SET status=?, id_petugas=?, catatan=?, diproses_pada=NOW()
            WHERE id_topup=?
        ");
        $stmt->bind_param("sisi", $status, $idPetugas, $catatan, $idTopup);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        setFlash('Pengajuan top-up berhasil ' . $status . '.', 'success');

    } catch (Throwable $e) {
        $conn->rollback();
        setFlash($e->getMessage(), 'danger');
    }

    header('Location: topup_saldo.php');
    exit;
}

$data = $conn->query("
    SELECT t.*, u.nama_lengkap, u.username
    FROM pengajuan_topup t
    JOIN users u ON u.id_user=t.id_user
    ORDER BY
        CASE WHEN t.status='menunggu' THEN 0 ELSE 1 END,
        t.id_topup DESC
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$flash = getFlash();
?>

<div class="container-fluid py-4">
    <h3>Pengajuan Top Up Saldo</h3>

    <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['jenis'] ?? 'success') ?>">
            <?= htmlspecialchars($flash['pesan'] ?? '') ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm p-3">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Peminjam</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($data && $data->num_rows): ?>
                    <?php while ($r = $data->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($r['nama_lengkap']) ?><br>
                            <small><?= htmlspecialchars($r['username']) ?></small>
                        </td>
                        <td>Rp <?= number_format($r['nominal'],0,',','.') ?></td>
                        <td><?= htmlspecialchars($r['metode']) ?></td>
                        <td><?= htmlspecialchars($r['dibuat_pada']) ?></td>
                        <td><?= htmlspecialchars(ucfirst($r['status'])) ?></td>
                        <td><?= htmlspecialchars($r['catatan'] ?? '-') ?></td>
                        <td>
                        <?php if ($r['status'] === 'menunggu'): ?>
                            <form method="POST" class="d-grid gap-1">
                                <input type="hidden" name="id_topup"
                                    value="<?= (int)$r['id_topup'] ?>">
                                <input type="text" name="catatan"
                                    class="form-control form-control-sm"
                                    placeholder="Catatan (opsional)">
                                <button name="aksi" value="setujui"
                                    class="btn btn-sm btn-success"
                                    onclick="return confirm('Konfirmasi uang sudah diterima dan setujui top-up?')">
                                    Setujui
                                </button>
                                <button name="aksi" value="tolak"
                                    class="btn btn-sm btn-danger"
                                    onclick="return confirm('Tolak pengajuan top-up ini?')">
                                    Tolak
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted">Sudah diproses</span>
                        <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">Belum ada pengajuan top-up.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
