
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
// FUNGSI NOTIFIKASI
// ==========================================

$pesan = '';
$jenisPesan = '';

function kembaliKategori(): void
{
    header('Location: kategori.php');
    exit;
}

// ==========================================
// PROSES TAMBAH, EDIT, DAN HAPUS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        setFlash('danger', 'Permintaan tidak valid. Silakan coba kembali.');
        kembaliKategori();
    }

    // TAMBAH KATEGORI
    if (isset($_POST['tambah'])) {

        $nama = trim($_POST['nama_kategori'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($nama === '') {
            setFlash('danger', 'Nama kategori wajib diisi.');
            kembaliKategori();
        }

        if (mb_strlen($nama) > 50 || mb_strlen($deskripsi) > 255) {
            setFlash('danger', 'Nama maksimal 50 karakter dan deskripsi maksimal 255 karakter.');
            kembaliKategori();
        }

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)"
        );

        mysqli_stmt_bind_param($stmt, "ss", $nama, $deskripsi);

        if (mysqli_stmt_execute($stmt)) {
            setFlash('success', 'Kategori berhasil ditambahkan.');
        } else {
            if (mysqli_stmt_errno($stmt) === 1062) {
                setFlash('danger', 'Nama kategori sudah digunakan.');
            } else {
                setFlash('danger', 'Gagal menambahkan kategori.');
            }
        }

        mysqli_stmt_close($stmt);
        kembaliKategori();
    }

    // EDIT KATEGORI
    if (isset($_POST['edit'])) {

        $id = (int)($_POST['id_kategori'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($id <= 0 || $nama === '') {
            setFlash('danger', 'Data kategori tidak valid.');
            kembaliKategori();
        }

        if (mb_strlen($nama) > 50 || mb_strlen($deskripsi) > 255) {
            setFlash('danger', 'Nama maksimal 50 karakter dan deskripsi maksimal 255 karakter.');
            kembaliKategori();
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE kategori
             SET nama_kategori = ?, deskripsi = ?
             WHERE id_kategori = ?"
        );

        mysqli_stmt_bind_param($stmt, "ssi", $nama, $deskripsi, $id);

        if (mysqli_stmt_execute($stmt)) {
            if (mysqli_stmt_affected_rows($stmt) >= 0) {
                setFlash('success', 'Kategori berhasil diperbarui.');
            } else {
                setFlash('danger', 'Kategori gagal diperbarui.');
            }
        } else {
            if (mysqli_stmt_errno($stmt) === 1062) {
                setFlash('danger', 'Nama kategori sudah digunakan.');
            } else {
                setFlash('danger', 'Gagal memperbarui kategori.');
            }
        }

        mysqli_stmt_close($stmt);
        kembaliKategori();
    }

    // HAPUS KATEGORI
    if (isset($_POST['hapus'])) {

        $id = (int)($_POST['id_kategori'] ?? 0);

        if ($id <= 0) {
            setFlash('danger', 'ID kategori tidak valid.');
            kembaliKategori();
        }

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM kategori WHERE id_kategori = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            if (mysqli_stmt_affected_rows($stmt) > 0) {
                setFlash('success', 'Kategori berhasil dihapus.');
            } else {
                setFlash('warning', 'Kategori tidak ditemukan.');
            }
        } else {
            if (mysqli_stmt_errno($stmt) === 1451) {
                setFlash(
                    'danger',
                    'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.'
                );
            } else {
                setFlash('danger', 'Gagal menghapus kategori.');
            }
        }

        mysqli_stmt_close($stmt);
        kembaliKategori();
    }
}

// ==========================================
// NOTIFIKASI
// ==========================================

$flash = getFlash();

if ($flash) {
    $pesan = $flash['pesan'];
    $jenisPesan = $flash['jenis'];
}

// ==========================================
// PENCARIAN KATEGORI
// ==========================================

$cari = trim($_GET['cari'] ?? '');

$sql = "SELECT
            k.id_kategori,
            k.nama_kategori,
            k.deskripsi,
            COUNT(b.id_barang) AS jumlah_barang
        FROM kategori k
        LEFT JOIN barang b ON b.id_kategori = k.id_kategori";

if ($cari !== '') {
    $sql .= " WHERE k.nama_kategori LIKE ? OR k.deskripsi LIKE ?";
}

