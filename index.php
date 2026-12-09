
<?php

session_start();

require_once __DIR__ . '/includes/functions.php';

// Jika sudah login, arahkan berdasarkan role
if (sudahLogin()) {
    redirectByRole();
}

// Jika belum login, masuk ke halaman login
redirect('login.php');

?>
