
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();

require_once __DIR__ . '/../config/koneksi.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT u.*,
            a.nama_lengkap AS nama_penyetuju
     FROM users u
     LEFT JOIN users a ON u.disetujui_oleh = a.id_user
     WHERE u.id_user = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    setFlash('danger', 'Data pengguna tidak ditemukan.');
    redirect('pengguna.php');
}

$judulHalaman = 'Detail Pengguna';
$deskripsiHalaman = 'Informasi lengkap akun pengguna PinjamAlat.';
$activeMenu = 'pengguna';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.detail-card {
    max-width: 850px;
    background: white;
    border: 1px solid #E9EDF3;
    border-radius: 18px;
    padding: 25px;
}

.detail-profile {
    display: flex;
    align-items: center;
    gap: 17px;
    padding-bottom: 23px;
    border-bottom: 1px solid #EDF0F5;
    margin-bottom: 20px;
}

.detail-avatar {
    width: 65px;
    height: 65px;
    background: #EDE6FA;
    color: #8971C5;
    border-radius: 19px;
    display: grid;
    place-items: center;
    font-size: 25px;
    font-weight: 800;
}

.detail-profile h2 {
    font-size: 18px;
    color: #172B4D;
    margin-bottom: 5px;
}

.detail-profile p {
    font-size: 12px;
    color: #8792A5;
}

.detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.detail-item {
    padding: 13px;
    background: #F8F9FC;
    border-radius: 12px;
}

.detail-item span {
    display: block;
    font-size: 10px;
    color: #8792A5;
    margin-bottom: 7px;
}

.detail-item strong {
    color: #172B4D;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.detail-actions {
    display: flex;
    gap: 10px;
    margin-top: 23px;
}

.detail-actions a {
    padding: 11px 15px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
}

.detail-edit {
    background: #172B4D;
    color: white;
}

.detail-back {
    background: #EDF0F5;
    color: #64748B;
}

@media(max-width: 600px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="detail-card">

    <div class="detail-profile">
        <div class="detail-avatar">
            <?= e(strtoupper(substr($user['nama_lengkap'], 0, 1))) ?>
        </div>

        <div>
            <h2><?= e($user['nama_lengkap']) ?></h2>
            <p>@<?= e($user['username']) ?></p>
        </div>
    </div>

    <div class="detail-grid">

        <div class="detail-item">
            <span>ID Pengguna</span>
            <strong>#<?= (int)$user['id_user'] ?></strong>
        </div>

        <div class="detail-item">
            <span>Nama Lengkap</span>
            <strong><?= e($user['nama_lengkap']) ?></strong>
        </div>

        <div class="detail-item">
            <span>Username</span>
            <strong><?= e($user['username']) ?></strong>
        </div>

        <div class="detail-item">
            <span>Nomor Telepon</span>
            <strong><?= e($user['no_telp'] ?: '-') ?></strong>
        </div>

        <div class="detail-item">
            <span>Role Akun</span>
            <strong><?= e(ucfirst($user['role'])) ?></strong>
        </div>

        <div class="detail-item">
            <span>Status Akun</span>
            <strong><?= e(ucfirst($user['status'])) ?></strong>
        </div>

        <div class="detail-item">
            <span>Role yang Diajukan</span>
            <strong><?= e(ucfirst($user['role_diajukan'])) ?></strong>
        </div>

        <div class="detail-item">
            <span>Status Pengajuan</span>
            <strong><?= e(ucfirst($user['status_pengajuan'])) ?></strong>
        </div>

        <div class="detail-item">
            <span>Tanggal Pendaftaran</span>
            <strong><?= e($user['created_at'] ?: '-') ?></strong>
        </div>

        <div class="detail-item">
            <span>Tanggal Persetujuan</span>
            <strong><?= e($user['tanggal_persetujuan'] ?: '-') ?></strong>
        </div>

        <div class="detail-item">
            <span>Disetujui Oleh</span>
            <strong><?= e($user['nama_penyetuju'] ?: '-') ?></strong>
        </div>

        <div class="detail-item">
            <span>Catatan Pengajuan</span>
            <strong><?= e($user['catatan_pengajuan'] ?: '-') ?></strong>
        </div>

    </div>

    <div class="detail-actions">

        <a href="edit_pengguna.php?id=<?= (int)$user['id_user'] ?>"
           class="detail-edit">
            <i class="fa-solid fa-pen"></i> Edit Pengguna
        </a>

        <a href="pengguna.php" class="detail-back">
            Kembali
        </a>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
