
<?php
if (!function_exists('renderBarcodeBarang')) {
    function renderBarcodeBarang($barang, $id = '')
    {
        $nilai = trim($barang['barcode'] ?? '');

        if ($nilai === '') {
            $nilai = trim($barang['kode_barang'] ?? '');
        }

        if ($nilai === '') {
            return '<span class="text-muted">Barcode belum tersedia</span>';
        }

        $aman = htmlspecialchars($nilai, ENT_QUOTES, 'UTF-8');
        $idSvg = 'barcode-' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $id);

        return '
            <div class="barcode-wrapper">
                <svg
                    id="' . htmlspecialchars($idSvg, ENT_QUOTES, 'UTF-8') . '"
                    class="barcode-svg"
                    data-barcode="' . $aman . '">
                </svg>
                <div class="barcode-text">' . $aman . '</div>
            </div>
        ';
    }
}
