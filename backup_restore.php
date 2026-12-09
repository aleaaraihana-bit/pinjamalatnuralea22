<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();

require_once __DIR__ . '/../config/koneksi.php';

/* =====================================================
   KONFIGURASI DATABASE
   Sesuaikan jika username/password database berbeda.
===================================================== */
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'db_pinjamalat';

$mysqlBin = 'C:\\xampp\\mysql\\bin\\mysql.exe';
$dumpBin  = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';

$judulHalaman = 'Backup & Restore Database';
$deskripsiHalaman = 'Cadangkan dan pulihkan database sistem PinjamAlat.';
$activeMenu = 'backup_restore';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_backup'])) {
    $_SESSION['csrf_backup'] = bin2hex(random_bytes(32));
}

$pesan = '';
$jenisPesan = 'success';

/* =====================================================
   FUNGSI BANTU
===================================================== */
function backupEscape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function jumlahObjekDatabase($conn, $sql)
{
    $result = $conn->query($sql);

    if (!$result) {
        return 0;
    }

    $row = $result->fetch_row();
    return (int)($row[0] ?? 0);
}

function jalankanProsesDatabase($command, $inputFile = null, $outputFile = null)
{
    $descriptors = [
        0 => $inputFile
            ? ['file', $inputFile, 'r']
            : ['pipe', 'r'],

        1 => $outputFile
            ? ['file', $outputFile, 'w']
            : ['pipe', 'w'],

        2 => ['pipe', 'w']
    ];

    $process = proc_open($command, $descriptors, $pipes);

    if (!is_resource($process)) {
        return [
            'berhasil' => false,
            'error' => 'Tidak dapat menjalankan program database.'
        ];
    }

    if (!$inputFile) {
        fclose($pipes[0]);
    }

    if (!$outputFile) {
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
    } else {
        $output = '';
    }

    $error = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    $exitCode = proc_close($process);

    return [
        'berhasil' => $exitCode === 0,
        'output' => $output,
        'error' => $error,
        'exit_code' => $exitCode
    ];
}

/* =====================================================
   PROSES BACKUP DAN RESTORE
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_backup'], $token)) {
        $pesan = 'Permintaan tidak valid. Silakan muat ulang halaman.';
        $jenisPesan = 'danger';

    } elseif (!function_exists('proc_open')) {
        $pesan = 'Fitur proses database tidak tersedia pada konfigurasi PHP ini.';
        $jenisPesan = 'danger';

    } else {

        $aksi = $_POST['aksi'] ?? '';

        /* ================= BACKUP ================= */
        if ($aksi === 'backup') {

            if (!file_exists($dumpBin)) {
                $pesan = 'mysqldump.exe tidak ditemukan. Periksa lokasi XAMPP.';
                $jenisPesan = 'danger';

            } else {
                $folderTemp = sys_get_temp_dir();
                $fileTemp = tempnam($folderTemp, 'pinjamalat_backup_');
                $namaFile = 'backup_db_pinjamalat_' . date('Ymd_His') . '.sql';

                $command = escapeshellarg($dumpBin)
                    . ' --host=' . escapeshellarg($dbHost)
                    . ' --user=' . escapeshellarg($dbUser)
                    . ' --default-character-set=utf8mb4'
                    . ' --single-transaction'
                    . ' --routines'
                    . ' --triggers'
                    . ' --events'
                    . ' ' . escapeshellarg($dbName);

                if ($dbPass !== '') {
                    $command .= ' --password=' . escapeshellarg($dbPass);
                }

                $hasil = jalankanProsesDatabase(
                    $command,
                    null,
                    $fileTemp
                );

                if ($hasil['berhasil'] && file_exists($fileTemp) && filesize($fileTemp) > 0) {
                    if (ob_get_length()) {
                        ob_end_clean();
                    }

                    header('Content-Type: application/sql');
                    header('Content-Disposition: attachment; filename="' . $namaFile . '"');
                    header('Content-Length: ' . filesize($fileTemp));
                    header('Cache-Control: no-store, no-cache, must-revalidate');

                    readfile($fileTemp);
                    unlink($fileTemp);
                    exit;

                } else {
                    $pesan = 'Backup gagal. Periksa konfigurasi MySQL dan izin menjalankan mysqldump.';
                    $jenisPesan = 'danger';

                    if (file_exists($fileTemp)) {
                        unlink($fileTemp);
                    }
                }
            }
        }

        /* ================= RESTORE ================= */
        elseif ($aksi === 'restore') {

            if (!file_exists($mysqlBin)) {
                $pesan = 'mysql.exe tidak ditemukan. Periksa lokasi XAMPP.';
                $jenisPesan = 'danger';

            } elseif (empty($_POST['konfirmasi_restore'])) {
                $pesan = 'Centang konfirmasi sebelum melakukan restore.';
                $jenisPesan = 'danger';

            } elseif (
                !isset($_FILES['file_sql']) ||
                $_FILES['file_sql']['error'] !== UPLOAD_ERR_OK
            ) {
                $pesan = 'Pilih file backup SQL terlebih dahulu.';
                $jenisPesan = 'danger';

            } else {
                $file = $_FILES['file_sql'];
                $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                if ($ekstensi !== 'sql') {
                    $pesan = 'File harus berformat .sql.';
                    $jenisPesan = 'danger';

                } elseif ($file['size'] <= 0 || $file['size'] > 50 * 1024 * 1024) {
                    $pesan = 'Ukuran file harus lebih dari 0 dan maksimal 50 MB.';
                    $jenisPesan = 'danger';

                } else {
                    $command = escapeshellarg($mysqlBin)
                        . ' --host=' . escapeshellarg($dbHost)
                        . ' --user=' . escapeshellarg($dbUser)
                        . ' --default-character-set=utf8mb4'
                        . ' ' . escapeshellarg($dbName);

                    if ($dbPass !== '') {
                        $command .= ' --password=' . escapeshellarg($dbPass);
                    }

                    $hasil = jalankanProsesDatabase(
                        $command,
                        $file['tmp_name']
                    );

                    if ($hasil['berhasil']) {
                        $pesan = 'Restore database berhasil dijalankan.';
                        $jenisPesan = 'success';
                    } else {
                        $pesan = 'Restore gagal. Periksa file SQL, konfigurasi database, dan pesan error MySQL.';
                        $jenisPesan = 'danger';
                    }
                }
            }

        } else {
            $pesan = 'Aksi tidak dikenali.';
            $jenisPesan = 'danger';
        }
    }
}

