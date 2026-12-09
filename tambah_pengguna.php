
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();

require_once __DIR__ . '/../config/koneksi.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$nama = '';
$username = '';
$telepon = '';
$role = 'peminjam';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Permintaan tidak valid. Muat ulang halaman.';
    } else {
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $telepon = trim($_POST['no_telp'] ?? '');
        $role = $_POST['role'] ?? 'peminjam';
        $password = $_POST['password'] ?? '';
        $konfirmasi = $_POST['konfirmasi_password'] ?? '';

        if ($nama === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }

        if ($username === '' || !preg_match('/^[a-zA-Z0-9_.-]{4,30}$/', $username)) {
            $errors[] = 'Username harus 4-30 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau strip.';
        }

        if (!in_array($role, ['admin', 'petugas', 'peminjam'], true)) {
            $errors[] = 'Role pengguna tidak valid.';
        }

        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }

        if ($password !== $konfirmasi) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }

        if ($telepon !== '' && !preg_match('/^[0-9+ -]{8,20}$/', $telepon)) {
            $errors[] = 'Nomor telepon tidak valid.';
        }

        if (empty($errors)) {
            $cek = mysqli_prepare(
                $conn,
                "SELECT id_user FROM users WHERE username = ? LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "s", $username);
            mysqli_stmt_execute($cek);
            $hasilCek = mysqli_stmt_get_result($cek);

            if (mysqli_num_rows($hasilCek) > 0) {
                $errors[] = 'Username sudah digunakan.';
            }

            mysqli_stmt_close($cek);
        }

        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users
                (
                    nama_lengkap,
                    username,
                    password,
                    role,
                    role_diajukan,
                    status,
                    status_pengajuan,
                    no_telp,
                    tanggal_pengajuan,
                    disetujui_oleh,
                    tanggal_persetujuan
                )
                VALUES (?, ?, ?, ?, ?, 'aktif', 'disetujui', ?, NOW(), ?, NOW())"
            );

            $idAdmin = getIdUser();

            mysqli_stmt_bind_param(
                $stmt,
                "ssssssi",
                $nama,
                $username,
                $hash,
                $role,
                $role,
                $telepon,
                $idAdmin
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);

                setFlash('success', 'Pengguna baru berhasil ditambahkan.');
                redirect('pengguna.php');
            }

            $errors[] = 'Gagal menambahkan pengguna: ' . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

$judulHalaman = 'Tambah Pengguna';
$deskripsiHalaman = 'Buat akun baru untuk Admin, Petugas, atau Peminjam.';
$activeMenu = 'pengguna';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.form-card {
    max-width: 750px;
    background: white;
    border: 1px solid #E9EDF3;
    border-radius: 18px;
    padding: 25px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.form-group {
    margin-bottom: 17px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;
    color: #34435A;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 8px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #E3E8F0;
    border-radius: 10px;
    font: inherit;
    font-size: 12px;
    outline: none;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #8971C5;
}

.form-help {
    color: #8792A5;
    font-size: 10px;
    margin-top: 6px;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 10px;
}

.btn-save, .btn-cancel {
    border: none;
    padding: 12px 17px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
}

.btn-save {
    background: #172B4D;
    color: white;
}

.btn-cancel {
    background: #EDF0F5;
    color: #64748B;
}

.error-list {
    background: #FDEBEC;
    color: #B83D4B;
    padding: 13px 17px;
    border-radius: 10px;
    margin-bottom: 17px;
    font-size: 12px;
}

@media(max-width: 600px) {
    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }
}
</style>

<div class="form-card">

    <?php if (!empty($errors)): ?>
        <div class="error-list">
            <?php foreach ($errors as $error): ?>
                <div>• <?= e($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="form-grid">

            <div class="form-group full">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap"
                       value="<?= e($nama) ?>"
                       placeholder="Masukkan nama lengkap" required>
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username"
                       value="<?= e($username) ?>"
                       placeholder="Contoh: alea123" required>
            </div>

            <div class="form-group">
                <label>Nomor Telepon</label>
                <input type="text" name="no_telp"
                       value="<?= e($telepon) ?>"
                       placeholder="08xxxxxxxxxx">
            </div>

            <div class="form-group">
                <label>Role Pengguna</label>
                <select name="role" required>
                    <option value="peminjam" <?= $role === 'peminjam' ? 'selected' : '' ?>>Peminjam</option>
                    <option value="petugas" <?= $role === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password"
                       placeholder="Minimal 8 karakter" required>
            </div>

            <div class="form-group full">
                <label>Konfirmasi Password</label>
                <input type="password" name="konfirmasi_password"
                       placeholder="Ulangi password" required>
            </div>

        </div>

        <div class="form-actions">
            <button type="submit" class="btn-save">
                <i class="fa-solid fa-user-plus"></i> Simpan Pengguna
            </button>

            <a href="pengguna.php" class="btn-cancel">Kembali</a>
        </div>

    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
