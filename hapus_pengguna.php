
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();

require_once __DIR__ . '/../config/koneksi.php';

$id = (int) ($_GET['id'] ?? $_POST['id_user'] ?? 0);

if ($id <= 0 || $id === getIdUser()) {
    setFlash('danger', 'Pengguna tidak valid atau tidak dapat menonaktifkan akun sendiri.');
    redirect('pengguna.php');
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_user, nama_lengkap, username, status
     FROM users WHERE id_user = ? LIMIT 1"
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

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        setFlash('danger', 'Permintaan tidak valid.');
        redirect('pengguna.php');
    }

    $update = mysqli_prepare(
        $conn,
        "UPDATE users
         SET status = 'nonaktif'
         WHERE id_user = ? AND status = 'aktif'"
    );

    mysqli_stmt_bind_param($update, "i", $id);
    mysqli_stmt_execute($update);

    $berhasil = mysqli_stmt_affected_rows($update) > 0;
    mysqli_stmt_close($update);

    if ($berhasil) {
        setFlash('success', 'Akun pengguna berhasil dinonaktifkan.');
    } else {
        setFlash('warning', 'Akun sudah nonaktif atau tidak mengalami perubahan.');
    }

    redirect('pengguna.php');
}

$judulHalaman = 'Nonaktifkan Pengguna';
$deskripsiHalaman = 'Konfirmasi penonaktifan akun pengguna.';
$activeMenu = 'pengguna';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.confirm-card {
    max-width: 550px;
    background: white;
    border: 1px solid #E9EDF3;
    border-radius: 18px;
    padding: 30px;
    text-align: center;
}

.confirm-icon {
    width: 65px;
    height: 65px;
    background: #FDEBEC;
    color: #C34E5A;
    border-radius: 20px;
    display: grid;
    place-items: center;
    font-size: 25px;
    margin: 0 auto 18px;
}

.confirm-card h2 {
    color: #172B4D;
    font-size: 19px;
    margin-bottom: 10px;
}

.confirm-card p {
    color: #8792A5;
    font-size: 12px;
    line-height: 1.8;
}

.confirm-actions {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 23px;
}

.confirm-actions button,
.confirm-actions a {
    padding: 12px 16px;
    border: none;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;
}

.btn-danger {
    background: #C34E5A;
    color: white;
}

.btn-back {
    background: #EDF0F5;
    color: #64748B;
}
</style>

<div class="confirm-card">

    <div class="confirm-icon">
        <i class="fa-solid fa-user-slash"></i>
    </div>

    <h2>Nonaktifkan Akun?</h2>

    <p>
        Kamu akan menonaktifkan akun
        <strong><?= e($user['nama_lengkap']) ?></strong>
        dengan username
        <strong>@<?= e($user['username']) ?></strong>.
        <br><br>
        Akun tidak bisa digunakan untuk login, tetapi data dan
        riwayat peminjaman tetap tersimpan.
    </p>

    <form method="POST">

        <input type="hidden" name="id_user" value="<?= $id ?>">

        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION['csrf_token'] ?? '') ?>">

        <div class="confirm-actions">

            <button type="submit" class="btn-danger">
                Ya, Nonaktifkan
            </button>

            <a href="pengguna.php" class="btn-back">
                Batalkan
            </a>

        </div>

    </form>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
