
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

wajibPetugas();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Metode request tidak diizinkan.'
    ]);
    exit;
}

$kode = trim($_POST['kode'] ?? '');

if ($kode === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Barcode belum dikirim.'
    ]);
    exit;
}

$sql = "SELECT 
            id_barang,
            kode_barang,
            barcode,
            nama_barang,
            stok,
            kondisi,
            keterangan
        FROM barang
        WHERE barcode = ? OR kode_barang = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyiapkan pencarian barang.'
    ]);
    exit;
}

$stmt->bind_param("ss", $kode, $kode);
$stmt->execute();

$result = $stmt->get_result();
$barang = $result->fetch_assoc();

$stmt->close();

if (!$barang) {
    echo json_encode([
        'success' => false,
        'message' => 'Barang dengan barcode tersebut tidak ditemukan.'
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Barang berhasil ditemukan.',
    'data' => $barang
]);
