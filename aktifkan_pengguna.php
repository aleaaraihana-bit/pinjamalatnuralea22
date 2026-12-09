
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();

require_once __DIR__ . '/../config/koneksi.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = (int) ($_GET['id'] ?? $_POST['id_user'] ?? 0);

if ($id <= 0 || $id === getIdUser()) {
    setFlash('danger', 'ID pengguna tidak valid.');
    redirect('pengguna.php');
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_user, nama_lengkap, username, role, status, status_pengajuan
     FROM users
     WHERE id_user = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    setFlash('danger', 'Pengguna tidak ditemukan.');
    redirect('pengguna.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        setFlash('danger', 'Permintaan tidak valid.');
        redirect('pengguna.php');
    }

    // Akun dengan pengajuan ditolak atau menunggu tidak boleh
    // diaktifkan lewat tombol ini.
    if ($user['status_pengajuan'] !== 'disetujui') {
        setFlash('warning', 'Pengajuan akun belum disetujui. Periksa halaman Pengajuan Akun.');
        redirect('pengguna.php');
    }

    $update = mysqli_prepare(
        $conn,
        "UPDATE users
         SET status = 'aktif'
         WHERE id_user = ?
           AND status = 'nonaktif'
           AND status_pengajuan = 'disetujui'"
    );

    mysqli_stmt_bind_param($update, "i", $id);
    mysqli_stmt_execute($update);

    $berhasil = mysqli_stmt_affected_rows($update) > 0;
    mysqli_stmt_close($update);

    if ($berhasil) {
        setFlash('success', 'Akun pengguna berhasil diaktifkan kembali.');
    } else {
        setFlash('warning', 'Akun sudah aktif atau tidak mengalami perubahan.');
    }

    redirect('pengguna.php');
}

$judulHalaman = 'Aktifkan Pengguna';
$deskripsiHalaman = 'Konfirmasi pengaktifan kembali akun pengguna.';
$activeMenu = 'pengguna';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.activate-card {
    max-width: 550px;
    background: white;
    border: 1px solid #E9EDF3;
    border-radius: 18px;
    padding: 30px;
    text-align: center;
}

.activate-icon {
    width: 65px;
    height: 65px;
    background: #E4F5EC;
    color: #278A68;
    border-radius: 20px;
    display: grid;
    place-items: center;
    font-size: 25px;
    margin: 0 auto 18px;
}

.activate-card h2 {
    color: #172B4D;
    font-size: 19px;
    margin-bottom: 10px;
}

.activate-card p {
    color: #8792A5;
    font-size: 12px;
    line-height: 1.8;
}

.activate-actions {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 23px;
}

.activate-actions button,
.activate-actions a {
    padding: 12px 16px;
    border: none;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;
}

.btn-activate {
    background: #278A68;
    color: white;
}

.btn-back {
    background: #EDF0F5;
    color: #64748B;
}
</style>

<div class="activate-card">

    <div class="activate-icon">
        <i class="fa-solid fa-user-check"></i>
    </div>

    <h2>Aktifkan Kembali Akun?</h2>

    <p>
        Kamu akan mengaktifkan akun
        <strong><?= e($user['nama_lengkap']) ?></strong>
        dengan username
        <strong>@<?= e($user['username']) ?></strong>.
        <br><br>
        Pengguna dapat login kembali setelah akun diaktifkan.
    </p>

    <form method="POST">

        <input type="hidden" name="id_user" value="<?= $id ?>">

        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="activate-actions">

            <button type="submit" class="btn-activate">
                Ya, Aktifkan
            </button>

            <a href="pengguna.php" class="btn-back">
                Batalkan
            </a>

        </div>

    </form>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
