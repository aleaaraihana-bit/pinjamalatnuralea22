<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Persetujuan Peminjaman';
$activeMenu = 'persetujuan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPeminjaman = (int)($_POST['id_peminjaman'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($idPeminjaman > 0 && in_array($aksi, ['setujui','tolak'], true)) {
        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("
                SELECT p.id_peminjaman, p.id_barang, p.jumlah, p.status,
                       b.stok, b.nama_barang
                FROM peminjaman p
                JOIN barang b ON p.id_barang=b.id_barang
                WHERE p.id_peminjaman=?
                FOR UPDATE
            ");
            $stmt->bind_param('i', $idPeminjaman);
            $stmt->execute();
            $p = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$p || $p['status'] !== 'menunggu') {
                throw new Exception('Pengajuan tidak ditemukan atau sudah diproses.');
            }

            if ($aksi === 'setujui') {
                if ((int)$p['stok'] < (int)$p['jumlah']) {
                    throw new Exception('Stok barang tidak mencukupi.');
                }

                $updateStok = $conn->prepare("
                    UPDATE barang SET stok=stok-? WHERE id_barang=?
                ");
                $updateStok->bind_param('ii', $p['jumlah'], $p['id_barang']);
                $updateStok->execute();
                $updateStok->close();

                $statusBaru = 'disetujui';
                $pesan = 'Pengajuan berhasil disetujui.';
            } else {
                $statusBaru = 'ditolak';
                $pesan = 'Pengajuan berhasil ditolak.';
            }

            $idPetugas = getIdUser();

            $update = $conn->prepare("
                UPDATE peminjaman
                SET status=?, id_petugas=?
                WHERE id_peminjaman=? AND status='menunggu'
            ");
            $update->bind_param('sii', $statusBaru, $idPetugas, $idPeminjaman);
            $update->execute();

            if ($update->affected_rows !== 1) {
                throw new Exception('Status pengajuan gagal diperbarui.');
            }

            $update->close();

            $conn->commit();
            petugasFlash($pesan);
        } catch (Throwable $e) {
            $conn->rollback();
            petugasFlash($e->getMessage(), 'error');
        }
    }

    header('Location: persetujuan.php');
    exit;
}

$data = $conn->query("
    SELECT p.*, u.nama_lengkap, b.nama_barang, b.kode_barang, b.stok
    FROM peminjaman p
    JOIN users u ON p.id_user=u.id_user
    JOIN barang b ON p.id_barang=b.id_barang
    WHERE p.status='menunggu'
    ORDER BY p.tgl_pengajuan ASC
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.ps-wrap{padding:24px}.ps-title{font-size:25px;font-weight:800;color:#172B4D;margin-bottom:20px}
.ps-card{background:#fff;border:1px solid #e8eaf0;border-radius:16px;padding:20px;overflow-x:auto}
.ps-table{width:100%;border-collapse:collapse;min-width:850px}
.ps-table th,.ps-table td{padding:12px;border-bottom:1px solid #edf0f5;text-align:left;font-size:13px}
.ps-table th{background:#f7f8fc}
.ps-btn{padding:9px 12px;border:0;border-radius:8px;color:white;cursor:pointer;font-weight:700}
.ps-yes{background:#15803d}.ps-no{background:#dc2626}
@media(max-width:600px){.ps-wrap{padding:14px}}
</style>

<div class="ps-wrap">
    <div class="ps-title">Persetujuan Peminjaman</div>
    <?php tampilkanFlashPetugas(); ?>

    <div class="ps-card">
        <table class="ps-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Peminjam</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Stok Tersedia</th>
                    <th>Tanggal Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($data && $data->num_rows): $no=1; ?>
                <?php while ($p=$data->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= e($p['nama_lengkap']) ?></td>
                        <td><?= e($p['nama_barang']) ?><br><small><?= e($p['kode_barang']) ?></small></td>
                        <td><?= (int)$p['jumlah'] ?></td>
                        <td><?= (int)$p['stok'] ?></td>
                        <td><?= e($p['tgl_pinjam']) ?></td>
                        <td><?= e($p['tgl_kembali_rencana']) ?></td>
                        <td>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Setujui pengajuan ini?')">
                                <input type="hidden" name="id_peminjaman" value="<?= (int)$p['id_peminjaman'] ?>">
                                <button class="ps-btn ps-yes" name="aksi" value="setujui">Setujui</button>
                            </form>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Tolak pengajuan ini?')">
                                <input type="hidden" name="id_peminjaman" value="<?= (int)$p['id_peminjaman'] ?>">
                                <button class="ps-btn ps-no" name="aksi" value="tolak">Tolak</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="8">Tidak ada pengajuan yang menunggu persetujuan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>