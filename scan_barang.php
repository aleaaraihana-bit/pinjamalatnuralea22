
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

wajibPetugas();

$judulHalaman = 'Scan Barcode Barang';
$activeMenu = 'scan_barcode';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scan Barcode - PinjamAlat</title>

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
            max-width: 850px;
            margin: 20px auto;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 18px;
            box-shadow: 0 5px 20px rgba(0,0,0,.06);
            margin-bottom: 20px;
        }

        h2 {
            margin-top: 0;
        }

        .deskripsi {
            color: #64748b;
            line-height: 1.6;
        }

        #reader {
            width: 100%;
            max-width: 500px;
            margin: 20px auto;
        }

        .hasil {
            display: none;
            border: 1px solid #dbe3ef;
            border-radius: 14px;
            padding: 20px;
            margin-top: 20px;
        }

        .baris {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 11px 0;
            border-bottom: 1px solid #edf0f5;
        }

        .baris span:first-child {
            color: #64748b;
        }

        .baris strong {
            text-align: right;
        }

        .pesan {
            padding: 13px;
            border-radius: 10px;
            background: #eef2ff;
            margin-top: 15px;
        }

        .input-kode {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            margin: 10px 0;
            font-size: 15px;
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

        @media(max-width:600px) {
            body {
                padding: 12px;
            }

            .card {
                padding: 17px;
            }

            .baris {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>

<div class="container">

    <div class="card">
        <h2>Scan Barcode Barang</h2>
        <p class="deskripsi">
            Arahkan kamera ke barcode barang untuk menampilkan
            informasi barang secara otomatis.
        </p>

        <div id="reader"></div>

        <div style="text-align:center">
            <button class="btn btn-primary" id="btnMulai"
                    onclick="mulaiScan()">
                Mulai Scan Kamera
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
        <h3>Masukkan Kode Secara Manual</h3>

        <form id="formManual">
            <input
                type="text"
                id="kodeManual"
                class="input-kode"
                placeholder="Masukkan barcode atau kode barang..."
                required
            >

            <button type="submit" class="btn btn-primary">
                Cari Barang
            </button>
        </form>
    </div>

    <div class="card hasil" id="hasilBarang">
        <h3>Informasi Barang</h3>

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

    scanner = new Html5Qrcode("reader");

    try {
        await scanner.start(
            { facingMode: "environment" },
            {
                fps: 10,
                qrbox: { width: 250, height: 150 }
            },
            async (kode) => {
                const sekarang = Date.now();

                if (
                    kode === kodeTerakhir &&
                    sekarang - waktuScanTerakhir < 2500
                ) {
                    return;
                }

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
            'Kamera aktif. Arahkan ke barcode barang.';

    } catch (error) {
        document.getElementById('statusScan').textContent =
            'Kamera tidak dapat dibuka. Periksa izin kamera dan koneksi.';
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
        'Kamera dihentikan.';
}

async function cariBarang(kode) {
    const hasil = document.getElementById('hasilBarang');
    const pesan = document.getElementById('pesanBarang');

    hasil.style.display = 'block';
    pesan.textContent = 'Sedang mencari barang...';

    const dataForm = new FormData();
    dataForm.append('kode', kode);

    try {
        const response = await fetch('api_scan_barang.php', {
            method: 'POST',
            body: dataForm
        });

        const hasilApi = await response.json();

        if (!hasilApi.success) {
            pesan.textContent = hasilApi.message;
            return;
        }

        const barang = hasilApi.data;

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

        pesan.textContent = hasilApi.message;

    } catch (error) {
        pesan.textContent =
            'Gagal menghubungi API. Periksa koneksi dan file API.';
    }
}

document.getElementById('formManual').addEventListener(
    'submit',
    async function(event) {
        event.preventDefault();

        const kode = document.getElementById('kodeManual').value.trim();

        if (kode) {
            await cariBarang(kode);
        }
    }
);
</script>

</body>
</html>