/* =====================================================
   STATUS DATABASE
===================================================== */
$totalTabel = jumlahObjekDatabase($conn, "
    SELECT COUNT(*)
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_TYPE = 'BASE TABLE'
");

$totalView = jumlahObjekDatabase($conn, "
    SELECT COUNT(*)
    FROM information_schema.VIEWS
    WHERE TABLE_SCHEMA = DATABASE()
");

$totalFunction = jumlahObjekDatabase($conn, "
    SELECT COUNT(*)
    FROM information_schema.ROUTINES
    WHERE ROUTINE_SCHEMA = DATABASE()
    AND ROUTINE_TYPE = 'FUNCTION'
");

$totalProcedure = jumlahObjekDatabase($conn, "
    SELECT COUNT(*)
    FROM information_schema.ROUTINES
    WHERE ROUTINE_SCHEMA = DATABASE()
    AND ROUTINE_TYPE = 'PROCEDURE'
");

$totalTrigger = jumlahObjekDatabase($conn, "
    SELECT COUNT(*)
    FROM information_schema.TRIGGERS
    WHERE TRIGGER_SCHEMA = DATABASE()
");

$mysqlTersedia = file_exists($mysqlBin);
$dumpTersedia = file_exists($dumpBin);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.backup-content {
    padding: 25px;
    background: #f6f7fb;
    min-height: 85vh;
    color: #172b4d;
}

.backup-title {
    font-size: 25px;
    font-weight: 800;
    margin-bottom: 5px;
}

.backup-subtitle {
    font-size: 13px;
    color: #718096;
    margin-bottom: 22px;
}

.backup-status {
    background: #fff;
    border: 1px solid #e3e9e8;
    border-radius: 17px;
    margin-bottom: 20px;
    overflow: hidden;
}

.backup-status-head {
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.backup-status-head h3,
.backup-panel h3 {
    font-size: 17px;
    font-weight: 800;
    margin: 0 0 7px;
}

.backup-status-head p {
    font-size: 12px;
    color: #718096;
    margin: 0;
}

.backup-tools {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.backup-tool {
    background: #e0f7ef;
    color: #087f68;
    border: 1px solid #b6ebd9;
    border-radius: 20px;
    padding: 7px 11px;
    font-size: 11px;
    font-weight: 700;
}

.backup-counts {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    border-top: 1px solid #edf0f5;
}

.backup-count {
    padding: 20px 10px;
    text-align: center;
    border-right: 1px solid #edf0f5;
}

.backup-count:last-child {
    border-right: 0;
}

.backup-count strong {
    display: block;
    font-size: 27px;
    font-weight: 800;
    color: #172b4d;
}

.backup-count span {
    font-size: 10px;
    color: #718096;
    font-weight: 800;
    text-transform: uppercase;
}

.backup-columns {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.backup-panel {
    background: #fff;
    border: 1px solid #e3e9e8;
    border-radius: 17px;
    padding: 22px;
    min-width: 0;
}

.backup-panel-desc {
    font-size: 12px;
    color: #718096;
    margin-bottom: 18px;
}

.backup-checklist {
    display: grid;
    gap: 12px;
    margin: 18px 0;
    font-size: 12px;
    color: #526176;
}

.backup-checklist i {
    color: #16a47b;
    margin-right: 8px;
}

.backup-note {
    background: #f0f5f2;
    border-radius: 11px;
    padding: 13px;
    font-size: 11px;
    color: #718096;
    line-height: 1.7;
    margin: 18px 0;
}

.backup-warning {
    background: #fff9e9;
    border: 1px solid #f4d27b;
    color: #9a570d;
    border-radius: 11px;
    padding: 13px;
    font-size: 11px;
    line-height: 1.7;
    margin: 15px 0;
}

.backup-upload {
    display: block;
    padding: 27px 15px;
    border: 2px dashed #b8d5d1;
    background: #f0f8f6;
    border-radius: 12px;
    text-align: center;
    cursor: pointer;
    margin: 12px 0;
}

.backup-upload i {
    font-size: 25px;
    color: #718096;
    display: block;
    margin-bottom: 10px;
}

.backup-upload strong {
    display: block;
    font-size: 12px;
}

.backup-upload small {
    display: block;
    font-size: 10px;
    color: #8792a5;
    margin-top: 6px;
}

.backup-upload input {
    display: none;
}

.backup-confirm {
    display: flex;
    gap: 9px;
    align-items: flex-start;
    background: #fff0f1;
    color: #a52d48;
    border: 1px solid #ffd0d5;
    border-radius: 10px;
    padding: 12px;
    font-size: 11px;
    margin: 13px 0;
}

.backup-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 17px;
    border: 0;
    border-radius: 10px;
    background: #087f75;
    color: #fff;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
}

.backup-btn:hover {
    background: #066b63;
    color: #fff;
}

.backup-btn.restore {
    width: 100%;
    background: linear-gradient(90deg, #ed849d, #ffb77f);
}

.backup-btn:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.backup-alert {
    padding: 13px 16px;
    border-radius: 10px;
    margin-bottom: 18px;
    font-size: 12px;
}

.backup-alert.success {
    background: #dcfce7;
    color: #166534;
}

.backup-alert.danger {
    background: #fee2e2;
    color: #991b1b;
}

@media(max-width:850px) {
    .backup-columns {
        grid-template-columns: 1fr;
    }

    .backup-counts {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media(max-width:500px) {
    .backup-content {
        padding: 14px;
    }

    .backup-counts {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media print {
    .sidebar, .topbar, .app-sidebar, .backup-content {
        display: none !important;
    }
}
</style>

<div class="backup-content">

    <div class="backup-title">Backup & Restore Database</div>
    <div class="backup-subtitle">
        Cadangkan dan pulihkan tabel, data, view, routine, serta trigger database.
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="backup-alert <?= backupEscape($jenisPesan) ?>">
            <?= backupEscape($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- STATUS DATABASE -->
    <section class="backup-status">
        <div class="backup-status-head">
            <div>
                <h3>Status Database</h3>
                <p>Objek dihitung langsung dari INFORMATION_SCHEMA · <?= backupEscape($dbName) ?></p>
            </div>

            <div class="backup-tools">
                <span class="backup-tool">
                    <i class="fa-solid fa-circle"></i>
                    mysqldump.exe <?= $dumpTersedia ? 'tersedia' : 'tidak ditemukan' ?>
                </span>
                <span class="backup-tool">
                    <i class="fa-solid fa-circle"></i>
                    mysql.exe <?= $mysqlTersedia ? 'tersedia' : 'tidak ditemukan' ?>
                </span>
            </div>
        </div>

        <div class="backup-counts">
            <div class="backup-count">
                <strong><?= $totalTabel ?></strong>
                <span>Tabel</span>
            </div>
            <div class="backup-count">
                <strong><?= $totalView ?></strong>
                <span>View</span>
            </div>
            <div class="backup-count">
                <strong><?= $totalFunction ?></strong>
                <span>Function</span>
            </div>
            <div class="backup-count">
                <strong><?= $totalProcedure ?></strong>
                <span>Stored Procedure</span>
            </div>
            <div class="backup-count">
                <strong><?= $totalTrigger ?></strong>
                <span>Trigger</span>
            </div>
        </div>
    </section>

    <div class="backup-columns">

        <!-- BACKUP -->
        <section class="backup-panel">
            <h3>
                <i class="fa-solid fa-cloud-arrow-down" style="color:#087f75"></i>
                Backup Database
            </h3>

            <p class="backup-panel-desc">
                Unduh salinan database lengkap sebagai arsip pemulihan.
            </p>

            <div class="backup-checklist">
                <div><i class="fa-solid fa-circle-check"></i> Struktur tabel dan seluruh data</div>
                <div><i class="fa-solid fa-circle-check"></i> VIEW</div>
                <div><i class="fa-solid fa-circle-check"></i> Function dan Stored Procedure</div>
                <div><i class="fa-solid fa-circle-check"></i> Trigger dan Event</div>
            </div>

            <div class="backup-note">
                Backup mencakup routines, triggers, view, struktur, dan data.
                Simpan file SQL di lokasi yang aman.
            </div>

            <form method="POST">
                <input type="hidden" name="csrf_token"
                    value="<?= backupEscape($_SESSION['csrf_backup']) ?>">
                <input type="hidden" name="aksi" value="backup">

                <button type="submit" class="backup-btn"
                    <?= !$dumpTersedia ? 'disabled' : '' ?>>
                    <i class="fa-solid fa-download"></i>
                    Download Backup (.sql)
                </button>
            </form>
        </section>

        <!-- RESTORE -->
        <section class="backup-panel">
            <h3>
                <i class="fa-solid fa-triangle-exclamation" style="color:#e65b75"></i>
                Restore Database
            </h3>

            <p class="backup-panel-desc">
                Pulihkan database dari file dump SQL yang sudah tersedia.
            </p>

            <div class="backup-warning">
                <strong>Perhatian!</strong><br>
                Restore dapat menimpa data dan objek database saat ini.
                Jika proses gagal di tengah jalan, perubahan sebagian mungkin
                sudah terjadi. Buat backup terbaru sebelum melanjutkan.
            </div>

            <form method="POST" enctype="multipart/form-data" id="formRestore">
                <input type="hidden" name="csrf_token"
                    value="<?= backupEscape($_SESSION['csrf_backup']) ?>">
                <input type="hidden" name="aksi" value="restore">

                <label style="font-size:12px;font-weight:700">
                    File backup SQL
                </label>

                <label class="backup-upload" for="fileSql">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <strong id="namaFile">Pilih file .sql</strong>
                    <small>Maksimal ukuran file 50 MB</small>
                    <input type="file" name="file_sql" id="fileSql"
                        accept=".sql" required>
                </label>

                <label class="backup-confirm">
                    <input type="checkbox" name="konfirmasi_restore"
                        value="1" id="konfirmasiRestore" required>
                    <span>
                        Saya memahami bahwa proses restore dapat menimpa
                        data database saat ini.
                    </span>
                </label>

                <button type="submit" class="backup-btn restore"
                    id="tombolRestore" disabled>
                    <i class="fa-solid fa-rotate-left"></i>
                    Restore Database
                </button>
            </form>
        </section>

    </div>
</div>

<script>
const fileSql = document.getElementById('fileSql');
const namaFile = document.getElementById('namaFile');
const konfirmasi = document.getElementById('konfirmasiRestore');
const tombolRestore = document.getElementById('tombolRestore');
const formRestore = document.getElementById('formRestore');

function cekRestore() {
    tombolRestore.disabled = !(
        fileSql.files.length > 0 &&
        konfirmasi.checked
    );
}

fileSql.addEventListener('change', function () {
    namaFile.textContent = this.files.length
        ? this.files[0].name
        : 'Pilih file .sql';

    cekRestore();
});

konfirmasi.addEventListener('change', cekRestore);

formRestore.addEventListener('submit', function (event) {
    if (!confirm(
        'PERINGATAN: Restore dapat menimpa database saat ini. ' +
        'Pastikan kamu sudah memiliki backup terbaru. Lanjutkan?'
    )) {
        event.preventDefault();
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>