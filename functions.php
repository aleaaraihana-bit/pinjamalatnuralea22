
<?php

// ========================================
// FUNGSI KEAMANAN OUTPUT
// ========================================

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// ========================================
// FUNGSI REDIRECT
// ========================================

function redirect(string $url): void
{
    header("Location: " . $url);
    exit;
}


// ========================================
// FUNGSI SESSION LOGIN
// ========================================

function sudahLogin(): bool
{
    return isset($_SESSION['id_user']);
}


// ========================================
// FUNGSI DATA PENGGUNA
// ========================================

function getIdUser(): ?int
{
    return isset($_SESSION['id_user'])
        ? (int) $_SESSION['id_user']
        : null;
}

function getNamaUser(): string
{
    return $_SESSION['nama_lengkap'] ?? 'Pengguna';
}

function getUsername(): string
{
    return $_SESSION['username'] ?? '';
}

function getRole(): string
{
    return $_SESSION['role'] ?? '';
}


// ========================================
// FUNGSI PEMERIKSAAN ROLE
// ========================================

function isAdmin(): bool
{
    return getRole() === 'admin';
}

function isPetugas(): bool
{
    return getRole() === 'petugas';
}

function isPeminjam(): bool
{
    return getRole() === 'peminjam';
}


// ========================================
// FUNGSI NOTIFIKASI SESSION
// ========================================

function setFlash(string $jenis, string $pesan): void
{
    $_SESSION['flash'] = [
        'jenis' => $jenis,
        'pesan' => $pesan
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];

    unset($_SESSION['flash']);

    return $flash;
}


// ========================================
// REDIRECT BERDASARKAN ROLE
// ========================================

function redirectByRole(): void
{
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    }

    if (isPetugas()) {
        redirect('petugas/dashboard.php');
    }

    if (isPeminjam()) {
        redirect('peminjam/dashboard.php');
    }

    redirect('login.php');
}

?>
