<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

wajibPetugas();

if (!function_exists('petugasQuery')) {
    function petugasQuery($conn, $sql, $params = [], $types = '')
    {
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        if ($params) {
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }

        return $stmt;
    }
}

if (!function_exists('petugasFlash')) {
    function petugasFlash($pesan, $jenis = 'success')
    {
        $_SESSION['petugas_flash'] = [
            'pesan' => $pesan,
            'jenis' => $jenis
        ];
    }
}

if (!function_exists('tampilkanFlashPetugas')) {
    function tampilkanFlashPetugas()
    {
        if (!empty($_SESSION['petugas_flash'])) {
            $flash = $_SESSION['petugas_flash'];
            unset($_SESSION['petugas_flash']);

            $warna = $flash['jenis'] === 'success' ? '#dcfce7' : '#fee2e2';
            $teks = $flash['jenis'] === 'success' ? '#166534' : '#991b1b';

            echo '<div style="background:' . $warna . ';color:' . $teks .
                ';padding:13px 16px;border-radius:10px;margin-bottom:18px;">'
                . e($flash['pesan']) . '</div>';
        }
    }
}

if (!function_exists('formatRupiahPetugas')) {
    function formatRupiahPetugas($angka)
    {
        return 'Rp ' . number_format((float)$angka, 0, ',', '.');
    }
}