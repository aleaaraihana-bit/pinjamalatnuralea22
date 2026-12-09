<?php
require_once __DIR__ . '/fungsi.php';

$judulHalaman = 'Barcode Barang';
$activeMenu = 'barcode';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = petugasQuery(
        $conn,
        "SELECT b.*, k.nama_kategori
         FROM barang b
         LEFT JOIN kategori k ON b.id_kategori=k.id_kategori
         WHERE b.id_barang=?",
        [$id],
        'i'
    );

    $barang = $stmt ? $stmt->get_result()->fetch_assoc() : null;
    if ($stmt) $stmt->close();
} else {
    $barang = null;
}

$daftar = $conn->query("
    SELECT id_barang, kode_barang, barcode, nama_barang, stok
    FROM barang ORDER BY nama_barang
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.bc-wrap{padding:24px}.bc-title{font-size:25px;font-weight:800;color:#172B4D;margin-bottom:20px}
.bc-card{background:#fff;border:1px solid #e8eaf0;border-radius:16px;padding:22px;margin-bottom:20px}
.bc-table{width:100%;border-collapse:collapse;min-width:600px}
.bc-table th,.bc-table td{padding:12px;border-bottom:1px solid #edf0f5;text-align:left;font-size:13px}
.bc-table th{background:#f7f8fc}
.bc-btn{display:inline-block;padding:9px 13px;border-radius:8px;background:#172B4D;color:white;text-decoration:none;border:0;cursor:pointer}
.bc-barcode{max-width:100%;height:100px}
.bc-table-wrap{overflow-x:auto}
@media print{
    body *{visibility:hidden}
    #cetakBarcode,#cetakBarcode *{visibility:visible}
    #cetakBarcode{position:absolute;left:0;top:0;width:100%;text-align:center}
    .no-print{display:none!important}
}
</style>

<div class="bc-wrap">
    <div class="bc-title">Barcode Barang</div>

    <?php if ($barang): ?>
        <div class="bc-card" id="cetakBarcode">
            <h3><?= e($barang['nama_barang']) ?></h3>
            <p>Kode: <?= e($barang['kode_barang']) ?></p>
            <p>Kategori: <?= e($barang['nama_kategori'] ?? '-') ?></p>
            <?php if (!empty($barang['barcode'])): ?>
                <svg id="barcodeUtama"></svg>
                <p><?= e($barang['barcode']) ?></p>
            <?php else: ?>
                <p>Barcode belum tersedia pada data barang ini.</p>
            <?php endif; ?>
        </div>
        <button class="bc-btn no-print" onclick="window.print()">Cetak Barcode</button>
        <a class="bc-btn no-print" href="barcode.php">Kembali ke Daftar</a>
    <?php endif; ?>

    <div class="bc-card no-print">
        <h3>Daftar Barcode Barang</h3>
        <div class="bc-table-wrap">
            <table class="bc-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Barcode</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($daftar && $daftar->num_rows): $no=1; ?>
                    <?php while ($b=$daftar->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($b['kode_barang']) ?></td>
                            <td><?= e($b['nama_barang']) ?></td>
                            <td><?= e($b['barcode'] ?? '-') ?></td>
                            <td><?= (int)$b['stok'] ?></td>
                            <td>
                                <a class="bc-btn" href="barcode.php?id=<?= (int)$b['id_barang'] ?>">
                                    Tampilkan
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6">Belum ada barang.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<?php if ($barang && !empty($barang['barcode'])): ?>
<script>
JsBarcode("#barcodeUtama", <?= json_encode($barang['barcode']) ?>, {
    format: "CODE128",
    width: 2,
    height: 65,
    displayValue: false,
    margin: 8
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>