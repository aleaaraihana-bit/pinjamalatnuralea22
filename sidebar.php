
<?php

/* =====================================================
   MENU ADMIN
===================================================== */

$menuAdmin = [
    ['dashboard', 'Dashboard', '/pinjamalat/admin/dashboard.php', 'fa-house'],
    ['pengajuan_role', 'Pengajuan Akun', '/pinjamalat/admin/pengajuan_role.php', 'fa-user-check'],
    ['pengguna', 'Data Pengguna', '/pinjamalat/admin/pengguna.php', 'fa-users'],
    ['kategori', 'Kategori Barang', '/pinjamalat/admin/kategori.php', 'fa-layer-group'],
    ['barang', 'Data Barang', '/pinjamalat/admin/barang.php', 'fa-boxes-stacked'],
    ['peminjaman', 'Data Peminjaman', '/pinjamalat/admin/peminjaman.php', 'fa-clipboard-list'],
    ['pengembalian', 'Pengembalian', '/pinjamalat/admin/pengembalian.php', 'fa-rotate-left'],
    ['pembayaran_denda', 'Pembayaran Denda', '/pinjamalat/admin/pembayaran_denda.php', 'fa-money-bill-wave'],
    ['barcode', 'Barcode Barang', '/pinjamalat/admin/barcode.php', 'fa-barcode'],
    ['scan_barcode', 'Scan Barcode', '/pinjamalat/admin/scan_barcode.php', 'fa-camera'],
    ['laporan', 'Laporan', '/pinjamalat/admin/laporan.php', 'fa-chart-column'],
    ['backup_restore', 'Backup & Restore', '/pinjamalat/admin/backup_restore.php', 'fa-database'],
    ['log_aktivitas', 'Log Aktivitas', '/pinjamalat/admin/log_aktivitas.php', 'fa-clock-rotate-left'],
];


/* =====================================================
   MENU PETUGAS
===================================================== */

$menuPetugas = [
    ['dashboard', 'Dashboard', '/pinjamalat/petugas/dashboard.php', 'fa-house'],
    ['data_barang', 'Data Barang', '/pinjamalat/petugas/data_barang.php', 'fa-box'],
    ['barcode', 'Barcode Barang', '/pinjamalat/petugas/barcode.php', 'fa-barcode'],
    ['scan_barcode', 'Scan Barcode', '/pinjamalat/petugas/scan_barang.php', 'fa-camera'],

    // PERSETUJUAN PEMINJAMAN
    ['pengajuan', 'Pengajuan Peminjaman', '/pinjamalat/petugas/pengajuan.php', 'fa-file-lines'],

    ['persetujuan', 'Persetujuan', '/pinjamalat/petugas/persetujuan.php', 'fa-circle-check'],
    ['peminjaman_aktif', 'Peminjaman Aktif', '/pinjamalat/petugas/peminjaman_aktif.php', 'fa-clock'],
    ['pengembalian', 'Pengembalian', '/pinjamalat/petugas/pengembalian.php', 'fa-rotate-left'],

    // PERSETUJUAN PENGEMBALIAN
    ['pengajuan_pengembalian', 'Pengajuan Pengembalian', '/pinjamalat/petugas/pengajuan_pengembalian.php', 'fa-clipboard-check'],

    ['riwayat', 'Riwayat', '/pinjamalat/petugas/riwayat.php', 'fa-clock-rotate-left'],
    ['pengajuan_role', 'Pengajuan Role', '/pinjamalat/petugas/pengajuan_role.php', 'fa-user-check'],
    ['topup_saldo', 'Pengajuan Top Up', '/pinjamalat/petugas/topup_saldo.php', 'fa-wallet'],
];


/* =====================================================
   MENU PEMINJAM
===================================================== */

$menuPeminjam = [
    ['dashboard', 'Dashboard', '/pinjamalat/peminjam/dashboard.php', 'fa-house'],
    ['katalog_barang', 'Katalog Barang', '/pinjamalat/peminjam/katalog_barang.php', 'fa-box'],
    ['ajukan_peminjaman', 'Ajukan Peminjaman', '/pinjamalat/peminjam/ajukan_peminjaman.php', 'fa-file-circle-plus'],
    ['peminjaman_saya', 'Peminjaman Saya', '/pinjamalat/peminjam/peminjaman_saya.php', 'fa-clipboard-list'],
    ['pengembalian', 'Pengembalian', '/pinjamalat/peminjam/pengembalian.php', 'fa-rotate-left'],
    ['denda_saya', 'Denda Saya', '/pinjamalat/peminjam/denda_saya.php', 'fa-receipt'],
    ['saldo', 'Saldo Saya', '/pinjamalat/peminjam/saldo.php', 'fa-wallet'],
    ['topup_saldo', 'Top Up Saldo', '/pinjamalat/peminjam/topup_saldo.php', 'fa-circle-plus'],
    ['riwayat_saldo', 'Riwayat Saldo', '/pinjamalat/peminjam/riwayat_saldo.php', 'fa-clock-rotate-left'],
    ['profil', 'Profil Saya', '/pinjamalat/peminjam/profil.php', 'fa-user'],
];


/* =====================================================
   PILIH MENU BERDASARKAN ROLE
===================================================== */

$roleUser = $roleUser ?? ($_SESSION['role'] ?? '');
$daftarMenu = [];

