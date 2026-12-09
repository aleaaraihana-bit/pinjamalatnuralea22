
<?php
require_once __DIR__ . '/fungsi.php';

wajibPetugas();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pengajuan.php');
    exit;
}

$idPeminjaman = (int)($_POST['id_peminjaman'] ?? 0);
$aksi = trim($_POST['aksi'] ?? '');

$idPetugas = function_exists('getIdUser')
    ? (int)getIdUser()
    : (int)($_SESSION['id_user'] ?? 0);

if ($idPeminjaman <= 0 || !in_array($aksi, ['setujui', 'tolak'], true) || $idPetugas <= 0) {
    header('Location: pengajuan.php?pesan=tidak_valid&jenis=danger');
    exit;
}

$conn->begin_transaction();

try {
    /*
     * Ambil pemilik pengajuan terlebih dahulu.
     */
    $stmt = $conn->prepare("
        SELECT id_user
        FROM peminjaman
        WHERE id_peminjaman = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $idPeminjaman);
    $stmt->execute();

    $pemilik = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$pemilik) {
        throw new Exception('tidak_valid');
    }

    $idPeminjam = (int)$pemilik['id_user'];

    /*
     * Kunci baris pengguna.
     * Ini membuat proses persetujuan untuk pengguna yang sama
     * berjalan bergantian, bukan bersamaan.
     */
    $stmt = $conn->prepare("
        SELECT id_user
        FROM users
        WHERE id_user = ?
        FOR UPDATE
    ");
    $stmt->bind_param("i", $idPeminjam);
    $stmt->execute();

    $userAda = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$userAda) {
        throw new Exception('tidak_valid');
    }

    /*
     * Kunci pengajuan yang akan diproses.
     */
    $stmt = $conn->prepare("
        SELECT id_peminjaman, id_user, id_barang, jumlah, status
        FROM peminjaman
        WHERE id_peminjaman = ?
          AND id_user = ?
        FOR UPDATE
    ");
    $stmt->bind_param("ii", $idPeminjaman, $idPeminjam);
    $stmt->execute();

    $pinjaman = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$pinjaman || $pinjaman['status'] !== 'menunggu') {
        throw new Exception('tidak_valid');
    }

    /*
     * PROSES TOLAK
     */
    if ($aksi === 'tolak') {

        $stmt = $conn->prepare("
            UPDATE peminjaman
            SET status = 'ditolak',
                id_petugas = ?
            WHERE id_peminjaman = ?
              AND status = 'menunggu'
        ");

        $stmt->bind_param("ii", $idPetugas, $idPeminjaman);

        if (!$stmt->execute() || $stmt->affected_rows !== 1) {
            throw new Exception('gagal');
        }

        $stmt->close();

        $conn->commit();

        header('Location: pengajuan.php?pesan=ditolak');
        exit;
    }

    /*
     * PROSES SETUJUI
     */

    /*
     * Hitung pinjaman yang sudah disetujui dan belum dikembalikan.
     * Pengajuan yang sedang diproses masih berstatus menunggu,
     * sehingga tidak dihitung dua kali.
     */
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM peminjaman
        WHERE id_user = ?
          AND status = 'disetujui'
    ");

    $stmt->bind_param("i", $idPeminjam);
    $stmt->execute();

    $totalAktif = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    /*
     * Jika sudah ada 3 pinjaman disetujui,
     * pengajuan baru tidak boleh disetujui.
     */
    if ($totalAktif >= 3) {
        throw new Exception('kuota');
    }

    /*
     * Kunci dan periksa stok barang.
     */
    $idBarang = (int)$pinjaman['id_barang'];
    $jumlah = (int)$pinjaman['jumlah'];

    $stmt = $conn->prepare("
        SELECT stok, kondisi
        FROM barang
        WHERE id_barang = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $idBarang);
    $stmt->execute();

    $barang = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$barang) {
        throw new Exception('gagal');
    }

    if (strtolower(trim($barang['kondisi'])) !== 'baik') {
        throw new Exception('gagal');
    }

    if ((int)$barang['stok'] < $jumlah) {
        throw new Exception('stok');
    }

    /*
     * Kurangi stok satu kali saat pengajuan disetujui.
     */
    $stmt = $conn->prepare("
        UPDATE barang
        SET stok = stok - ?
        WHERE id_barang = ?
          AND stok >= ?
          AND kondisi = 'baik'
    ");

    $stmt->bind_param("iii", $jumlah, $idBarang, $jumlah);

    if (!$stmt->execute() || $stmt->affected_rows !== 1) {
        throw new Exception('stok');
    }

    $stmt->close();

    /*
     * Ubah status pengajuan menjadi disetujui.
     */
    $stmt = $conn->prepare("
        UPDATE peminjaman
        SET status = 'disetujui',
            id_petugas = ?
        WHERE id_peminjaman = ?
          AND status = 'menunggu'
    ");

    $stmt->bind_param("ii", $idPetugas, $idPeminjaman);

    if (!$stmt->execute() || $stmt->affected_rows !== 1) {
        throw new Exception('gagal');
    }

    $stmt->close();

    $conn->commit();

    header('Location: pengajuan.php?pesan=disetujui');
    exit;

} catch (Throwable $e) {

    $conn->rollback();

    error_log('Proses pengajuan peminjaman: ' . $e->getMessage());

    $kodePesan = $e->getMessage();

    if (!in_array($kodePesan, ['kuota', 'stok', 'tidak_valid'], true)) {
        $kodePesan = 'gagal';
    }

    header('Location: pengajuan.php?pesan=' . urlencode($kodePesan) . '&jenis=danger');
    exit;
}
