
<?php
require_once __DIR__ . '/fungsi.php';

// =============================================
// AMBIL DATA PROFIL
// =============================================

$stmt = $conn->prepare("
    SELECT nama_lengkap, username, no_telp, role, status, created_at
    FROM users
    WHERE id_user = ?
    LIMIT 1
");

$stmt->bind_param("i", $idPeminjam);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die('Data profil tidak ditemukan.');
}

// =============================================
// PROSES UPDATE PROFIL
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama_lengkap'] ?? '');
    $telepon = trim($_POST['no_telp'] ?? '');

    if (
        $nama === '' ||
        strlen($nama) > 100 ||
        strlen($telepon) > 20
    ) {
        peminjamFlash(
            'Nama atau nomor telepon tidak valid.',
            'danger'
        );

    } elseif (
        $telepon !== '' &&
        !preg_match('/^[0-9+\-\s()]+$/', $telepon)
    ) {
        peminjamFlash(
            'Nomor telepon hanya boleh berisi angka dan tanda telepon.',
            'danger'
        );

    } else {

        $stmt = $conn->prepare("
            UPDATE users
            SET nama_lengkap = ?, no_telp = ?
            WHERE id_user = ?
        ");

        $stmt->bind_param(
            "ssi",
            $nama,
            $telepon,
            $idPeminjam
        );

        if ($stmt->execute()) {

            $_SESSION['nama_lengkap'] = $nama;

            $stmt->close();

            peminjamFlash(
                'Profil berhasil diperbarui.',
                'success'
            );

            header('Location: profil.php');
            exit;

        } else {

            $stmt->close();

            peminjamFlash(
                'Profil gagal diperbarui. Silakan coba lagi.',
                'danger'
            );
        }
    }
}

// =============================================
// HEADER
// =============================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<style>
.pr-page {
    min-height: 100vh;
    padding: 28px;
    background: #f4f6fb;
    color: #172b4d;
}

.pr-heading {
    margin-bottom: 24px;
}

.pr-heading h2 {
    margin: 0 0 7px;
    font-size: 25px;
    font-weight: 800;
}

.pr-heading p {
    margin: 0;
    color: #8993a5;
    font-size: 13px;
}

/* LAYOUT */
.pr-layout {
    display: grid;
    grid-template-columns: 310px minmax(0, 1fr);
    gap: 22px;
    align-items: start;
}

/* KARTU PROFIL */
.pr-card {
    overflow: hidden;
    background: #fff;
    border: 1px solid #e9edf5;
    border-radius: 18px;
    box-shadow: 0 5px 20px rgba(23,43,77,.04);
}

.pr-cover {
    height: 110px;
    background: linear-gradient(135deg, #172b4d, #426da5);
}

.pr-avatar-area {
    padding: 0 22px;
    margin-top: -43px;
}

.pr-avatar {
    display: flex;
    width: 82px;
    height: 82px;
    align-items: center;
    justify-content: center;
    border: 5px solid white;
    border-radius: 50%;
    background: #ede6fa;
    color: #172b4d;
    font-size: 32px;
    font-weight: 900;
}

.pr-user-info {
    padding: 15px 22px 22px;
}

.pr-user-info h3 {
    margin: 0 0 5px;
    font-size: 18px;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.pr-username {
    color: #8993a5;
    font-size: 12px;
}

.pr-divider {
    height: 1px;
    margin: 17px 0;
    background: #edf0f5;
}

.pr-detail {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 15px;
    font-size: 12px;
}

.pr-detail:last-child {
    margin-bottom: 0;
}

.pr-detail span:first-child {
    color: #8993a5;
}

.pr-detail strong {
    color: #172b4d;
    text-align: right;
}

.pr-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #e2f7eb;
    color: #218653;
    font-size: 10px;
    font-weight: 800;
}

/* FORM */
.pr-form-card {
    padding: 25px;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 18px;
    box-shadow: 0 5px 20px rgba(23,43,77,.04);
}

.pr-form-title {
    margin-bottom: 23px;
}

.pr-form-title h4 {
    margin: 0 0 6px;
    font-size: 17px;
    font-weight: 800;
}

.pr-form-title p {
    margin: 0;
    color: #8993a5;
    font-size: 12px;
}

.pr-label {
    display: block;
    margin-bottom: 8px;
    color: #526078;
    font-size: 12px;
    font-weight: 700;
}

.pr-input {
    width: 100%;
    min-height: 46px;
    padding: 11px 14px;
    border: 1px solid #e1e6ef;
    border-radius: 10px;
    outline: none;
    color: #172b4d;
    background: #fff;
    font-size: 13px;
    transition: .2s;
}

.pr-input:focus {
    border-color: #426da5;
    box-shadow: 0 0 0 3px rgba(66,109,165,.10);
}

.pr-input:disabled {
    background: #f4f6fb;
    color: #8993a5;
}

.pr-field {
    margin-bottom: 19px;
}

.pr-help {
    display: block;
    margin-top: 7px;
    color: #929bad;
    font-size: 10px;
}

.pr-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 25px;
}

