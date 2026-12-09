
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/koneksi.php';

hanyaTamu();

$pesan = '';
$jenisPesan = 'danger';

if (empty($_SESSION['csrf_login'])) {
    $_SESSION['csrf_login'] = bin2hex(random_bytes(32));
}

$flash = getFlash();

if ($flash) {
    $pesan = $flash['pesan'];
    $jenisPesan = $flash['jenis'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!hash_equals($_SESSION['csrf_login'], $token)) {
        $pesan = 'Permintaan tidak valid. Silakan muat ulang halaman.';

    } elseif ($username === '' || $password === '') {
        $pesan = 'Username dan password wajib diisi.';

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_user, nama_lengkap, username, password,
                    role, role_diajukan, status, status_pengajuan
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$user) {
            $pesan = 'Username atau password salah.';

        } else {

            $hashDatabase = (string) $user['password'];
            $infoHash = password_get_info($hashDatabase);

            if ($infoHash['algo'] !== null) {
                $passwordBenar = password_verify(
                    $password,
                    $hashDatabase
                );
            } else {
                $passwordBenar = hash_equals(
                    strtolower($hashDatabase),
                    hash('sha256', $password)
                );
            }

            if (!$passwordBenar) {
                $pesan = 'Username atau password salah.';

            } elseif ($user['status_pengajuan'] === 'menunggu') {

                $pesan = 'Pengajuan akun kamu masih menunggu persetujuan. Silakan coba login kembali setelah disetujui.';
                $jenisPesan = 'warning';

            } elseif ($user['status_pengajuan'] === 'ditolak') {

                $pesan = 'Maaf, pengajuan akun kamu telah ditolak. Silakan hubungi administrator.';
                $jenisPesan = 'danger';

            } elseif ($user['status'] !== 'aktif') {

                $pesan = 'Akun kamu sedang tidak aktif. Hubungi administrator.';
                $jenisPesan = 'danger';

            } else {

                // Upgrade hash SHA2 lama menjadi password_hash
                if ($infoHash['algo'] === null) {

                    $hashBaru = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $update = mysqli_prepare(
                        $conn,
                        "UPDATE users SET password = ? WHERE id_user = ?"
                    );

                    mysqli_stmt_bind_param(
                        $update,
                        "si",
                        $hashBaru,
                        $user['id_user']
                    );

                    mysqli_stmt_execute($update);
                    mysqli_stmt_close($update);
                }

                // Pastikan role yang aktif valid
                $roleAktif = $user['role'];

                if (!in_array(
                    $roleAktif,
                    ['admin', 'petugas', 'peminjam'],
                    true
                )) {
                    $pesan = 'Role akun tidak valid. Hubungi administrator.';
                } else {

                    session_regenerate_id(true);

                    $_SESSION['id_user'] = (int) $user['id_user'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $roleAktif;

                    unset($_SESSION['csrf_login']);

                    redirectByRole();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | PinjamAlat</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body {
    min-height: 100vh;
    background: linear-gradient(135deg, #172B4D, #304D78);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
}

.wrapper {
    width: 100%;
    max-width: 1000px;
    min-height: 590px;
    background: white;
    border-radius: 25px;
    overflow: hidden;
    display: grid;
    grid-template-columns: 1fr 1fr;
    box-shadow: 0 25px 70px rgba(0,0,0,.25);
}

.info {
    background: linear-gradient(145deg, #172B4D, #304D78);
    padding: 50px 45px;
    color: white;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.brand {
    display: flex;
    align-items: center;
    gap: 13px;
}

.brand-icon {
    width: 48px;
    height: 48px;
    background: #FFF5D9;
    color: #172B4D;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
}

.brand h2 {
    font-size: 23px;
}

.brand p {
    font-size: 12px;
    color: #D9E3F2;
}

.info-content {
    margin: 50px 0;
}

.tag {
    display: inline-block;
    background: rgba(255,245,217,.16);
    color: #FFF5D9;
    padding: 9px 15px;
    border-radius: 30px;
    font-size: 12px;
    margin-bottom: 22px;
}

.info-content h1 {
    font-size: 35px;
    line-height: 1.3;
    margin-bottom: 18px;
}

.info-content p {
    color: #D9E3F2;
    font-size: 14px;
    line-height: 1.8;
}

.features {
    display: grid;
    gap: 15px;
    margin-top: 30px;
}

.feature {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
}

.feature span {
    width: 31px;
    height: 31px;
    border-radius: 10px;
    background: rgba(255,255,255,.13);
    display: flex;
    align-items: center;
    justify-content: center;
}

.info-footer {
    font-size: 11px;
    color: #C6D2E4;
}

.form-area {
    padding: 55px 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.heading {
    margin-bottom: 30px;
}

.heading small {
    color: #8A83A8;
    font-weight: 700;
    letter-spacing: 1.5px;
}

.heading h2 {
    font-size: 29px;
    color: #172B4D;
    margin: 12px 0;
}

.heading p {
    font-size: 13px;
    color: #858B98;
}

.alert {
    padding: 13px 15px;
    border-radius: 12px;
    font-size: 13px;
    margin-bottom: 20px;
    line-height: 1.6;
}

.alert-danger {
    background: #FFF0F0;
    color: #B42318;
    border: 1px solid #FFD5D5;
}

.alert-warning {
    background: #FFF5D9;
    color: #856404;
    border: 1px solid #F5E3A8;
}

.alert-success {
    background: #EAF8EF;
    color: #187A42;
    border: 1px solid #C8EBD4;
}

.group {
    margin-bottom: 21px;
}

.group label {
    display: block;
    color: #344563;
    font-size: 13px;
    font-weight: 650;
    margin-bottom: 9px;
}

.input-box {
    position: relative;
}

.input-box input {
    width: 100%;
    height: 51px;
    border: 1.5px solid #E2E6ED;
    border-radius: 12px;
    padding: 0 15px;
    outline: none;
    font-size: 14px;
    color: #172B4D;
    background: #FCFCFE;
}

.input-box input:focus {
    border-color: #7D72B5;
    box-shadow: 0 0 0 4px rgba(125,114,181,.10);
}

.password-input {
    padding-right: 48px !important;
}

.toggle-password {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: none;
    cursor: pointer;
    color: #858B98;
    font-size: 17px;
}

.btn-login {
    width: 100%;
    height: 52px;
    border: none;
    border-radius: 12px;
    background: #172B4D;
    color: white;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 8px;
    transition: .25s;
}

.btn-login:hover {
    background: #304D78;
    transform: translateY(-2px);
}

.register-text {
    text-align: center;
    color: #858B98;
    font-size: 13px;
    margin-top: 25px;
}

.register-text a {
    color: #776AAE;
    text-decoration: none;
    font-weight: 700;
}

.note {
    margin-top: 25px;
    padding: 13px;
    background: #F5F2FC;
    border: 1px solid #E8E1F6;
    border-radius: 12px;
    color: #625A82;
    font-size: 12px;
    line-height: 1.6;
}

@media(max-width:760px) {
    .wrapper {
        grid-template-columns: 1fr;
        max-width: 470px;
    }

    .info {
        padding: 30px;
    }

    .info-content {
        margin: 30px 0 10px;
    }

    .info-content h1 {
        font-size: 25px;
    }

    .features,
    .info-footer {
        display: none;
    }

    .form-area {
        padding: 35px 28px;
    }
}
</style>
</head>

<body>

<div class="wrapper">

    <section class="info">

        <div class="brand">
            <div class="brand-icon">▣</div>
            <div>
                <h2>PinjamAlat</h2>
                <p>Sistem Informasi Peminjaman Barang</p>
            </div>
        </div>

        <div class="info-content">

            <span class="tag">✦ Selamat Datang</span>

            <h1>Kelola Peminjaman Alat dengan Lebih Mudah.</h1>

            <p>
                Akses sistem inventaris untuk mengelola barang,
                pengajuan peminjaman, persetujuan, dan pengembalian
                secara terstruktur.
            </p>

            <div class="features">
                <div class="feature">
                    <span>✓</span>
                    Data inventaris terorganisir
                </div>

                <div class="feature">
                    <span>✓</span>
                    Proses peminjaman tercatat
                </div>

                <div class="feature">
                    <span>✓</span>
                    Hak akses berdasarkan role
                </div>
            </div>

        </div>

        <div class="info-footer">
            © 2026 PinjamAlat
        </div>

    </section>

    <section class="form-area">

        <div class="heading">
            <small>AKSES PENGGUNA</small>
            <h2>Masuk ke Akun</h2>
            <p>Masukkan username dan password untuk melanjutkan.</p>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-<?= e($jenisPesan) ?>">
                <?= e($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_login']) ?>"
            >

            <div class="group">
                <label for="username">Username</label>

                <div class="input-box">
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Masukkan username"
                        value="<?= e($_POST['username'] ?? '') ?>"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>
            </div>

            <div class="group">
                <label for="password">Password</label>

                <div class="input-box">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="password-input"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                    >◉</button>
                </div>
            </div>

            <button type="submit" class="btn-login">
                Masuk Sekarang →
            </button>

        </form>

        <div class="register-text">
            Belum memiliki akun?
            <a href="register.php">Daftar sekarang</a>
        </div>

        <div class="note">
            <strong>Informasi:</strong><br>
            Akun yang baru didaftarkan harus menunggu persetujuan
            sebelum dapat digunakan untuk masuk ke sistem.
        </div>

    </section>

</div>

<script>
function togglePassword() {
    const input = document.getElementById('password');

    input.type = input.type === 'password'
        ? 'text'
        : 'password';
}
</script>

</body>
</html>