$sql .= " GROUP BY
            k.id_kategori,
            k.nama_kategori,
            k.deskripsi
          ORDER BY k.id_kategori DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($cari !== '') {
    $keyword = "%{$cari}%";
    mysqli_stmt_bind_param($stmt, "ss", $keyword, $keyword);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// ==========================================
// STATISTIK
// ==========================================

$queryStat = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total_kategori
     FROM kategori"
);

$totalKategori = (int)(mysqli_fetch_assoc($queryStat)['total_kategori'] ?? 0);

$queryBarang = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total_barang FROM barang"
);

$totalBarang = (int)(mysqli_fetch_assoc($queryBarang)['total_barang'] ?? 0);

$queryTerpakai = mysqli_query(
    $conn,
    "SELECT COUNT(DISTINCT id_kategori) AS total
     FROM barang"
);

$kategoriTerpakai = (int)(mysqli_fetch_assoc($queryTerpakai)['total'] ?? 0);

$kategoriKosong = max(0, $totalKategori - $kategoriTerpakai);

// ==========================================
// PENGATURAN HEADER
// ==========================================

$judulHalaman = 'Kategori Barang';
$deskripsiHalaman = 'Kelola pengelompokan kategori inventaris alat.';
$activeMenu = 'kategori';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.category-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 23px;
}

.category-stat {
    background: white;
    border: 1px solid #E9EDF3;
    border-radius: 16px;
    padding: 19px;
    box-shadow: 0 5px 20px rgba(23,43,77,.035);
}

.category-stat .stat-icon {
    width: 40px;
    height: 40px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    margin-bottom: 12px;
}

.category-stat span {
    display: block;
    font-size: 11px;
    color: #8792A5;
    margin-bottom: 6px;
}

.category-stat h3 {
    font-size: 25px;
    color: #172B4D;
    font-weight: 800;
}