.pr-btn {
    display: inline-flex;
    min-height: 43px;
    align-items: center;
    justify-content: center;
    padding: 10px 19px;
    border: none;
    border-radius: 10px;
    background: #172b4d;
    color: white;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.pr-btn:hover {
    background: #29466f;
    color: white;
}

.pr-btn-secondary {
    background: #f0f2f7;
    color: #526078;
}

.pr-btn-secondary:hover {
    background: #e3e7ef;
    color: #172b4d;
}

.pr-alert {
    margin-bottom: 18px;
    padding: 13px 16px;
    border-radius: 10px;
    font-size: 12px;
}

.pr-alert-success {
    background: #e2f7eb;
    color: #218653;
}

.pr-alert-danger {
    background: #ffe8e8;
    color: #c13d3d;
}

.pr-security {
    margin-top: 20px;
    padding: 15px;
    border-radius: 11px;
    background: #fff5d9;
    color: #87651b;
    font-size: 11px;
    line-height: 1.7;
}

@media(max-width: 850px) {
    .pr-layout {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {
    .pr-page {
        padding: 16px;
    }

    .pr-heading h2 {
        font-size: 22px;
    }

    .pr-form-card {
        padding: 18px;
    }
}
</style>

<div class="pr-page">

    <div class="pr-heading">
        <h2>Profil Saya</h2>
        <p>Kelola informasi pribadi dan identitas akun peminjamanmu.</p>
    </div>

    <?php tampilkanFlashPeminjam(); ?>

    <div class="pr-layout">

        <!-- KARTU INFORMASI PROFIL -->
        <div class="pr-card">

            <div class="pr-cover"></div>

            <div class="pr-avatar-area">
                <div class="pr-avatar">
                    <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
                </div>
            </div>

            <div class="pr-user-info">

                <h3>
                    <?= peminjamEscape($user['nama_lengkap']) ?>
                </h3>

                <div class="pr-username">
                    @<?= peminjamEscape($user['username']) ?>
                </div>

                <div class="pr-divider"></div>

                <div class="pr-detail">
                    <span>Role Akun</span>
                    <strong>
                        <?= peminjamEscape(ucfirst($user['role'])) ?>
                    </strong>
                </div>

                <div class="pr-detail">
                    <span>Status Akun</span>
                    <strong>
                        <span class="pr-status">
                            <?= peminjamEscape(ucfirst($user['status'])) ?>
                        </span>
                    </strong>
                </div>

                <div class="pr-detail">
                    <span>Nomor Telepon</span>
                    <strong>
                        <?= !empty($user['no_telp'])
                            ? peminjamEscape($user['no_telp'])
                            : '-' ?>
                    </strong>
                </div>

                <div class="pr-divider"></div>

                <div class="pr-detail">
                    <span>Terdaftar Sejak</span>
                    <strong>
                        <?= !empty($user['created_at'])
                            ? date('d-m-Y', strtotime($user['created_at']))
                            : '-' ?>
                    </strong>
                </div>

            </div>
        </div>

        <!-- FORM EDIT PROFIL -->
        <div class="pr-form-card">

            <div class="pr-form-title">
                <h4>✏️ Edit Informasi Profil</h4>
                <p>Perbarui nama lengkap dan nomor telepon akunmu.</p>
            </div>

            <form method="POST">

                <div class="pr-field">
                    <label class="pr-label">Nama Lengkap</label>

                    <input
                        type="text"
                        name="nama_lengkap"
                        class="pr-input"
                        maxlength="100"
                        required
                        value="<?= peminjamEscape($user['nama_lengkap']) ?>"
                        placeholder="Masukkan nama lengkap"
                    >
                </div>

                <div class="pr-field">
                    <label class="pr-label">Username</label>

                    <input
                        type="text"
                        class="pr-input"
                        readonly
                        disabled
                        value="<?= peminjamEscape($user['username']) ?>"
                    >

                    <small class="pr-help">
                        Username tidak dapat diubah melalui halaman profil.
                    </small>
                </div>

                <div class="pr-field">
                    <label class="pr-label">Nomor Telepon</label>

                    <input
                        type="text"
                        name="no_telp"
                        class="pr-input"
                        maxlength="20"
                        value="<?= peminjamEscape($user['no_telp'] ?? '') ?>"
                        placeholder="Contoh: 081234567890"
                    >

                    <small class="pr-help">
                        Masukkan nomor telepon yang masih aktif.
                    </small>
                </div>

                <div class="pr-field">
                    <label class="pr-label">Role Akun</label>

                    <input
                        type="text"
                        class="pr-input"
                        readonly
                        disabled
                        value="<?= peminjamEscape(ucfirst($user['role'])) ?>"
                    >
                </div>

                <div class="pr-actions">

                    <button type="submit" class="pr-btn">
                        💾 Simpan Perubahan
                    </button>

                    <a href="dashboard.php" class="pr-btn pr-btn-secondary">
                        Kembali
                    </a>

                </div>

            </form>

            <div class="pr-security">
                <strong>🔒 Informasi Keamanan</strong><br>
                Username dan role akun tidak dapat diubah oleh Peminjam.
                Jika terdapat kesalahan pada identitas akun, hubungi Admin.
            </div>

        </div>

    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
