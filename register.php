
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/koneksi.php';

hanyaTamu();

$pesan = '';
$nama = '';
$username = '';
$no_telp = '';
$role_diajukan = 'peminjam';

if (empty($_SESSION['csrf_register'])) {
    $_SESSION['csrf_register'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $nama = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $no_telp = trim($_POST['no_telp'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $role_diajukan = $_POST['role_diajukan'] ?? '';

    $daftarRole = ['admin', 'petugas', 'peminjam'];

    if (!hash_equals($_SESSION['csrf_register'], $token)) {
        $pesan = 'Permintaan tidak valid. Muat ulang halaman.';

    } elseif (
        $nama === '' || $username === '' || $no_telp === '' ||
        $password === '' || $konfirmasi === ''
    ) {
        $pesan = 'Semua kolom wajib diisi.';

    } elseif (!in_array($role_diajukan, $daftarRole, true)) {
        $pesan = 'Pilihan role tidak valid.';

    } elseif (strlen($nama) > 100 || strlen($username) > 50 ||
              strlen($no_telp) > 20) {
        $pesan = 'Data yang dimasukkan terlalu panjang.';

    } elseif (!preg_match('/^[a-zA-Z0-9_.]+$/', $username)) {
        $pesan = 'Username hanya boleh berisi huruf, angka, titik, dan garis bawah.';

    } elseif (!preg_match('/^[0-9+\-\s]+$/', $no_telp)) {
        $pesan = 'Nomor telepon tidak valid.';

    } elseif (strlen($password) < 8) {
        $pesan = 'Password minimal 8 karakter.';

    } elseif ($password !== $konfirmasi) {
        $pesan = 'Konfirmasi password tidak sesuai.';

    } else {

        // Periksa username
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users WHERE username = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);
        $ada = mysqli_num_rows($hasil) > 0;

        mysqli_stmt_close($cek);

        if ($ada) {
            $pesan = 'Username sudah digunakan. Silakan pilih username lain.';

        } else {

            $hashPassword = password_hash($password, PASSWORD_DEFAULT);

            // Role aktif sementara tetap peminjam.
            // Role yang dipilih disimpan di role_diajukan.
            $role = 'peminjam';
            $status = 'nonaktif';
            $status_pengajuan = 'menunggu';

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
                    tanggal_pengajuan
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssssss",
                $nama,
                $username,
                $hashPassword,
                $role,
                $role_diajukan,
                $status,
                $status_pengajuan,
                $no_telp
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);
                unset($_SESSION['csrf_register']);

                setFlash(
                    'success',
                    'Pendaftaran berhasil! Pengajuan role kamu sedang menunggu persetujuan administrator atau petugas.'
                );

                redirect('login.php');

            } else {
                $pesan = 'Pendaftaran gagal: ' . mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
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
<title>Daftar Akun | PinjamAlat</title>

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
    align-items: center;
    justify-content: center;
    padding: 25px;
}

.wrapper {
    width: 100%;
    max-width: 1050px;
    background: white;
    border-radius: 25px;
    overflow: hidden;
    display: grid;
    grid-template-columns: .85fr 1.15fr;
    box-shadow: 0 25px 70px rgba(0,0,0,.25);
}

.info {
    background: linear-gradient(145deg, #172B4D, #304D78);
    padding: 45px 40px;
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
    border-radius: 15px;
    background: #FFF5D9;
    color: #172B4D;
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
    margin-bottom: 20px;
}

.info-content h1 {
    font-size: 34px;
    line-height: 1.3;
    margin-bottom: 18px;
}

.info-content p {
    color: #D9E3F2;
    font-size: 14px;
    line-height: 1.8;
}

.benefits {
    display: grid;
    gap: 16px;
    margin-top: 30px;
}

.benefit {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
}

.benefit span {
    width: 32px;
    height: 32px;
    background: rgba(255,255,255,.13);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.info-footer {
    color: #C6D2E4;
    font-size: 11px;
}

.form-area {
    padding: 45px 55px;
}

.heading {
    margin-bottom: 25px;
}

.heading small {
    color: #8A83A8;
    font-weight: 700;
    letter-spacing: 1.5px;
}

.heading h2 {
    color: #172B4D;
    font-size: 29px;
    margin: 10px 0;
}

.heading p {
    color: #858B98;
    font-size: 13px;
}

.alert {
    background: #FFF0F0;
    border: 1px solid #FFD5D5;
    color: #B42318;
    padding: 13px;
    border-radius: 11px;
    font-size: 13px;
    margin-bottom: 18px;
}

.group {
    margin-bottom: 16px;
}

.group label {
    display: block;
    color: #344563;
    font-size: 13px;
    font-weight: 650;
    margin-bottom: 8px;
}

.group input,
.group select {
    width: 100%;
    height: 47px;
    border: 1.5px solid #E2E6ED;
    border-radius: 11px;
    padding: 0 13px;
    outline: none;
    color: #172B4D;
    background: #FCFCFE;
    font-size: 14px;
}

.group input:focus,
.group select:focus {
    border-color: #7D72B5;
    box-shadow: 0 0 0 4px rgba(125,114,181,.10);
}

.role-description {
    padding: 13px;
    background: #F5F2FC;
    border: 1px solid #E8E1F6;
    border-radius: 11px;
    color: #625A82;
    font-size: 12px;
    line-height: 1.6;
    margin-top: 9px;
}

.role-description strong {
    color: #514477;
}

.btn {
    width: 100%;
    height: 51px;
    background: #172B4D;
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 8px;
    transition: .25s;
}

.btn:hover {
    background: #304D78;
    transform: translateY(-2px);
}

.login-text {
    text-align: center;
    margin-top: 22px;
    font-size: 13px;
    color: #858B98;
}

.login-text a {
    color: #776AAE;
    text-decoration: none;
    font-weight: 700;
}

@media(max-width: 760px) {
    .wrapper {
        grid-template-columns: 1fr;
        max-width: 480px;
    }

    .info {
        padding: 28px;
    }

    .info-content {
        margin: 30px 0 10px;
    }

    .info-content h1 {
        font-size: 25px;
    }

    .benefits,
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
            <span class="tag">✦ Pendaftaran Pengguna</span>

            <h1>Bergabung dengan Sistem PinjamAlat.</h1>

            <p>
                Buat akun untuk mengakses sistem inventaris,
                mengajukan peminjaman, dan membantu pengelolaan
                alat serta barang sekolah.
            </p>

            <div class="benefits">
                <div class="benefit">
                    <span>✓</span>
                    Pengelolaan inventaris
                </div>
                <div class="benefit">
                    <span>✓</span>
                    Pengajuan peminjaman
                </div>
                <div class="benefit">
                    <span>✓</span>
                    Riwayat peminjaman
                </div>
            </div>
        </div>

        <div class="info-footer">
            © 2026 PinjamAlat
        </div>

    </section>

    <section class="form-area">

        <div class="heading">
            <small>BUAT AKUN BARU</small>
            <h2>Daftar Sekarang</h2>
            <p>Lengkapi data dan pilih role yang ingin diajukan.</p>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="alert"><?= e($pesan) ?></div>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_register']) ?>"
            >

            <div class="group">
                <label>Nama Lengkap</label>
                <input
                    type="text"
                    name="nama_lengkap"
                    placeholder="Masukkan nama lengkap"
                    value="<?= e($nama) ?>"
                    maxlength="100"
                    required
                >
            </div>

            <div class="group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Buat username"
                    value="<?= e($username) ?>"
                    maxlength="50"
                    required
                >
            </div>

            <div class="group">
                <label>Nomor Telepon</label>
                <input
                    type="tel"
                    name="no_telp"
                    placeholder="Contoh: 081234567890"
                    value="<?= e($no_telp) ?>"
                    maxlength="20"
                    required
                >
            </div>

            <div class="group">
                <label>Role yang Diajukan</label>

                <select name="role_diajukan" id="role_diajukan" required>
                    <option value="peminjam"
                        <?= $role_diajukan === 'peminjam' ? 'selected' : '' ?>>
                        Peminjam
                    </option>

                    <option value="petugas"
                        <?= $role_diajukan === 'petugas' ? 'selected' : '' ?>>
                        Petugas
                    </option>

                    <option value="admin"
                        <?= $role_diajukan === 'admin' ? 'selected' : '' ?>>
                        Admin
                    </option>
                </select>

                <div class="role-description" id="deskripsiRole">
                    <strong>Peminjam:</strong>
                    Mengajukan peminjaman dan melihat riwayat barang.
                </div>
            </div>

            <div class="group">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    minlength="8"
                    placeholder="Minimal 8 karakter"
                    required
                >
            </div>

            <div class="group">
                <label>Konfirmasi Password</label>
                <input
                    type="password"
                    name="konfirmasi_password"
                    minlength="8"
                    placeholder="Ulangi password"
                    required
                >
            </div>

            <button type="submit" class="btn">
                Kirim Pengajuan Akun →
            </button>

        </form>

        <div class="login-text">
            Sudah punya akun?
            <a href="login.php">Login di sini</a>
        </div>

    </section>

</div>

<script>
const pilihanRole = document.getElementById('role_diajukan');
const deskripsiRole = document.getElementById('deskripsiRole');

function ubahDeskripsiRole() {
    const role = pilihanRole.value;

    const deskripsi = {
        peminjam: '<strong>Peminjam:</strong> Mengajukan peminjaman dan melihat riwayat barang.',
        petugas: '<strong>Petugas:</strong> Mengelola pengajuan, persetujuan peminjaman, dan pengembalian barang.',
        admin: '<strong>Admin:</strong> Mengelola seluruh data, pengguna, inventaris, dan pengaturan sistem.'
    };

    deskripsiRole.innerHTML = deskripsi[role];
}

pilihanRole.addEventListener('change', ubahDeskripsiRole);
ubahDeskripsiRole();
</script>

</body>
</html>
