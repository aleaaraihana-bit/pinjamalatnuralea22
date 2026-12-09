
<?php
require_once __DIR__ . '/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pengembalian.php');
    exit;
}

$idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
$catatan = trim($_POST['catatan'] ?? '');

if ($idPeminjaman <= 0) {
    header('Location: pengembalian.php?pesan=gagal');
    exit;
}

$conn->begin_transaction();

try {
    // Pastikan peminjaman milik pengguna dan sudah disetujui.
    $stmt = $conn->prepare("
        SELECT id_peminjaman
        FROM peminjaman
        WHERE id_peminjaman = ?
          AND id_user = ?
          AND status = 'disetujui'
        FOR UPDATE
    ");
    $stmt->bind_param("ii", $idPeminjaman, $idPeminjam);
    $stmt->execute();
    $pinjaman = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$pinjaman) {
        throw new Exception('Peminjaman tidak ditemukan atau belum dapat dikembalikan.');
    }

    // Periksa pengajuan sebelumnya.
    $stmt = $conn->prepare("
        SELECT id_pengajuan, status
        FROM pengajuan_pengembalian
        WHERE id_peminjaman = ?
        FOR UPDATE
    ");
    $stmt->bind_param("i", $idPeminjaman);
    $stmt->execute();
    $pengajuan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($pengajuan && $pengajuan['status'] !== 'ditolak') {
        throw new Exception('Pengajuan pengembalian sudah pernah dibuat.');
    }

    if ($pengajuan) {
        // Pengajuan yang ditolak dapat diajukan kembali.
        $stmt = $conn->prepare("
            UPDATE pengajuan_pengembalian
            SET status = 'menunggu',
                tanggal_pengajuan = NOW(),
                catatan_peminjam = ?,
                catatan_petugas = NULL,
                diproses_oleh = NULL,
                tanggal_diproses = NULL
            WHERE id_pengajuan = ?
        ");
        $stmt->bind_param("si", $catatan, $pengajuan['id_pengajuan']);
    } else {
        $stmt = $conn->prepare("
            INSERT INTO pengajuan_pengembalian
                (id_peminjaman, id_user, catatan_peminjam)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iis", $idPeminjaman, $idPeminjam, $catatan);
    }

    if (!$stmt->execute()) {
        throw new Exception('Gagal menyimpan pengajuan pengembalian.');
    }

    $stmt->close();
    $conn->commit();

    header('Location: pengembalian.php?pesan=berhasil');
    exit;

} catch (Throwable $e) {
    $conn->rollback();

    error_log('Pengajuan pengembalian: ' . $e->getMessage());

    header('Location: pengembalian.php?pesan=gagal');
    exit;
}
