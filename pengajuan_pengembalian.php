
<?php
require_once __DIR__ . '/fungsi.php';

$idPetugasLogin = function_exists('getIdUser')
    ? (int) getIdUser()
    : (int) ($_SESSION['id_user'] ?? 0);

$pesan = '';
$jenisPesan = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPengajuan = (int) ($_POST['id_pengajuan'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $catatanPetugas = trim($_POST['catatan_petugas'] ?? '');
    $kondisi = $_POST['kondisi_kembali'] ?? 'baik';

    if ($idPengajuan <= 0 || !in_array($aksi, ['terima', 'tolak'], true)) {
        $pesan = 'Data pengajuan tidak valid.';
        $jenisPesan = 'danger';
    } elseif (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
        $pesan = 'Kondisi barang tidak valid.';
        $jenisPesan = 'danger';
    } else {
        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare("
                SELECT
                    pp.id_pengajuan,
                    pp.id_peminjaman,
                    pp.status AS status_pengajuan,
                    p.id_barang,
                    p.jumlah,
                    p.status AS status_peminjaman,
                    p.tgl_kembali_rencana
                FROM pengajuan_pengembalian pp
                JOIN peminjaman p
                    ON p.id_peminjaman = pp.id_peminjaman
                WHERE pp.id_pengajuan = ?
                FOR UPDATE
            ");
            $stmt->bind_param("i", $idPengajuan);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$data) {
                throw new Exception('Pengajuan pengembalian tidak ditemukan.');
            }

            if ($data['status_pengajuan'] !== 'menunggu') {
                throw new Exception('Pengajuan ini sudah diproses sebelumnya.');
            }

            if ($aksi === 'tolak') {
                $stmt = $conn->prepare("
                    UPDATE pengajuan_pengembalian
                    SET status = 'ditolak',
                        catatan_petugas = ?,
                        diproses_oleh = ?,
                        tanggal_diproses = NOW()
                    WHERE id_pengajuan = ?
                ");
                $stmt->bind_param(
                    "sii",
                    $catatanPetugas,
                    $idPetugasLogin,
                    $idPengajuan
                );
                $stmt->execute();
                $stmt->close();

                $pesan = 'Pengajuan pengembalian berhasil ditolak.';
            } else {
                if ($data['status_peminjaman'] !== 'disetujui') {
                    throw new Exception('Barang ini tidak sedang dalam status dipinjam.');
                }

                $stmt = $conn->prepare("
                    SELECT id_pengembalian
                    FROM pengembalian
                    WHERE id_peminjaman = ?
                    FOR UPDATE
                ");
                $stmt->bind_param("i", $data['id_peminjaman']);
                $stmt->execute();
                $sudahKembali = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($sudahKembali) {
                    throw new Exception('Data pengembalian barang ini sudah tercatat.');
                }

                $tanggalKembali = date('Y-m-d');
                $tanggalRencana = $data['tgl_kembali_rencana'];

                $selisih = (strtotime($tanggalKembali) - strtotime($tanggalRencana)) / 86400;
                $hariTerlambat = max(0, (int) floor($selisih));
                $denda = $hariTerlambat * 2000;

                $stmt = $conn->prepare("
                    INSERT INTO pengembalian
                    (
                        id_peminjaman,
                        id_petugas,
                        tgl_kembali,
                        kondisi_kembali,
                        hari_terlambat,
                        denda
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param(
                    "iissid",
                    $data['id_peminjaman'],
                    $idPetugasLogin,
                    $tanggalKembali,
                    $kondisi,
                    $hariTerlambat,
                    $denda
                );
                $stmt->execute();
                $stmt->close();

                // Trigger trg_pengembalian_ai otomatis:
                // 1. Menambah stok barang.
                // 2. Mengubah status peminjaman menjadi dikembalikan.
                // Jangan menambah stok atau mengubah status secara manual.

                $stmt = $conn->prepare("
                    UPDATE pengajuan_pengembalian
                    SET status = 'disetujui',
                        catatan_petugas = ?,
                        diproses_oleh = ?,
                        tanggal_diproses = NOW()
                    WHERE id_pengajuan = ?
                ");
                $stmt->bind_param(
                    "sii",
                    $catatanPetugas,
                    $idPetugasLogin,
                    $idPengajuan
                );
                $stmt->execute();
                $stmt->close();

                $pesan = 'Pengembalian berhasil dikonfirmasi. Stok dan status peminjaman telah diproses oleh trigger.';
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            $pesan = 'Gagal memproses pengajuan: ' . $e->getMessage();
            $jenisPesan = 'danger';
        }
    }
}

$stmt = $conn->prepare("
    SELECT
        pp.*,
        u.nama_lengkap,
        b.nama_barang,
        b.kode_barang,
        p.jumlah,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        p.status AS status_peminjaman
    FROM pengajuan_pengembalian pp
    JOIN peminjaman p
        ON p.id_peminjaman = pp.id_peminjaman
    JOIN users u
        ON u.id_user = pp.id_user
    JOIN barang b
        ON b.id_barang = p.id_barang
    ORDER BY
        CASE WHEN pp.status = 'menunggu' THEN 0 ELSE 1 END,
        pp.tanggal_pengajuan DESC
");
$stmt->execute();
$dataPengajuan = $stmt->get_result();
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<style>
.pk-container {
    padding: 24px;
}
.pk-title {
    font-size: 25px;
    font-weight: 700;
    margin-bottom: 6px;
}
.pk-subtitle {
    color: #777;
    margin-bottom: 22px;
}
.pk-card {
    background: #fff;
    border-radius: 14px;
    padding: 20px;
    box-shadow: 0 3px 15px rgba(0,0,0,.06);
    overflow-x: auto;
}
.pk-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}
.pk-table th,
.pk-table td {
    padding: 12px;
    border-bottom: 1px solid #eee;
    text-align: left;
    vertical-align: top;
}
.pk-table th {
    background: #f8f9fc;
    font-size: 13px;
}
.pk-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}
.pk-menunggu { background: #fff3cd; color: #856404; }
.pk-disetujui { background: #d1e7dd; color: #0f5132; }
.pk-ditolak { background: #f8d7da; color: #842029; }
.pk-form {
    min-width: 190px;
}
.pk-form select,
.pk-form textarea {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 7px;
    margin-bottom: 7px;
}
.pk-form textarea {
    min-height: 55px;
    resize: vertical;
}
.pk-btn {
    border: 0;
    padding: 8px 12px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: 600;
    margin: 2px;
}
.pk-terima { background: #198754; color: white; }
.pk-tolak { background: #dc3545; color: white; }
.pk-alert {
    padding: 12px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
}
.pk-alert.success { background: #d1e7dd; color: #0f5132; }
.pk-alert.danger { background: #f8d7da; color: #842029; }
.pk-empty {
    text-align: center;
    padding: 30px;
    color: #777;
}
</style>

<div class="pk-container">
    <div class="pk-title">Pengajuan Pengembalian Barang</div>
    <div class="pk-subtitle">
        Periksa pengajuan peminjam dan konfirmasi kondisi barang yang dikembalikan.
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="pk-alert <?= htmlspecialchars($jenisPesan) ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="pk-card">
        <table class="pk-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Peminjam</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Tanggal Pengajuan</th>
                    <th>Catatan Peminjam</th>
                    <th>Status</th>
                    <th>Proses Petugas</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($dataPengajuan->num_rows > 0): ?>
                <?php $no = 1; ?>
                <?php while ($row = $dataPengajuan->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                        <td>
                            <strong><?= htmlspecialchars($row['nama_barang']) ?></strong><br>
                            <small><?= htmlspecialchars($row['kode_barang']) ?></small>
                        </td>
                        <td><?= (int) $row['jumlah'] ?></td>
                        <td><?= htmlspecialchars($row['tanggal_pengajuan']) ?></td>
                        <td><?= htmlspecialchars($row['catatan_peminjam'] ?? '-') ?></td>
                        <td>
                            <?php
                            $status = $row['status'];
                            $class = $status === 'menunggu'
                                ? 'pk-menunggu'
                                : ($status === 'disetujui' ? 'pk-disetujui' : 'pk-ditolak');
                            ?>
                            <span class="pk-badge <?= $class ?>">
                                <?= htmlspecialchars(ucfirst($status)) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($status === 'menunggu'): ?>
                                <form method="POST" class="pk-form"
                                      onsubmit="return confirm('Yakin memproses pengajuan pengembalian ini?')">
                                    <input type="hidden" name="id_pengajuan"
                                           value="<?= (int) $row['id_pengajuan'] ?>">

                                    <label>Kondisi barang:</label>
                                    <select name="kondisi_kembali" required>
                                        <option value="baik">Baik</option>
                                        <option value="rusak ringan">Rusak ringan</option>
                                        <option value="rusak berat">Rusak berat</option>
                                    </select>

                                    <textarea name="catatan_petugas"
                                              placeholder="Catatan petugas (opsional)"></textarea>

                                    <button class="pk-btn pk-terima"
                                            type="submit" name="aksi" value="terima">
                                        Konfirmasi
                                    </button>

                                    <button class="pk-btn pk-tolak"
                                            type="submit" name="aksi" value="tolak">
                                        Tolak
                                    </button>
                                </form>
                            <?php else: ?>
                                <small>
                                    <?= htmlspecialchars($row['catatan_petugas'] ?? '-') ?>
                                </small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="pk-empty">
                        Belum ada pengajuan pengembalian barang.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