.stat-purple { background: #EDE6FA; color: #8971C5; }
.stat-blue { background: #E5EFFD; color: #4D79B9; }
.stat-yellow { background: #FFF5D9; color: #B28A36; }

.category-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 13px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.category-search {
    display: flex;
    gap: 9px;
    flex-wrap: wrap;
}

.category-search input {
    width: 270px;
    padding: 11px 13px;
    border: 1px solid #E3E8F0;
    border-radius: 10px;
    font-family: inherit;
    font-size: 12px;
    outline: none;
}

.category-search input:focus {
    border-color: #8971C5;
}

.category-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 15px;
    border: none;
    border-radius: 10px;
    background: #172B4D;
    color: white;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    transition: .2s;
}

.category-btn:hover {
    background: #344F79;
    transform: translateY(-2px);
}

.category-btn.light {
    background: #EDF0F5;
    color: #64748B;
}

.category-panel {
    background: white;
    border: 1px solid #E9EDF3;
    border-radius: 17px;
    padding: 21px;
    margin-bottom: 20px;
}

.category-panel h3 {
    font-size: 15px;
    color: #172B4D;
    margin-bottom: 17px;
}

.category-form-grid {
    display: grid;
    grid-template-columns: 1fr 1.5fr auto;
    gap: 12px;
    align-items: end;
}

.category-field label {
    display: block;
    color: #64748B;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 8px;
}

.category-field input,
.category-field textarea {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #E3E8F0;
    border-radius: 9px;
    outline: none;
    font-family: inherit;
    font-size: 12px;
    resize: vertical;
}

.category-field input:focus,
.category-field textarea:focus {
    border-color: #8971C5;
}

.category-table-wrap {
    background: white;
    border: 1px solid #E9EDF3;
    border-radius: 17px;
    padding: 20px;
    overflow-x: auto;
}

.category-table {
    width: 100%;
    min-width: 650px;
    border-collapse: collapse;
}

.category-table th {
    text-align: left;
    background: #F8F9FC;
    color: #8792A5;
    font-size: 10px;
    padding: 14px 12px;
    white-space: nowrap;
}

.category-table td {
    padding: 15px 12px;
    border-bottom: 1px solid #EDF0F5;
    color: #34435A;
    font-size: 12px;
    vertical-align: middle;
}

.category-table tbody tr:hover {
    background: #FAFBFE;
}

.category-name {
    font-weight: 800;
    color: #172B4D;
}

.category-code {
    display: inline-grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: #EDE6FA;
    color: #8971C5;
}

.category-count {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 8px;
    background: #E5EFFD;
    color: #4D79B9;
    font-weight: 800;
}

.category-actions {
    display: flex;
    gap: 7px;
}

.category-actions button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 10px;
    border: none;
    border-radius: 8px;
    font-family: inherit;
    font-size: 10px;
    font-weight: 800;
    cursor: pointer;
}

.btn-edit {
    background: #E5EFFD;
    color: #4D79B9;
}

.btn-delete {
    background: #FDEBEC;
    color: #C34E5A;
}

.category-alert {
    padding: 13px 15px;
    border-radius: 10px;
    margin-bottom: 18px;
    font-size: 12px;
    font-weight: 600;
}

.alert-success { background: #E4F5EC; color: #278A68; }
.alert-danger { background: #FDEBEC; color: #C34E5A; }
.alert-warning { background: #FFF5D9; color: #94702B; }

.category-empty {
    text-align: center;
    padding: 38px !important;
    color: #8792A5 !important;
}

.category-empty i {
    display: block;
    font-size: 30px;
    margin-bottom: 10px;
    color: #8971C5;
}

.category-modal {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 29, 51, .55);
}

.category-modal.show {
    display: flex;
}

.category-modal-box {
    width: 100%;
    max-width: 470px;
    background: white;
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 20px 60px rgba(0,0,0,.18);
}

.category-modal-box h3 {
    color: #172B4D;
    margin-bottom: 18px;
}

.category-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 9px;
    margin-top: 18px;
}

@media(max-width: 800px) {
    .category-form-grid {
        grid-template-columns: 1fr;
    }

    .category-stats {
        grid-template-columns: 1fr 1fr;
    }
}

@media(max-width: 500px) {
    .category-stats {
        grid-template-columns: 1fr;
    }

    .category-search input {
        width: 100%;
    }
}
</style>

<?php if ($pesan !== ''): ?>
    <div class="category-alert alert-<?= e($jenisPesan) ?>">
        <?= e($pesan) ?>
    </div>
<?php endif; ?>

<!-- STATISTIK -->

<section class="category-stats">

    <div class="category-stat">
        <div class="stat-icon stat-purple">
            <i class="fa-solid fa-layer-group"></i>
        </div>
        <span>Total Kategori</span>
        <h3><?= number_format($totalKategori) ?></h3>
    </div>

    <div class="category-stat">
        <div class="stat-icon stat-blue">
            <i class="fa-solid fa-boxes-stacked"></i>
        </div>
        <span>Total Barang</span>
        <h3><?= number_format($totalBarang) ?></h3>
    </div>

    <div class="category-stat">
        <div class="stat-icon stat-yellow">
            <i class="fa-solid fa-folder-open"></i>
        </div>
        <span>Kategori Belum Digunakan</span>
        <h3><?= number_format($kategoriKosong) ?></h3>
    </div>

</section>

<!-- FORM TAMBAH KATEGORI -->

<section class="category-panel">

    <h3>
        <i class="fa-solid fa-circle-plus"></i>
        Tambah Kategori Baru
    </h3>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="category-form-grid">

            <div class="category-field">
                <label>Nama Kategori *</label>
                <input type="text"
                       name="nama_kategori"
                       maxlength="50"
                       placeholder="Contoh: Komputer"
                       required>
            </div>

            <div class="category-field">
                <label>Deskripsi Kategori</label>
                <input type="text"
                       name="deskripsi"
                       maxlength="255"
                       placeholder="Masukkan deskripsi kategori...">
            </div>

            <button type="submit" name="tambah" class="category-btn">
                <i class="fa-solid fa-plus"></i>
                Tambahkan
            </button>

        </div>

    </form>

</section>

<!-- PENCARIAN -->

<div class="category-toolbar">

    <form method="GET" class="category-search">

        <input type="text"
               name="cari"
               value="<?= e($cari) ?>"
               placeholder="Cari nama atau deskripsi kategori...">

        <button type="submit" class="category-btn">
            <i class="fa-solid fa-magnifying-glass"></i>
            Cari
        </button>

        <a href="kategori.php" class="category-btn light">
            <i class="fa-solid fa-rotate-left"></i>
            Reset
        </a>

    </form>

</div>

<!-- TABEL KATEGORI -->

<section class="category-table-wrap">

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;gap:10px;">
        <h3 style="font-size:15px;color:#172B4D;">
            <i class="fa-solid fa-list"></i>
            Daftar Kategori
        </h3>

        <span style="font-size:11px;color:#8792A5;">
            <?= number_format(mysqli_num_rows($result)) ?> kategori ditemukan
        </span>
    </div>

    <table class="category-table">

        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Kategori</th>
                <th>Deskripsi</th>
                <th>Jumlah Barang</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php $no = 1; ?>

            <?php while ($kategori = mysqli_fetch_assoc($result)): ?>

                <tr>

                    <td><?= $no++ ?></td>

                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span class="category-code">
                                <i class="fa-solid fa-folder"></i>
                            </span>

                            <span class="category-name">
                                <?= e($kategori['nama_kategori']) ?>
                            </span>
                        </div>
                    </td>

                    <td>
                        <?= e($kategori['deskripsi'] ?: 'Belum ada deskripsi') ?>
                    </td>

                    <td>
                        <span class="category-count">
                            <?= number_format((int)$kategori['jumlah_barang']) ?> Barang
                        </span>
                    </td>

                    <td>

                        <div class="category-actions">

                            <button type="button"
                                    class="btn-edit"
                                    onclick="bukaEditKategori(
                                        <?= (int)$kategori['id_kategori'] ?>,
                                        <?= htmlspecialchars(json_encode($kategori['nama_kategori']), ENT_QUOTES, 'UTF-8') ?>,
                                        <?= htmlspecialchars(json_encode($kategori['deskripsi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    )">
                                <i class="fa-solid fa-pen"></i>
                                Edit
                            </button>

                            <form method="POST"
                                  onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e($_SESSION['csrf_token']) ?>">

                                <input type="hidden"
                                       name="id_kategori"
                                       value="<?= (int)$kategori['id_kategori'] ?>">

                                <button type="submit"
                                        name="hapus"
                                        class="btn-delete">
                                    <i class="fa-solid fa-trash"></i>
                                    Hapus
                                </button>

                            </form>

                        </div>

                    </td>

                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="5" class="category-empty">
                    <i class="fa-solid fa-folder-open"></i>
                    <strong>Belum ada kategori ditemukan.</strong>
                    <br>
                    Tambahkan kategori baru atau ubah pencarian.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</section>

<!-- MODAL EDIT -->

<div class="category-modal" id="modalEditKategori">

    <div class="category-modal-box">

        <h3>
            <i class="fa-solid fa-pen-to-square"></i>
            Edit Kategori
        </h3>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <input type="hidden"
                   name="id_kategori"
                   id="edit_id_kategori">

            <div class="category-field" style="margin-bottom:15px;">
                <label>Nama Kategori *</label>
                <input type="text"
                       name="nama_kategori"
                       id="edit_nama_kategori"
                       maxlength="50"
                       required>
            </div>

            <div class="category-field">
                <label>Deskripsi</label>
                <textarea name="deskripsi"
                          id="edit_deskripsi"
                          maxlength="255"
                          rows="4"></textarea>
            </div>

            <div class="category-modal-actions">

                <button type="button"
                        class="category-btn light"
                        onclick="tutupEditKategori()">
                    Batal
                </button>

                <button type="submit"
                        name="edit"
                        class="category-btn">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>

<script>
function bukaEditKategori(id, nama, deskripsi) {
    document.getElementById('edit_id_kategori').value = id;
    document.getElementById('edit_nama_kategori').value = nama;
    document.getElementById('edit_deskripsi').value = deskripsi;

    document.getElementById('modalEditKategori').classList.add('show');
}

function tutupEditKategori() {
    document.getElementById('modalEditKategori').classList.remove('show');
}

document.getElementById('modalEditKategori').addEventListener('click', function(event) {
    if (event.target === this) {
        tutupEditKategori();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        tutupEditKategori();
    }
});
</script>

<?php
mysqli_stmt_close($stmt);
require_once __DIR__ . '/../includes/footer.php';
?>
