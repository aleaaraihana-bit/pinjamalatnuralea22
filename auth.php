
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';


// ========================================
// WAJIB LOGIN
// ========================================

function wajibLogin(): void
{
    if (!sudahLogin()) {
        setFlash('warning', 'Silakan login terlebih dahulu.');
        redirect('/pinjamalat/login.php');
    }
}


// ========================================
// KHUSUS ADMIN
// ========================================

function wajibAdmin(): void
{
    wajibLogin();

    if (!isAdmin()) {
        setFlash('danger', 'Kamu tidak memiliki akses ke halaman admin.');
        redirectByRole();
    }
}


// ========================================
// KHUSUS PETUGAS
// ========================================

function wajibPetugas(): void
{
    wajibLogin();

    if (!isPetugas()) {
        setFlash('danger', 'Kamu tidak memiliki akses ke halaman petugas.');
        redirectByRole();
    }
}


// ========================================
// KHUSUS PEMINJAM
// ========================================

function wajibPeminjam(): void
{
    wajibLogin();

    if (!isPeminjam()) {
        setFlash('danger', 'Kamu tidak memiliki akses ke halaman peminjam.');
        redirectByRole();
    }
}


// ========================================
// CEGAH PENGGUNA YANG SUDAH LOGIN
// MASUK KE LOGIN / REGISTER LAGI
// ========================================

function hanyaTamu(): void
{
    if (sudahLogin()) {
        redirectByRole();
    }
}

?>
