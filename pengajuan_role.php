<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Pengajuan Role';
$activeMenu = 'pengajuan_role';

$data = $conn->query("
    SELECT u.id_user, u.nama_lengkap, u.username, u.role,
           u.role_diajukan, u.status_pengajuan,
           u.tanggal_pengajuan, u.catatan_pengajuan
    FROM users u
    WHERE u.status_pengajuan='menunggu'
    ORDER BY u.tanggal_pengajuan ASC
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.pr-wrap{padding:24px}
.pr-title{font-size:25px;font-weight:800;color:#172B4D;margin-bottom:20px}
.pr-card{background:#fff;border:1px solid #e8eaf0;border-radius:16px;padding:20px;overflow-x:auto}
.pr-table{width:100%;border-collapse:collapse;min-width:700px}
.pr-table th,.pr-table td{padding:12px;border-bottom:1px solid #edf0f5;text-align:left;font-size:13px}
.pr-table th{background:#f7f8fc}
.pr-badge{background:#fef3c7;color:#92400e;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:700}
@media(max-width:600px){.pr-wrap{padding:14px}}
</style>

<div class="pr-wrap">
    <div class="pr-title">Pengajuan Perubahan Role</div>

    <div class="pr-card">
        <p>
            Pengajuan perubahan role hanya dapat disetujui atau ditolak oleh Admin.
            Petugas dapat melihat daftar pengajuan yang masih menunggu.
        </p>

        <table class="pr-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role Saat Ini</th>
                    <th>Role Diajukan</th>
                    <th>Tanggal Pengajuan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($data && $data->num_rows): $no=1; ?>
                <?php while ($u=$data->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= e($u['nama_lengkap']) ?></td>
                        <td><?= e($u['username']) ?></td>
                        <td><?= e(ucfirst($u['role'])) ?></td>
                        <td><?= e(ucfirst($u['role_diajukan'])) ?></td>
                        <td><?= e($u['tanggal_pengajuan'] ?? '-') ?></td>
                        <td><span class="pr-badge">Menunggu</span></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">Tidak ada pengajuan role yang menunggu.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>