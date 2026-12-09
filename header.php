
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

$judulHalaman = $judulHalaman ?? 'Dashboard';
$deskripsiHalaman = $deskripsiHalaman ?? 'Sistem Informasi Peminjaman Alat';
$activeMenu = $activeMenu ?? 'dashboard';

$namaUser = getNamaUser();
$roleUser = getRole();

$labelRole = [
    'admin' => 'Administrator',
    'petugas' => 'Petugas',
    'peminjam' => 'Peminjam'
][$roleUser] ?? 'Pengguna';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judulHalaman) ?> | PinjamAlat</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --navy: #172B4D;
            --navy-light: #263F68;
            --cream: #FFF5D9;
            --lavender: #EDE6FA;
            --purple: #8971C5;
            --white: #FFFFFF;
            --text: #26344B;
            --muted: #8792A5;
            --border: #E9EDF3;
            --background: #F6F8FC;
            --success: #278A68;
            --danger: #D65C68;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--background);
            color: var(--text);
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .app-layout {
            display: flex;
            min-height: 100vh;
        }

        .main-area {
            flex: 1;
            min-width: 0;
            margin-left: 265px;
        }

        .topbar {
            height: 78px;
            background: var(--white);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            position: sticky;
            top: 0;
            z-index: 20;
        }

        .topbar-title {
            font-size: 19px;
            font-weight: 800;
            color: var(--navy);
        }

        .topbar-subtitle {
            color: var(--muted);
            font-size: 12px;
            margin-top: 3px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .profile-avatar {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            background: var(--lavender);
            color: var(--purple);
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 17px;
        }

        .profile-info strong {
            display: block;
            font-size: 13px;
            color: var(--navy);
        }

        .profile-info span {
            font-size: 11px;
            color: var(--muted);
        }

        .content-area {
            padding: 30px 32px;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h1 {
            color: var(--navy);
            font-size: 25px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .page-heading p {
            color: var(--muted);
            font-size: 13px;
        }

        .flash-message {
            padding: 14px 17px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .flash-success {
            background: #E5F6EE;
            color: #247653;
        }

        .flash-danger {
            background: #FDEBEC;
            color: #B83D4B;
        }

        .flash-warning {
            background: var(--cream);
            color: #94702B;
        }

        .flash-info {
            background: var(--lavender);
            color: #7056A9;
        }

        .card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 5px 20px rgba(23, 43, 77, 0.035);
        }

        @media (max-width: 900px) {
            .main-area {
                margin-left: 0;
            }

            .topbar {
                padding: 0 18px;
            }

            .content-area {
                padding: 22px 18px;
            }
        }

        @media (max-width: 500px) {
            .profile-info {
                display: none;
            }

            .page-heading h1 {
                font-size: 21px;
            }
        }
    </style>
</head>
<body>

<div class="app-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="main-area">

        <header class="topbar">
            <div>
                <div class="topbar-title">
                    <?= e($judulHalaman) ?>
                </div>
                <div class="topbar-subtitle">
                    Sistem Informasi Peminjaman Alat
                </div>
            </div>

            <div class="topbar-right">
                <div class="profile-avatar">
                    <?= strtoupper(substr($namaUser, 0, 1)) ?>
                </div>

                <div class="profile-info">
                    <strong><?= e($namaUser) ?></strong>
                    <span><?= e($labelRole) ?></span>
                </div>
            </div>
        </header>

        <main class="content-area">

            <?php
            $flash = getFlash();

            if ($flash):
                $jenis = in_array($flash['jenis'], ['success', 'danger', 'warning', 'info'])
                    ? $flash['jenis']
                    : 'info';
            ?>
                <div class="flash-message flash-<?= e($jenis) ?>">
                    <?= e($flash['pesan']) ?>
                </div>
            <?php endif; ?>

            <div class="page-heading">
                <h1><?= e($judulHalaman) ?></h1>
                <p><?= e($deskripsiHalaman) ?></p>
            </div>
