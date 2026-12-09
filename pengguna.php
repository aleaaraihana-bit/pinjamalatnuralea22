
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();

require_once __DIR__ . '/../config/koneksi.php';

// ==========================================
// CSRF TOKEN
// ==========================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==========================================
// PERSIAPAN FILTER
// ==========================================

$cari = trim($_GET['cari'] ?? '');
$filterRole = $_GET['role'] ?? '';
$filterStatus = $_GET['status'] ?? '';

$roleValid = ['admin', 'petugas', 'peminjam'];
$statusValid = ['aktif', 'nonaktif'];

$where = [];
$params = [];
$types = '';

if ($cari !== '') {
    $where[] = "(nama_lengkap LIKE ? OR username LIKE ? OR no_telp LIKE ?)";
    $keyword = "%{$cari}%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;

    $types .= 'sss';
}

if (in_array($filterRole, $roleValid, true)) {
    $where[] = "role = ?";
    $params[] = $filterRole;
    $types .= 's';
}

if (in_array($filterStatus, $statusValid, true)) {
    $where[] = "status = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

// ==========================================
// QUERY DATA PENGGUNA
// ==========================================

$sql = "SELECT
            id_user,
            nama_lengkap,
            username,
            role,
            no_telp,
            status,
            status_pengajuan,
            created_at
        FROM users";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY id_user DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Gagal menyiapkan query: " . e(mysqli_error($conn)));
}

// Binding parameter secara aman
if (!empty($params)) {
    $bindParams = [$types];

    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }

    call_user_func_array(
        'mysqli_stmt_bind_param',
        array_merge([$stmt], $bindParams)
    );
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Gagal mengambil data pengguna: " . e(mysqli_stmt_error($stmt)));
}

// ==========================================
// STATISTIK PENGGUNA
// ==========================================

$statistik = [
    'total' => 0,
    'admin' => 0,
    'petugas' => 0,
    'peminjam' => 0,
    'menunggu' => 0
];

$queryStatistik = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(role = 'admin') AS admin,
        SUM(role = 'petugas') AS petugas,
        SUM(role = 'peminjam') AS peminjam,
        SUM(status_pengajuan = 'menunggu') AS menunggu
     FROM users"
);

if ($queryStatistik) {
    $statistik = array_merge(
        $statistik,
        mysqli_fetch_assoc($queryStatistik) ?: []
    );
}

// ==========================================
// PENGATURAN HALAMAN
// ==========================================

$judulHalaman = 'Manajemen Pengguna';
$deskripsiHalaman = 'Kelola akun Administrator, Petugas, dan Peminjam.';
$activeMenu = 'pengguna';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.user-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 23px;
}

.user-stat-card {
    background: #FFFFFF;
    border: 1px solid #E9EDF3;
    border-radius: 16px;
    padding: 19px;
    box-shadow: 0 5px 20px rgba(23,43,77,.035);
    transition: .2s;
}

.user-stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(23,43,77,.07);
}

.user-stat-icon {
    width: 39px;
    height: 39px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    margin-bottom: 13px;
}

.user-stat-card span {
    display: block;
    color: #8792A5;
    font-size: 11px;
    margin-bottom: 6px;
}

.user-stat-card h3 {
    color: #172B4D;
    font-size: 24px;
    font-weight: 800;
}

