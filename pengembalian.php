<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Pengembalian Barang';
$activeMenu = 'pengembalian';

$tarifDenda = 2000;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_pengembalian'])) {
    $idPeminjaman = (int)($_POST['id_peminjaman'] ?? 0);
    $kondisi = $_POST['kondisi_kembali'] ?? 'baik';
    $catatan = trim($_POST['catatan'] ?? '');
    $tanggalKembali = date('Y-m-d');

    if ($idPeminjaman <= 0 ||
        !in_array($kondisi, ['baik','rusak ringan','rusak berat'], true)) {
        $error = 'Data pengembalian tidak valid.';
    } else {
        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("
                SELECT id_peminjaman, id_barang, jumlah, tgl_kembali_rencana, status
                FROM peminjaman
                WHERE id_peminjaman=?
                FOR UPDATE
            ");
            $stmt->bind_param('i', $idPeminjaman);
            $stmt->execute();
            $p = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$p || $p['status'] !== 'disetujui') {
                throw new Exception('Peminjaman tidak ditemukan atau sudah dikembalikan.');
            }

            $rencana = new DateTime($p['tgl_kembali_rencana']);
            $aktual = new DateTime($tanggalKembali);
            $selisih = (int)$rencana->diff($aktual)->format('%r%a');
            $hariTerlambat = max(0, $selisih);
            $denda = $hariTerlambat * $tarifDenda;

            $idPetugas = getIdUser();

            $cek = $conn->prepare("
                SELECT id_pengembalian
                FROM pengembalian
                WHERE id_peminjaman=?
            ");
            $cek->bind_param('i', $idPeminjaman);
            $cek->execute();
            $sudahAda = $cek->get_result()->num_rows > 0;
            $cek->close();

            if ($sudahAda) {
                throw new Exception('Data pengembalian untuk peminjaman ini sudah ada.');
            }

            $insert = $conn->prepare("
                INSERT INTO pengembalian
                (id_peminjaman, id_petugas, tgl_kembali,
                 kondisi_kembali, hari_terlambat, denda, catatan)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $insert->bind_param(
                'iissids',
                $idPeminjaman,
                $idPetugas,
                $tanggalKembali,
                $kondisi,
                $hariTerlambat,
                $denda,
                $catatan
            );

            if (!$insert->execute()) {
                throw new Exception('Gagal menyimpan pengembalian.');
            }

            $insert->close();

            /*
             * Perubahan status peminjaman dan stok barang mengikuti
             * trigger trg_pengembalian_ai yang sudah dibuat di database.
             * Jangan menambah stok lagi di sini jika trigger sudah melakukannya.
             */

            $conn->commit();

            petugasFlash(
                'Pengembalian berhasil dicatat. Denda: ' . formatRupiahPetugas($denda)
            );
            header('Location: pengembalian.php');
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

$data = $conn->query("
    SELECT p.id_peminjaman, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana,
           u.nama_lengkap, b.nama_barang, b.kode_barang
    FROM peminjaman p
    JOIN users u ON p.id_user=u.id_user
    JOIN barang b ON p.id_barang=b.id_barang
    WHERE p.status='disetujui'
    AND NOT EXISTS (
        SELECT 1 FROM pengembalian k
        WHERE k.id_peminjaman=p.id_peminjaman
    )
    ORDER BY p.tgl_kembali_rencana ASC
");

$riwayat = $conn->query("
    SELECT k.*, p.id_peminjaman, u.nama_lengkap,
           b.nama_barang, b.kode_barang
    FROM pengembalian k
    JOIN peminjaman p ON k.id_peminjaman=p.id_peminjaman
    JOIN users u ON p.id_user=u.id_user
    JOIN barang b ON p.id_barang=b.id_barang
    ORDER BY k.tgl_kembali DESC
    LIMIT 20
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.pk-wrap{padding:24px}
.pk-title{font-size:25px;font-weight:800;color:#172B4D;margin-bottom:20px}
.pk-card{background:#fff;border:1px solid #e8eaf0;border-radius:16px;padding:20px;margin-bottom:20px}
.pk-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.pk-form label{display:block;font-size:13px;font-weight:700;margin-bottom:7px}
.pk-form input,.pk-form select,.pk-form textarea{width:100%;padding:11px;border:1px solid #dce1ea;border-radius:9px}
.pk-form textarea{min-height:70px}
.pk-btn{background:#172B4D;color:#fff;border:0;border-radius:9px;padding:11px 15px;cursor:pointer}
.pk-table{width:100%;border-collapse:collapse;min-width:750px}
.pk-table th,.pk-table td{padding:11px;border-bottom:1px solid #edf0f5;text-align:left;font-size:13px}
.pk-table th{background:#f7f8fc}
.pk-table-wrap{overflow-x:auto}
.pk-error{background:#fee2e2;color:#991b1b;padding:12px;border-radius:9px;margin-bottom:15px}
@media(max-width:650px){.pk-wrap{padding:14px}.pk-form{grid-template-columns:1fr}}
</style>

<div class="pk-wrap">
    <div class="pk-title">Pengembalian Barang</div>

    <?php tampilkanFlashPetugas(); ?>
    <?php if ($error): ?><div class="pk-error"><?= e($error) ?></div><?php endif; ?>

    <div class="pk-card">
        <h3>Proses Pengembalian</h3>
        <form method="POST" class="pk-form">
            <div>
                <label>Pilih Peminjaman</label>
                <select name="id_peminjaman" required>
                    <option value="">Pilih peminjaman</option>
                    <?php if ($data): while ($p=$data->fetch_assoc()): ?>
                        <option value="<?= (int)$p['id_peminjaman'] ?>">
                            #<?= (int)$p['id_peminjaman'] ?> -
                            <?= e($p['nama_lengkap']) ?> -
                            <?= e($p['nama_barang']) ?> (<?= (int)$p['jumlah'] ?>)
                        </option>
                    <?php endwhile; endif; ?>
                </select>
            </div>

            <div>
                <label>Kondisi Barang Saat Kembali</label>
                <select name="kondisi_kembali" required>
                    <option value="baik">Baik</option>
                    <option value="rusak ringan">Rusak Ringan</option>
                    <option value="rusak berat">Rusak Berat</option>
                </select>
            </div>

            <div style="grid-column:1/-1">
                <label>Catatan</label>
                <textarea name="catatan" placeholder="Catatan kondisi barang (opsional)"></textarea>
            </div>

            <div>
                <button class="pk-btn" name="proses_pengembalian" type="submit"
                    onclick="return confirm('Simpan data pengembalian ini?')">
                    Simpan Pengembalian
                </button>
            </div>
        </form>
        <p><small>Tarif keterlambatan: Rp2.000 per hari.</small></p>
    </div>

    <div class="pk-card">
        <h3>Riwayat Pengembalian Terbaru</h3>
        <div class="pk-table-wrap">
            <table class="pk-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Peminjam</th>
                        <th>Barang</th>
                        <th>Tanggal Kembali</th>
                        <th>Kondisi</th>
                        <th>Hari Terlambat</th>
                        <th>Denda</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($riwayat && $riwayat->num_rows): $no=1; ?>
                    <?php while ($r=$riwayat->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($r['nama_lengkap']) ?></td>
                            <td><?= e($r['nama_barang']) ?></td>
                            <td><?= e($r['tgl_kembali']) ?></td>
                            <td><?= e($r['kondisi_kembali']) ?></td>
                            <td><?= (int)$r['hari_terlambat'] ?> hari</td>
                            <td><?= formatRupiahPetugas($r['denda']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7">Belum ada pengembalian.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>