
<?php
require_once __DIR__ . '/fungsi.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlash('error', 'Nomor peminjaman tidak valid.');
    header('Location: /pinjamalat/peminjam/peminjaman_saya.php');
    exit;
}

$sql = "SELECT p.*, u.nama_lengkap, u.username, u.no_telp,
               b.kode_barang, b.barcode, b.nama_barang,
               k.nama_kategori,
               pg.tgl_kembali, pg.kondisi_kembali,
               pg.hari_terlambat, pg.denda
        FROM peminjaman p
        JOIN users u ON p.id_user = u.id_user
        JOIN barang b ON p.id_barang = b.id_barang
        LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
        LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
        WHERE p.id_peminjaman = ? AND p.id_user = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $id, $idPeminjam);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) {
    http_response_code(404);
    exit('Bukti peminjaman tidak ditemukan atau bukan milik akun ini.');
}

function tanggalStruk($tanggal)
{
    return $tanggal ? date('d-m-Y', strtotime($tanggal)) : '-';
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.st-wrap{padding:24px;background:#f4f6fb;color:#172b4d;min-height:100vh}
.st-paper{max-width:760px;margin:auto;background:white;border:1px solid #e5eaf1;border-radius:15px;padding:30px;box-shadow:0 5px 22px #172b4d0b}
.st-head{text-align:center;border-bottom:2px dashed #cbd5e1;padding-bottom:20px;margin-bottom:20px}
.st-head h2{margin:0 0 6px;font-size:24px}
.st-muted{color:#718096;font-size:13px}
.st-number{font-size:19px;font-weight:800;margin-top:12px}
.st-section{font-weight:800;margin:22px 0 10px}
.st-row{display:flex;justify-content:space-between;gap:15px;padding:10px 0;border-bottom:1px solid #edf0f5;font-size:14px}
.st-row span:first-child{color:#718096}
.st-row strong{text-align:right}
.st-status{display:inline-block;padding:6px 11px;border-radius:20px;background:#e6efff;color:#2458a6;font-size:12px}
.st-note{margin-top:20px;padding:14px;background:#f7f8fc;border-radius:10px;font-size:13px}
.st-actions{display:flex;justify-content:center;gap:10px;margin:20px auto;flex-wrap:wrap}
.st-btn{border:0;border-radius:9px;padding:11px 17px;background:#172b4d;color:white;text-decoration:none;cursor:pointer;font-weight:700}
.st-btn.light{background:#e9edf4;color:#172b4d}
@media(max-width:600px){.st-wrap{padding:12px}.st-paper{padding:18px}.st-row{font-size:12px}}
@media print{
    body{background:white!important}
    .sidebar,.st-actions,header,nav,footer{display:none!important}
    .main-area{margin:0!important;padding:0!important}
    .st-wrap{padding:0!important;background:white!important}
    .st-paper{box-shadow:none;border:0;border-radius:0;max-width:none;padding:10px}
}
</style>

<div class="st-wrap">
    <div class="st-actions">
        <button class="st-btn" onclick="window.print()">Cetak / Simpan PDF</button>
        <a class="st-btn light" href="/pinjamalat/peminjam/peminjaman_saya.php">Kembali ke Riwayat</a>
    </div>

    <div class="st-paper">
        <div class="st-head">
            <h2>BUKTI PEMINJAMAN ALAT</h2>
            <div class="st-muted">Sistem Informasi Peminjaman Alat</div>
            <div class="st-number">No. Bukti: PMJ-<?= str_pad((string)$data['id_peminjaman'],5,'0',STR_PAD_LEFT) ?></div>
            <div class="st-muted">Dicetak: <?= date('d-m-Y H:i') ?></div>
        </div>

        <div class="st-section">Identitas Peminjam</div>
        <div class="st-row"><span>Nama</span><strong><?= peminjamEscape($data['nama_lengkap']) ?></strong></div>
        <div class="st-row"><span>Username</span><strong><?= peminjamEscape($data['username']) ?></strong></div>
        <div class="st-row"><span>No. Telepon</span><strong><?= peminjamEscape($data['no_telp'] ?: '-') ?></strong></div>

        <div class="st-section">Informasi Barang</div>
        <div class="st-row"><span>Nama Barang</span><strong><?= peminjamEscape($data['nama_barang']) ?></strong></div>
        <div class="st-row"><span>Kode Barang</span><strong><?= peminjamEscape($data['kode_barang']) ?></strong></div>
        <div class="st-row"><span>Barcode</span><strong><?= peminjamEscape($data['barcode'] ?: '-') ?></strong></div>
        <div class="st-row"><span>Kategori</span><strong><?= peminjamEscape($data['nama_kategori'] ?: '-') ?></strong></div>
        <div class="st-row"><span>Jumlah</span><strong><?= (int)$data['jumlah'] ?> unit</strong></div>

        <div class="st-section">Jadwal Peminjaman</div>
        <div class="st-row"><span>Tanggal Pengajuan</span><strong><?= tanggalStruk($data['tgl_pengajuan']) ?></strong></div>
        <div class="st-row"><span>Tanggal Pinjam</span><strong><?= tanggalStruk($data['tgl_pinjam']) ?></strong></div>
        <div class="st-row"><span>Rencana Kembali</span><strong><?= tanggalStruk($data['tgl_kembali_rencana']) ?></strong></div>
        <div class="st-row"><span>Status</span><strong><span class="st-status"><?= peminjamEscape(ucfirst($data['status'])) ?></span></strong></div>

        <div class="st-section">Informasi Pengembalian</div>
        <div class="st-row"><span>Tanggal Dikembalikan</span><strong><?= tanggalStruk($data['tgl_kembali']) ?></strong></div>
        <div class="st-row"><span>Kondisi Barang</span><strong><?= peminjamEscape($data['kondisi_kembali'] ?: '-') ?></strong></div>
        <div class="st-row"><span>Hari Terlambat</span><strong><?= (int)($data['hari_terlambat'] ?? 0) ?> hari</strong></div>
        <div class="st-row"><span>Denda</span><strong><?= rupiahPeminjam((float)($data['denda'] ?? 0)) ?></strong></div>

        <div class="st-note">
            <strong>Catatan Peminjaman:</strong><br>
            <?= nl2br(peminjamEscape($data['catatan'] ?: '-')) ?>
        </div>

        <div style="text-align:center;margin-top:28px;font-size:12px;color:#718096">
            Dokumen ini merupakan bukti riwayat peminjaman yang tercatat di sistem PinjamAlat.
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