if ($roleUser === 'admin') {
    $daftarMenu = $menuAdmin;
} elseif ($roleUser === 'petugas') {
    $daftarMenu = $menuPetugas;
} elseif ($roleUser === 'peminjam') {
    $daftarMenu = $menuPeminjam;
}


/* =====================================================
   DATA PENGGUNA SIDEBAR
===================================================== */

$namaUser = $namaUser ?? ($_SESSION['nama_lengkap'] ?? 'Pengguna');

$labelRole = $labelRole ?? match ($roleUser) {
    'admin' => 'Administrator',
    'petugas' => 'Petugas',
    'peminjam' => 'Peminjam',
    default => 'Pengguna'
};

$activeMenu = $activeMenu ?? '';

?>

<style>
.sidebar {
    width: 265px;
    height: 100vh;
    background: var(--navy);
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    display: flex;
    flex-direction: column;
    padding: 25px 17px;
    z-index: 30;
    overflow-y: auto;
    overflow-x: hidden;
    transition: width .25s ease;
    box-sizing: border-box;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 5px 9px 27px;
    border-bottom: 1px solid rgba(255,255,255,.13);
    flex-shrink: 0;
}

.brand-icon {
    width: 43px;
    height: 43px;
    border-radius: 14px;
    background: var(--cream);
    color: var(--navy);
    display: grid;
    place-items: center;
    font-size: 20px;
    flex-shrink: 0;
}

.brand-name {
    font-size: 19px;
    font-weight: 800;
    letter-spacing: -.5px;
}

.brand-caption {
    font-size: 10px;
    color: #C4CCDB;
    margin-top: 3px;
}

.sidebar-section {
    color: #AAB8D0;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.2px;
    padding: 25px 12px 11px;
    text-transform: uppercase;
    flex-shrink: 0;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 13px;
    border-radius: 11px;
    color: #D6DEEB;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: .2s;
    white-space: nowrap;
}

.sidebar-link i {
    width: 19px;
    text-align: center;
    font-size: 14px;
    flex-shrink: 0;
}

.sidebar-link:hover {
    background: rgba(255,255,255,.10);
    color: white;
    transform: translateX(3px);
}

.sidebar-link.active {
    background: var(--cream);
    color: var(--navy);
    font-weight: 800;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 22px;
    flex-shrink: 0;
}

.sidebar-user {
    background: rgba(255,255,255,.09);
    padding: 13px;
    border-radius: 13px;
    margin-bottom: 12px;
    overflow-wrap: anywhere;
}

.sidebar-user strong {
    display: block;
    font-size: 12px;
    margin-bottom: 4px;
}

.sidebar-user span {
    font-size: 10px;
    color: #C4CCDB;
}

.sidebar-logout {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 13px;
    color: #FFD5D8;
    font-size: 12px;
    font-weight: 700;
    border-radius: 10px;
    text-decoration: none;
    transition: .2s;
    white-space: nowrap;
}

.sidebar-logout:hover {
    background: rgba(214,92,104,.17);
    color: white;
}

.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,.2);
    border-radius: 10px;
}

/* TABLET */
@media (max-width: 900px) {
    .sidebar {
        width: 75px;
        padding: 20px 10px;
    }

    .brand-name,
    .brand-caption,
    .sidebar-section,
    .sidebar-link span,
    .sidebar-user,
    .sidebar-logout span {
        display: none;
    }

    .sidebar-brand {
        justify-content: center;
        padding: 5px 0 22px;
    }

    .sidebar-link {
        justify-content: center;
        padding: 14px 8px;
    }

    .sidebar-link i {
        font-size: 17px;
    }

    .sidebar-logout {
        justify-content: center;
        padding: 13px 8px;
    }

    .main-area {
        margin-left: 75px;
    }
}

/* HP */
@media (max-width: 576px) {
    .sidebar {
        width: 65px;
        padding: 15px 7px;
    }

    .brand-icon {
        width: 40px;
        height: 40px;
        font-size: 18px;
    }

    .sidebar-link {
        padding: 13px 5px;
    }

    .sidebar-link i {
        font-size: 16px;
    }

    .main-area {
        margin-left: 65px;
    }
}
</style>

<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="fa-solid fa-box-open"></i>
        </div>

        <div>
            <div class="brand-name">PinjamAlat</div>
            <div class="brand-caption">Inventory Management</div>
        </div>
    </div>

    <div class="sidebar-section">
        Menu Utama
    </div>

    <nav class="sidebar-menu">
        <?php foreach ($daftarMenu as $menu): ?>
            <a
                href="<?= e($menu[2]) ?>"
                title="<?= e($menu[1]) ?>"
                aria-label="<?= e($menu[1]) ?>"
                class="sidebar-link <?= ($activeMenu === $menu[0]) ? 'active' : '' ?>"
            >
                <i class="fa-solid <?= e($menu[3]) ?>"></i>
                <span><?= e($menu[1]) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <div class="sidebar-user">
            <strong><?= e($namaUser) ?></strong>
            <span><?= e($labelRole) ?></span>
        </div>

        <a
            href="/pinjamalat/logout.php"
            class="sidebar-logout"
            title="Keluar dari akun"
            aria-label="Keluar dari akun"
        >
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Keluar dari akun</span>
        </a>
    </div>

</aside>
