
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

wajibAdmin();

$judulHalaman = 'Scan Barcode Barang';
$activeMenu = 'scan_barcode';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scan Barcode Admin - PinjamAlat</title>

    <script src="https://unpkg.com/html5-qrcode"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #f4f6fb;
            font-family: Arial, sans-serif;
            color: #172B4D;
        }

        .container {
            max-width: 900px;
            margin: 20px auto;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 18px;
            box-shadow: 0 5px 20px rgba(0,0,0,.06);
            margin-bottom: 20px;
        }

        .deskripsi {
            color: #64748b;
            line-height: 1.6;
        }

        #reader {
            max-width: 500px;
            width: 100%;
            margin: 20px auto;
        }

        .btn {
            border: 0;
            padding: 12px 18px;
            border-radius: 9px;
            cursor: pointer;
            font-weight: bold;
            margin: 4px;
        }

        .btn-primary {
            background: #172B4D;
            color: white;
        }

        .btn-secondary {
            background: #EDE6FA;
            color: #172B4D;
        }

        .btn:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .input-kode {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            margin: 10px 0;
            font-size: 15px;
        }

        .hasil {
            display: none;
        }

        .baris {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #edf0f5;
        }

        .baris span {
            color: #64748b;
        }

        .baris strong {
            text-align: right;
        }

        .pesan {
            background: #eef2ff;
            padding: 13px;
            border-radius: 10px;
            margin-top: 15px;
        }

        @media(max-width:600px) {
            body {
                padding: 12px;
            }

            .card {
                padding: 17px;
            }
        }
    </style>
</head>
<body>

<div class="container">

    <div class="card">
        <h2>Scan Barcode Barang</h2>
        <p class="deskripsi">
            Fitur khusus Admin untuk memindai barcode dan
            melihat informasi inventaris barang.
        </p>

        <div id="reader"></div>

        <div style="text-align:center">
            <button class="btn btn-primary" id="btnMulai"
                    onclick="mulaiScan()">
                Mulai Scan
            </button>

            <button class="btn btn-secondary" id="btnStop"
                    onclick="berhentiScan()" disabled>
                Hentikan Kamera
            </button>
        </div>

        <div class="pesan" id="statusScan">
            Kamera belum dinyalakan.
        </div>
    </div>

    <div class="card">
        <h3>Pencarian Manual</h3>

        <form id="formManual">
            <input
                type="text"
                id="kodeManual"
                class="input-kode"
                placeholder="Masukkan kode atau barcode barang..."
                required
            >

            <button class="btn btn-primary" type="submit">
                Cari Barang
            </button>
        </form>
    </div>

    <div class="card hasil" id="hasilBarang">
        <h3>Detail Inventaris Barang</h3>

        <div class="baris">
            <span>Nama Barang</span>
            <strong id="namaBarang">-</strong>
        </div>

        <div class="baris">
            <span>Kode Barang</span>
            <strong id="kodeBarang">-</strong>
        </div>

        <div class="baris">
            <span>Barcode</span>
            <strong id="barcodeBarang">-</strong>
        </div>

        <div class="baris">
            <span>Stok</span>
            <strong id="stokBarang">-</strong>
        </div>

        <div class="baris">
            <span>Kondisi</span>
            <strong id="kondisiBarang">-</strong>
        </div>

        <div class="baris">
            <span>Keterangan</span>
            <strong id="keteranganBarang">-</strong>
        </div>

        <div class="pesan" id="pesanBarang"></div>
    </div>

</div>

<script>
let scanner = null;
let sedangScan = false;
let kodeTerakhir = '';
let waktuScanTerakhir = 0;

async function mulaiScan() {
    if (sedangScan) return;

    scanner = new Html5Qrcode('reader');

    try {
        await scanner.start(
            { facingMode: 'environment' },
            {
                fps: 10,
                qrbox: { width: 250, height: 150 }
            },
            async (kode) => {
                const sekarang = Date.now();

                if (
                    kode === kodeTerakhir &&
                    sekarang - waktuScanTerakhir < 2500
                ) return;

                kodeTerakhir = kode;
                waktuScanTerakhir = sekarang;

                document.getElementById('kodeManual').value = kode;
                await cariBarang(kode);
            },
            () => {}
        );

        sedangScan = true;
        document.getElementById('btnMulai').disabled = true;
        document.getElementById('btnStop').disabled = false;
        document.getElementById('statusScan').textContent =
            'Kamera aktif. Silakan arahkan ke barcode barang.';

    } catch (error) {
        document.getElementById('statusScan').textContent =
            'Kamera gagal dibuka. Periksa izin kamera browser.';
    }
}

async function berhentiScan() {
    if (!scanner || !sedangScan) return;

    try {
        await scanner.stop();
        await scanner.clear();
    } catch (error) {
        console.error(error);
    }

    sedangScan = false;
    document.getElementById('btnMulai').disabled = false;
    document.getElementById('btnStop').disabled = true;
    document.getElementById('statusScan').textContent =
        'Kamera sudah dihentikan.';
}

async function cariBarang(kode) {
    const hasil = document.getElementById('hasilBarang');
    const pesan = document.getElementById('pesanBarang');

    hasil.style.display = 'block';
    pesan.textContent = 'Mencari barang...';

    const formData = new FormData();
    formData.append('kode', kode);

    try {
        const response = await fetch(
            '../petugas/api_scan_barang.php',
            {
                method: 'POST',
                body: formData
            }
        );

        const json = await response.json();

        if (!json.success) {
            pesan.textContent = json.message;
            return;
        }

        const barang = json.data;

        document.getElementById('namaBarang').textContent =
            barang.nama_barang;

        document.getElementById('kodeBarang').textContent =
            barang.kode_barang;

        document.getElementById('barcodeBarang').textContent =
            barang.barcode || '-';

        document.getElementById('stokBarang').textContent =
            barang.stok;

        document.getElementById('kondisiBarang').textContent =
            barang.kondisi;

        document.getElementById('keteranganBarang').textContent =
            barang.keterangan || '-';

        pesan.textContent = json.message;

    } catch (error) {
        pesan.textContent =
            'Gagal menghubungi API scan barang.';
    }
}

document.getElementById('formManual').addEventListener(
    'submit',
    async function(event) {
        event.preventDefault();

        const kode = document.getElementById('kodeManual').value.trim();

        if (kode) await cariBarang(kode);
    }
);
</script>

</body>
</html>
