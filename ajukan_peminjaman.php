
<?php
require_once __DIR__ . '/fungsi.php';

// =============================================
// AMBIL DATA BARANG
// =============================================

$idBarang = (int) ($_GET['id_barang'] ?? $_POST['id_barang'] ?? 0);

if ($idBarang <= 0) {
    peminjamFlash('ID barang tidak valid.', 'danger');
    header('Location: katalog_barang.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT *
    FROM barang
    WHERE id_barang = ?
    LIMIT 1
");

$stmt->bind_param("i", $idBarang);
$stmt->execute();
$barang = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$barang) {
    peminjamFlash('Barang tidak ditemukan.', 'danger');
    header('Location: katalog_barang.php');
    exit;
}

// =============================================
// DATA AWAL FORM
// =============================================

$tglPinjam = date('Y-m-d');
$tglKembali = date('Y-m-d', strtotime('+3 days'));
$jumlah = 1;
$catatan = '';

$infoKuota = infoKuotaPeminjaman($conn, $idPeminjam);

// =============================================
// PROSES PENGAJUAN
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tglPinjam = trim($_POST['tgl_pinjam'] ?? '');
    $tglKembali = trim($_POST['tgl_kembali_rencana'] ?? '');

    $jumlahInput = filter_var(
        $_POST['jumlah'] ?? 1,
        FILTER_VALIDATE_INT
    );

    $catatan = trim($_POST['catatan'] ?? '');
    $jumlah = $jumlahInput === false ? 0 : $jumlahInput;

    // Validasi tanggal
    $tanggalSekarang = date('Y-m-d');
    $tanggalValid = false;

    if ($tglPinjam !== '' && $tglKembali !== '') {
        $datePinjam = DateTime::createFromFormat('!Y-m-d', $tglPinjam);
        $dateKembali = DateTime::createFromFormat('!Y-m-d', $tglKembali);

        $tanggalValid =
            $datePinjam !== false &&
            $dateKembali !== false &&
            $datePinjam->format('Y-m-d') === $tglPinjam &&
            $dateKembali->format('Y-m-d') === $tglKembali &&
            $tglPinjam >= $tanggalSekarang &&
            $tglKembali > $tglPinjam;
    }

    if ($jumlahInput === false || $jumlah < 1 || $jumlah > 10) {

        peminjamFlash(
            'Jumlah peminjaman harus antara 1 sampai 10.',
            'danger'
        );

    } elseif (strlen($catatan) > 255) {

        peminjamFlash(
            'Catatan maksimal 255 karakter.',
            'danger'
        );

    } elseif (!$tanggalValid) {

        peminjamFlash(
            'Tanggal peminjaman atau pengembalian tidak valid.',
            'danger'
        );

    } else {

        $conn->begin_transaction();

        try {

            // =============================================
            // 1. KUNCI DATA PENGGUNA
            // =============================================

            $kunciUser = $conn->prepare("
                SELECT id_user
                FROM users
                WHERE id_user = ?
                FOR UPDATE
            ");

            $kunciUser->bind_param("i", $idPeminjam);
            $kunciUser->execute();

            $userAda = $kunciUser->get_result()->fetch_assoc();
            $kunciUser->close();

            if (!$userAda) {
                throw new Exception(
                    'Data akun peminjam tidak ditemukan.'
                );
            }

            // =============================================
            // 2. CEK BATAS MAKSIMAL 3 PEMINJAMAN
            // =============================================

            $cekKuota = $conn->prepare("
                SELECT COUNT(*) AS total
                FROM peminjaman
                WHERE id_user = ?
                AND status IN ('menunggu', 'disetujui')
            ");

            $cekKuota->bind_param("i", $idPeminjam);
            $cekKuota->execute();

            $jumlahAktif = (int) $cekKuota
                ->get_result()
                ->fetch_assoc()['total'];

            $cekKuota->close();

            if ($jumlahAktif >= BATAS_PEMINJAMAN) {
                throw new Exception(
                    'Kuota peminjaman kamu sudah penuh. ' .
                    'Maksimal hanya 3 pengajuan atau peminjaman aktif. ' .
                    'Selesaikan peminjaman sebelumnya terlebih dahulu.'
                );
            }

            // =============================================
            // 3. KUNCI DAN PERIKSA STOK BARANG
            // =============================================

            $cekBarang = $conn->prepare("
                SELECT stok, kondisi
                FROM barang
                WHERE id_barang = ?
                FOR UPDATE
            ");

            $cekBarang->bind_param("i", $idBarang);
            $cekBarang->execute();

            $dataBarang = $cekBarang
                ->get_result()
                ->fetch_assoc();

            $cekBarang->close();

            if (!$dataBarang) {
                throw new Exception(
                    'Data barang tidak ditemukan.'
                );
            }

            if (strtolower(trim($dataBarang['kondisi'])) !== 'baik') {
                throw new Exception(
                    'Barang tidak dapat dipinjam karena kondisinya tidak baik.'
                );
            }

            if ((int) $dataBarang['stok'] < $jumlah) {
                throw new Exception(
                    'Stok barang tidak mencukupi. Stok tersedia: ' .
                    (int) $dataBarang['stok'] . ' unit.'
                );
            }

            // =============================================
            // 4. CEK PENGAJUAN BARANG YANG SAMA
            // =============================================

            $cekGanda = $conn->prepare("
                SELECT COUNT(*) AS total
                FROM peminjaman
                WHERE id_user = ?
                AND id_barang = ?
                AND status IN ('menunggu', 'disetujui')
            ");

            $cekGanda->bind_param(
                "ii",
                $idPeminjam,
                $idBarang
            );

            $cekGanda->execute();

            $adaPengajuan = (int) $cekGanda
                ->get_result()
                ->fetch_assoc()['total'];

            $cekGanda->close();

            if ($adaPengajuan > 0) {
                throw new Exception(
                    'Kamu masih memiliki pengajuan atau peminjaman aktif untuk barang ini.'
                );
            }

            // =============================================
            // 5. SIMPAN PENGAJUAN
            // =============================================

            $stmt = $conn->prepare("
                INSERT INTO peminjaman (
                    id_user,
                    id_barang,
                    jumlah,
                    tgl_pinjam,
                    tgl_kembali_rencana,
                    status,
                    catatan
                )
                VALUES (?, ?, ?, ?, ?, 'menunggu', ?)
            ");

            $stmt->bind_param(
                "iiisss",
                $idPeminjam,
                $idBarang,
                $jumlah,
                $tglPinjam,
                $tglKembali,
                $catatan
            );

            if (!$stmt->execute()) {
                throw new Exception(
                    'Gagal menyimpan pengajuan peminjaman.'
                );
            }

            $stmt->close();

            // =============================================
            // 6. COMMIT TRANSAKSI
            // =============================================

            $conn->commit();

            peminjamFlash(
                'Pengajuan berhasil dikirim. Silakan tunggu persetujuan Petugas.'
            );

            header('Location: peminjaman_saya.php');
            exit;

        } catch (Throwable $e) {

            $conn->rollback();

            peminjamFlash(
                $e->getMessage(),
                'danger'
            );
        }
    }

    // Perbarui informasi kuota setelah proses
    $infoKuota = infoKuotaPeminjaman($conn, $idPeminjam);
}

// =============================================
// STATUS BARANG TERBARU
// =============================================

$stmt = $conn->prepare("
    SELECT stok, kondisi
    FROM barang
    WHERE id_barang = ?
");

$stmt->bind_param("i", $idBarang);
$stmt->execute();

$stokTerbaru = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($stokTerbaru) {
    $barang['stok'] = $stokTerbaru['stok'];
    $barang['kondisi'] = $stokTerbaru['kondisi'];
}

// =============================================
// HEADER
// =============================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.ap-page {
    padding: 28px;
    min-height: 100vh;
    background: #f4f6fb;
    color: #172b4d;
}

.ap-heading {
    margin-bottom: 24px;
}

.ap-heading h2 {
    font-size: 25px;
    font-weight: 800;
    margin: 0 0 7px;
}

.ap-heading p {
    color: #8792a5;
    margin: 0;
    font-size: 14px;
}

.ap-layout {
    display: grid;
    grid-template-columns: minmax(0, .9fr) minmax(0, 1.4fr);
    gap: 22px;
    align-items: start;
}

.ap-product,
.ap-form-card {
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 18px;
    box-shadow: 0 5px 20px rgba(23,43,77,.05);
}

.ap-product {
    padding: 25px;
}

.ap-product-icon {
    width: 65px;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 18px;
    background: #e8effb;
    font-size: 31px;
    margin-bottom: 20px;
}

.ap-product h3 {
    color: #172b4d;
    font-size: 21px;
    font-weight: 800;
    margin-bottom: 8px;
}

.ap-code {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 8px;
    background: #f0f3f9;
    color: #63738d;
    font-size: 12px;
    font-weight: 700;
}

.ap-stock {
    margin-top: 23px;
    padding: 17px;
    border-radius: 13px;
    background: #f3f7ff;
}

.ap-stock small {
    display: block;
    color: #77839a;
    margin-bottom: 5px;
}

.ap-stock strong {
    font-size: 25px;
    color: #172b4d;
}

.ap-info {
    margin-top: 23px;
    padding: 15px;
    background: #fff6e5;
    color: #94651a;
    border-radius: 12px;
    font-size: 12px;
    line-height: 1.7;
}

.ap-quota {
    margin-top: 18px;
    padding: 16px;
    background: #eef4ff;
    border-radius: 12px;
    color: #526b91;
    font-size: 12px;
    line-height: 1.8;
}

.ap-quota strong {
    color: #172b4d;
}

.ap-quota-track {
    height: 8px;
    margin-top: 10px;
    overflow: hidden;
    background: #dce5f3;
    border-radius: 20px;
}

.ap-quota-progress {
    height: 100%;
    background: #5277ad;
    border-radius: 20px;
}

.ap-form-card {
    padding: 27px;
}

.ap-form-card h4 {
    font-size: 18px;
    font-weight: 800;
    margin-bottom: 7px;
}

.ap-form-desc {
    color: #8993a5;
    font-size: 13px;
    margin-bottom: 24px;
}

.ap-form-group {
    margin-bottom: 19px;
}

.ap-form-group label {
    display: block;
    margin-bottom: 8px;
    color: #42516b;
    font-size: 13px;
    font-weight: 700;
}

.ap-form-control {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dfe4ed;
    border-radius: 10px;
    color: #172b4d;
    background: #fff;
    font-size: 14px;
    outline: none;
}

.ap-form-control:focus {
    border-color: #526f9e;
    box-shadow: 0 0 0 3px rgba(82,111,158,.12);
}

.ap-form-hint {
    display: block;
    margin-top: 6px;
    color: #929bad;
    font-size: 11px;
}

.ap-actions {
    display: flex;
    gap: 10px;
    margin-top: 25px;
}

.ap-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    padding: 12px 20px;
    border: none;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}

.ap-btn-primary {
    background: #172b4d;
    color: white;
    flex: 1;
}

.ap-btn-primary:hover {
    background: #405b87;
    color: white;
}

.ap-btn-primary:disabled {
    background: #aab3c2;
    cursor: not-allowed;
}

.ap-btn-light {
    background: #edf0f6;
    color: #52617a;
}

.ap-btn-light:hover {
    background: #dfe5ef;
    color: #172b4d;
}

@media(max-width:850px) {
    .ap-layout {
        grid-template-columns: 1fr;
    }
}

@media(max-width:600px) {
    .ap-page {
        padding: 16px;
    }

    .ap-product,
    .ap-form-card {
        padding: 20px;
    }

    .ap-actions {
        flex-direction: column;
    }

    .ap-btn {
        width: 100%;
    }
}
</style>

<div class="ap-page">

    <div class="ap-heading">
        <h2>Ajukan Peminjaman</h2>
        <p>Lengkapi formulir berikut untuk mengajukan peminjaman barang.</p>
    </div>

    <?php tampilkanFlashPeminjam(); ?>

    <div class="ap-layout">

        <!-- INFORMASI BARANG -->
        <div class="ap-product">

            <div class="ap-product-icon">📦</div>

            <h3><?= peminjamEscape($barang['nama_barang']) ?></h3>

            <span class="ap-code">
                <?= peminjamEscape($barang['kode_barang']) ?>
            </span>

            <div class="ap-stock">
                <small>Stok tersedia</small>
                <strong><?= (int)$barang['stok'] ?> unit</strong>
            </div>

            <div class="ap-quota">
                <strong>Kuota Peminjaman</strong><br>

                Batas maksimal:
                <?= (int)$infoKuota['batas'] ?> pengajuan aktif<br>

                Sedang digunakan:
                <?= (int)$infoKuota['aktif'] ?><br>

                Sisa kuota:
                <?= (int)$infoKuota['sisa'] ?>

                <div class="ap-quota-track">
                    <div
                        class="ap-quota-progress"
                        style="width: <?= min(100, ($infoKuota['aktif'] / max(1, $infoKuota['batas'])) * 100) ?>%"
                    ></div>
                </div>
            </div>

            <div class="ap-info">
                <strong>Informasi:</strong><br>
                Pengajuan akan diperiksa oleh Petugas.
                Stok barang baru diproses ketika pengajuan disetujui.
            </div>

        </div>

        <!-- FORMULIR -->
        <div class="ap-form-card">

            <h4>Formulir Peminjaman</h4>

            <p class="ap-form-desc">
                Pastikan data yang kamu masukkan sudah benar.
            </p>

            <form method="POST">

                <input
                    type="hidden"
                    name="id_barang"
                    value="<?= $idBarang ?>"
                >

                <div class="ap-form-group">
                    <label>Jumlah Barang</label>

                    <input
                        type="number"
                        name="jumlah"
                        class="ap-form-control"
                        min="1"
                        max="<?= min(10, (int)$barang['stok']) ?>"
                        value="<?= (int)$jumlah ?>"
                        required
                    >

                    <small class="ap-form-hint">
                        Maksimal 10 unit dan tidak melebihi stok tersedia.
                    </small>
                </div>

                <div class="ap-form-group">
                    <label>Tanggal Pinjam</label>

                    <input
                        type="date"
                        name="tgl_pinjam"
                        class="ap-form-control"
                        min="<?= date('Y-m-d') ?>"
                        value="<?= peminjamEscape($tglPinjam) ?>"
                        required
                    >
                </div>

                <div class="ap-form-group">
                    <label>Rencana Tanggal Kembali</label>

                    <input
                        type="date"
                        name="tgl_kembali_rencana"
                        class="ap-form-control"
                        min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                        value="<?= peminjamEscape($tglKembali) ?>"
                        required
                    >
                </div>

                <div class="ap-form-group">
                    <label>Catatan (Opsional)</label>

                    <textarea
                        name="catatan"
                        class="ap-form-control"
                        rows="4"
                        maxlength="255"
                        placeholder="Tuliskan keperluan peminjaman..."
                    ><?= peminjamEscape($catatan) ?></textarea>
                </div>

                <div class="ap-actions">

                    <button
                        type="submit"
                        class="ap-btn ap-btn-primary"
                        <?= (
                            (int)$barang['stok'] < 1 ||
                            strtolower(trim($barang['kondisi'])) !== 'baik' ||
                            $infoKuota['penuh']
                        ) ? 'disabled' : '' ?>
                    >
                        Kirim Pengajuan
                    </button>

                    <a href="katalog_barang.php" class="ap-btn ap-btn-light">
                        Batal
                    </a>

                </div>

                <?php if ($infoKuota['penuh']): ?>
                    <div class="ap-info">
                        Kuota kamu sudah penuh. Selesaikan peminjaman aktif
                        terlebih dahulu sebelum mengajukan peminjaman baru.
                    </div>
                <?php endif; ?>

            </form>

        </div>

    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
