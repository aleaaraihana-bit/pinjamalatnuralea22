
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();

require_once __DIR__ . '/../config/koneksi.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_user, nama_lengkap, username, no_telp, role, status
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

$isAkunSendiri = $id === getIdUser();
$errors = [];

$nama = $user['nama_lengkap'];
$username = $user['username'];
$telepon = $user['no_telp'];
$role = $user['role'];
$status = $user['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Permintaan tidak valid.';
    } else {
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $telepon = trim($_POST['no_telp'] ?? '');

        if ($nama === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }

        if (!preg_match('/^[a-zA-Z0-9_.-]{4,30}$/', $username)) {
            $errors[] = 'Username tidak valid.';
        }

        if ($telepon !== '' && !preg_match('/^[0-9+ -]{8,20}$/', $telepon)) {
            $errors[] = 'Nomor telepon tidak valid.';
        }

        if (!$isAkunSendiri) {
            $role = $_POST['role'] ?? '';
            $status = $_POST['status'] ?? '';

            if (!in_array($role, ['admin', 'petugas', 'peminjam'], true)) {
                $errors[] = 'Role tidak valid.';
            }

            if (!in_array($status, ['aktif', 'nonaktif'], true)) {
                $errors[] = 'Status tidak valid.';
            }
        }

        if (empty($errors)) {
            $cek = mysqli_prepare(
                $conn,
                "SELECT id_user FROM users
                 WHERE username = ? AND id_user != ? LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "si", $username, $id);
            mysqli_stmt_execute($cek);

            if (mysqli_num_rows(mysqli_stmt_get_result($cek)) > 0) {
                $errors[] = 'Username sudah dipakai pengguna lain.';
            }

            mysqli_stmt_close($cek);
        }

        if (empty($errors)) {
            if ($isAkunSendiri) {
                $update = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET nama_lengkap = ?, username = ?, no_telp = ?
                     WHERE id_user = ?"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "sssi",
                    $nama,
                    $username,
                    $telepon,
                    $id
                );
            } else {
                $update = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET nama_lengkap = ?,
                         username = ?,
                         no_telp = ?,
                         role = ?,
                         role_diajukan = ?,
                         status = ?,
                         status_pengajuan = 'disetujui'
                     WHERE id_user = ?"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "ssssssi",
                    $nama,
                    $username,
                    $telepon,
                    $role,
                    $role,
                    $status,
                    $id
                );
            }

            if (mysqli_stmt_execute($update)) {
                mysqli_stmt_close($update);

                setFlash('success', 'Data pengguna berhasil diperbarui.');

                if ($isAkunSendiri) {
                    $_SESSION['nama_lengkap'] = $nama;
                    $_SESSION['username'] = $username;
                }

                redirect('pengguna.php');
            }

            $errors[] = 'Gagal memperbarui data: ' . mysqli_stmt_error($update);
            mysqli_stmt_close($update);
        }
    }
}

$judulHalaman = 'Edit Pengguna';
$deskripsiHalaman = 'Perbarui informasi akun pengguna.';
$activeMenu = 'pengguna';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.edit-card {
    max-width: 700px;
    background: white;
    border: 1px solid #E9EDF3;
    border-radius: 18px;
    padding: 25px;
}

.edit-group {
    margin-bottom: 17px;
}

.edit-group label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #34435A;
    margin-bottom: 8px;
}

.edit-group input,
.edit-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #E3E8F0;
    border-radius: 10px;
    font: inherit;
    font-size: 12px;
}

.edit-actions {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.edit-actions button,
.edit-actions a {
    padding: 12px 17px;
    border: none;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;
}

.edit-actions button {
    background: #172B4D;
    color: white;
}

.edit-actions a {
    background: #EDF0F5;
    color: #64748B;
}

.error-list {
    background: #FDEBEC;
    color: #B83D4B;
    padding: 13px;
    border-radius: 10px;
    margin-bottom: 17px;
    font-size: 12px;
}
</style>

<div class="edit-card">

    <?php if (!empty($errors)): ?>
        <div class="error-list">
            <?php foreach ($errors as $error): ?>
                <div>• <?= e($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($isAkunSendiri): ?>
        <div class="flash-message flash-warning">
            Kamu sedang mengedit akun sendiri. Role dan status akun tidak dapat diubah melalui halaman ini.
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="edit-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama_lengkap"
                   value="<?= e($nama) ?>" required>
        </div>

        <div class="edit-group">
            <label>Username</label>
            <input type="text" name="username"
                   value="<?= e($username) ?>" required>
        </div>

        <div class="edit-group">
            <label>Nomor Telepon</label>
            <input type="text" name="no_telp"
                   value="<?= e($telepon) ?>">
        </div>

        <?php if (!$isAkunSendiri): ?>

            <div class="edit-group">
                <label>Role</label>
                <select name="role" required>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="petugas" <?= $role === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                    <option value="peminjam" <?= $role === 'peminjam' ? 'selected' : '' ?>>Peminjam</option>
                </select>
            </div>

            <div class="edit-group">
                <label>Status Akun</label>
                <select name="status" required>
                    <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>

        <?php endif; ?>

        <div class="edit-actions">
            <button type="submit">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
            </button>

            <a href="pengguna.php">Kembali</a>
        </div>

    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