.purple { background: #EDE6FA; color: #8971C5; }
.blue { background: #E5EFFD; color: #4D79B9; }
.green { background: #E4F5EC; color: #278A68; }
.yellow { background: #FFF5D9; color: #B28A36; }

.user-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.user-filter {
    display: flex;
    align-items: center;
    gap: 9px;
    flex-wrap: wrap;
}

.user-filter input,
.user-filter select {
    padding: 11px 13px;
    border: 1px solid #E3E8F0;
    border-radius: 10px;
    font-family: inherit;
    font-size: 12px;
    outline: none;
    background: white;
    color: #34435A;
}

.user-filter input {
    min-width: 220px;
}

.user-filter input:focus,
.user-filter select:focus {
    border-color: #8971C5;
}

.btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: #172B4D;
    color: white;
    padding: 11px 15px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 700;
    border: none;
    cursor: pointer;
    font-family: inherit;
    text-decoration: none;
    transition: .2s;
}

.btn-primary:hover {
    background: #344F79;
    transform: translateY(-2px);
}

.btn-reset {
    color: #64748B;
    background: #EDF0F5;
}

.user-table-wrap {
    background: white;
    border: 1px solid #E9EDF3;
    border-radius: 17px;
    padding: 20px;
    overflow-x: auto;
}

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 17px;
}

.table-heading h3 {
    font-size: 15px;
    color: #172B4D;
}

.table-heading span {
    color: #8792A5;
    font-size: 11px;
}

.user-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

.user-table th {
    background: #F8F9FC;
    color: #8792A5;
    text-align: left;
    font-size: 10px;
    font-weight: 800;
    padding: 14px 12px;
    white-space: nowrap;
}

.user-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #EDF0F5;
    font-size: 12px;
    color: #34435A;
    vertical-align: middle;
}

.user-table tbody tr:hover {
    background: #FAFBFE;
}

.user-name {
    color: #172B4D;
    font-weight: 800;
}

.user-username {
    color: #8792A5;
    font-size: 10px;
    margin-top: 4px;
}

.role-label,
.status-label,
.approval-label {
    display: inline-block;
    padding: 6px 9px;
    border-radius: 8px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.role-admin {
    background: #EDE6FA;
    color: #765EB0;
}

.role-petugas {
    background: #E5EFFD;
    color: #4D79B9;
}

.role-peminjam {
    background: #FFF5D9;
    color: #94702B;
}

.status-aktif,
.approval-disetujui {
    background: #E4F5EC;
    color: #278A68;
}

.status-nonaktif,
.approval-ditolak {
    background: #FDEBEC;
    color: #C34E5A;
}

.approval-menunggu {
    background: #FFF5D9;
    color: #94702B;
}

.action-links {
    display: flex;
    align-items: center;
    gap: 7px;
    white-space: nowrap;
}

.action-links a,
.action-links button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 7px 9px;
    border-radius: 7px;
    background: #EDF3FC;
    color: #5476A8;
    font-family: inherit;
    font-size: 10px;
    font-weight: 800;
    border: none;
    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.action-links a:hover,
.action-links button:hover {
    opacity: .8;
}

.action-links form {
    display: inline-flex;
    margin: 0;
}

.action-links .danger {
    background: #FDEBEC;
    color: #C34E5A;
}

.action-links .success {
    background: #E4F5EC;
    color: #278A68;
}

.empty-table {
    text-align: center;
    padding: 40px 15px !important;
    color: #8792A5 !important;
}

.empty-table i {
    display: block;
    font-size: 30px;
    color: #8971C5;
    margin-bottom: 10px;
}

@media(max-width: 1100px) {
    .user-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 550px) {
    .user-stats {
        grid-template-columns: 1fr 1fr;
    }

    .user-filter {
        width: 100%;
    }

    .user-filter input {
        width: 100%;
    }
}
</style>

<!-- ==========================================
     STATISTIK PENGGUNA
========================================== -->

<section class="user-stats">

    <div class="user-stat-card">
        <div class="user-stat-icon purple">
            <i class="fa-solid fa-users"></i>
        </div>
        <span>Seluruh Pengguna</span>
        <h3><?= number_format((int)$statistik['total']) ?></h3>
    </div>

    <div class="user-stat-card">
        <div class="user-stat-icon blue">
            <i class="fa-solid fa-user-shield"></i>
        </div>
        <span>Administrator</span>
        <h3><?= number_format((int)$statistik['admin']) ?></h3>
    </div>

    <div class="user-stat-card">
        <div class="user-stat-icon green">
            <i class="fa-solid fa-user-tie"></i>
        </div>
        <span>Petugas</span>
        <h3><?= number_format((int)$statistik['petugas']) ?></h3>
    </div>

    <div class="user-stat-card">
        <div class="user-stat-icon yellow">
            <i class="fa-solid fa-user-clock"></i>
        </div>
        <span>Menunggu Persetujuan</span>
        <h3><?= number_format((int)$statistik['menunggu']) ?></h3>
    </div>

</section>

<!-- ==========================================
     PENCARIAN DAN FILTER
========================================== -->

<div class="user-toolbar">

    <form method="GET" class="user-filter">

        <input
            type="text"
            name="cari"
            placeholder="Cari nama, username, telepon..."
            value="<?= e($cari) ?>"
        >

        <select name="role">
            <option value="">Semua Role</option>
            <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>
                Admin
            </option>
            <option value="petugas" <?= $filterRole === 'petugas' ? 'selected' : '' ?>>
                Petugas
            </option>
            <option value="peminjam" <?= $filterRole === 'peminjam' ? 'selected' : '' ?>>
                Peminjam
            </option>
        </select>

        <select name="status">
            <option value="">Semua Status</option>
            <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>
                Aktif
            </option>
            <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>
                Nonaktif
            </option>
        </select>

        <button type="submit" class="btn-primary">
            <i class="fa-solid fa-magnifying-glass"></i>
            Cari
        </button>

        <a href="pengguna.php" class="btn-primary btn-reset">
            <i class="fa-solid fa-rotate-left"></i>
            Reset
        </a>

    </form>

    <a href="tambah_pengguna.php" class="btn-primary">
        <i class="fa-solid fa-user-plus"></i>
        Tambah Pengguna
    </a>

</div>

<!-- ==========================================
     TABEL PENGGUNA
========================================== -->

<section class="user-table-wrap">

    <div class="table-heading">

        <h3>
            <i class="fa-solid fa-address-book"></i>
            Daftar Pengguna
        </h3>

        <span>
            <?= number_format(mysqli_num_rows($result)) ?> data ditemukan
        </span>

    </div>

    <table class="user-table">

        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Pengguna</th>
                <th>No. Telepon</th>
                <th>Role</th>
                <th>Status Akun</th>
                <th>Persetujuan</th>
                <th>Tanggal Daftar</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php $no = 1; ?>

            <?php while ($user = mysqli_fetch_assoc($result)): ?>

                <?php
                    $role = $user['role'];
                    $status = $user['status'];
                    $pengajuan = $user['status_pengajuan'];

                    $roleClass = in_array($role, $roleValid, true)
                        ? 'role-' . $role
                        : '';

                    $statusClass = in_array($status, $statusValid, true)
                        ? 'status-' . $status
                        : '';

                    $approvalClass = in_array(
                        $pengajuan,
                        ['menunggu', 'disetujui', 'ditolak'],
                        true
                    ) ? 'approval-' . $pengajuan : '';
                ?>

                <tr>

                    <td><?= $no++ ?></td>

                    <td>
                        <div class="user-name">
                            <?= e($user['nama_lengkap']) ?>
                        </div>

                        <div class="user-username">
                            @<?= e($user['username']) ?>
                        </div>
                    </td>

                    <td><?= e($user['no_telp'] ?: '-') ?></td>

                    <td>
                        <span class="role-label <?= e($roleClass) ?>">
                            <?= e(ucfirst($role)) ?>
                        </span>
                    </td>

                    <td>
                        <span class="status-label <?= e($statusClass) ?>">
                            <?= e(ucfirst($status)) ?>
                        </span>
                    </td>

                    <td>
                        <span class="approval-label <?= e($approvalClass) ?>">
                            <?= e(ucfirst($pengajuan)) ?>
                        </span>
                    </td>

                    <td>
                        <?= e(
                            $user['created_at']
                                ? date('d-m-Y', strtotime($user['created_at']))
                                : '-'
                        ) ?>
                    </td>

                    <td>

                        <div class="action-links">

                            <!-- DETAIL -->
                            <a href="detail_pengguna.php?id=<?= (int)$user['id_user'] ?>">
                                <i class="fa-solid fa-eye"></i>
                                Detail
                            </a>

                            <!-- EDIT -->
                            <a href="edit_pengguna.php?id=<?= (int)$user['id_user'] ?>">
                                <i class="fa-solid fa-pen"></i>
                                Edit
                            </a>

                            <?php if ((int)$user['id_user'] !== getIdUser()): ?>

                                <?php if ($status === 'aktif'): ?>

                                    <!-- NONAKTIFKAN -->
                                    <form method="POST"
                                          action="hapus_pengguna.php"
                                          onsubmit="return confirm('Yakin ingin menonaktifkan pengguna ini?')">

                                        <input type="hidden"
                                               name="id_user"
                                               value="<?= (int)$user['id_user'] ?>">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e($_SESSION['csrf_token']) ?>">

                                        <button type="submit" class="danger">
                                            <i class="fa-solid fa-user-slash"></i>
                                            Nonaktifkan
                                        </button>

                                    </form>

                                <?php elseif (
                                    $status === 'nonaktif' &&
                                    $pengajuan === 'disetujui'
                                ): ?>

                                    <!-- AKTIFKAN KEMBALI -->
                                    <form method="POST"
                                          action="aktifkan_pengguna.php"
                                          onsubmit="return confirm('Aktifkan kembali akun ini?')">

                                        <input type="hidden"
                                               name="id_user"
                                               value="<?= (int)$user['id_user'] ?>">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e($_SESSION['csrf_token']) ?>">

                                        <button type="submit" class="success">
                                            <i class="fa-solid fa-user-check"></i>
                                            Aktifkan
                                        </button>

                                    </form>

                                <?php endif; ?>

                            <?php endif; ?>

                        </div>

                    </td>

                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="8" class="empty-table">
                    <i class="fa-solid fa-users-slash"></i>
                    <strong>Tidak ada pengguna ditemukan.</strong>
                    <br>
                    Coba ubah kata kunci atau filter pencarian.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</section>

<?php
mysqli_stmt_close($stmt);
require_once __DIR__ . '/../includes/footer.php';
?>
