
<?php
require_once __DIR__ . '/../includes/auth.php';
wajibAdmin();

require_once __DIR__ . '/../config/koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die('ID peminjaman tidak valid.');
}

$stmt = $conn->prepare("
    SELECT
        p.id_peminjaman,
        p.tgl_pengajuan,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        p.jumlah,
        p.status,
        p.catatan,

        u.nama_lengkap,
        u.username,
        u.no_telp,

        b.nama_barang,
        b.kode_barang,

        pg.tgl_kembali,
        pg.kondisi_kembali,
        pg.hari_terlambat,
        COALESCE(pg.denda, 0) AS denda,

        petugas.nama_lengkap AS nama_petugas

    FROM peminjaman p

    LEFT JOIN users u
        ON u.id_user = p.id_user

    LEFT JOIN barang b
        ON b.id_barang = p.id_barang

    LEFT JOIN pengembalian pg
        ON pg.id_peminjaman = p.id_peminjaman

    LEFT JOIN users petugas
        ON petugas.id_user = p.id_petugas

    WHERE p.id_peminjaman = ?
    LIMIT 1
");

if (!$stmt) {
    die('Gagal menyiapkan data bukti peminjaman.');
}

$stmt->bind_param("i", $id);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) {
    die('Data peminjaman tidak ditemukan.');
}

function eBukti($nilai)
{
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

function tanggalBukti($tanggal)
{
    if (!$tanggal || $tanggal === '0000-00-00') {
        return '-';
    }

    return date('d-m-Y', strtotime($tanggal));
}

function rupiahBukti($nilai)
{
    return 'Rp ' . number_format((float)$nilai, 0, ',', '.');
}

$otomatisCetak = isset($_GET['pdf']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Peminjaman #<?= (int)$data['id_peminjaman'] ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #eef1f5;
            color: #172b4d;
            font-family: Arial, sans-serif;
        }

        .receipt {
            width: 100%;
            max-width: 700px;
            margin: auto;
            background: white;
            padding: 35px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }

        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #172b4d;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .receipt-header h1 {
            font-size: 23px;
            margin: 0 0 7px;
            letter-spacing: 1px;
        }

        .receipt-header p {
            color: #64748b;
            font-size: 12px;
            margin: 4px 0;
        }

        .receipt-title {
            text-align: center;
            font-size: 17px;
            font-weight: bold;
            margin: 20px 0;
        }

        .receipt-number {
            text-align: center;
            color: #087f73;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 22px;
        }

        .receipt-table {
            width: 100%;
            border-collapse: collapse;
        }

        .receipt-table td {
            padding: 11px 5px;
            border-bottom: 1px solid #e9edf3;
            font-size: 13px;
            vertical-align: top;
        }

        .receipt-table td:first-child {
            width: 40%;
            color: #64748b;
        }

        .receipt-table td:last-child {
            font-weight: bold;
            color: #172b4d;
        }

        .receipt-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: 11px;
        }

        .receipt-note {
            margin-top: 20px;
            padding: 13px;
            background: #f8fafc;
            border-radius: 8px;
            font-size: 12px;
            color: #475569;
        }

        .receipt-signature {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 35px;
            margin-top: 55px;
            text-align: center;
            font-size: 12px;
        }

        .receipt-signature div {
            min-height: 85px;
        }

        .receipt-signature strong {
            display: block;
            margin-top: 65px;
            border-top: 1px solid #64748b;
            padding-top: 7px;
        }

        .receipt-footer {
            text-align: center;
            font-size: 10px;
            color: #94a3b8;
            margin-top: 30px;
        }

        .receipt-actions {
            max-width: 700px;
            margin: 15px auto;
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .receipt-actions button {
            border: 0;
            border-radius: 8px;
            background: #087f73;
            color: white;
            padding: 12px 20px;
            cursor: pointer;
            font-weight: bold;
        }

        .receipt-actions .back {
            background: #172b4d;
        }

        @media print {
            @page {
                size: A5 portrait;
                margin: 12mm;
            }

            body {
                padding: 0;
                background: white;
            }

            .receipt {
                max-width: none;
                border: none;
                border-radius: 0;
                padding: 0;
            }

            .receipt-actions {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="receipt">

    <div class="receipt-header">
        <h1>LAB RPL</h1>
        <p>SMK PGRI 2 Ponorogo</p>
        <p>Sistem Informasi Peminjaman Alat</p>
    </div>

    <div class="receipt-title">
        BUKTI PEMINJAMAN ALAT
    </div>

    <div class="receipt-number">
        #<?= (int)$data['id_peminjaman'] ?>
    </div>

    <table class="receipt-table">

        <tr>
            <td>Nama Peminjam</td>
            <td><?= eBukti($data['nama_lengkap'] ?? '-') ?></td>
        </tr>

        <tr>
            <td>Username</td>
            <td><?= eBukti($data['username'] ?? '-') ?></td>
        </tr>

        <tr>
            <td>No. Telepon</td>
            <td><?= eBukti($data['no_telp'] ?? '-') ?></td>
        </tr>

        <tr>
            <td>Nama Barang</td>
            <td><?= eBukti($data['nama_barang'] ?? '-') ?></td>
        </tr>

        <tr>
            <td>Kode Barang</td>
            <td><?= eBukti($data['kode_barang'] ?? '-') ?></td>
        </tr>

        <tr>
            <td>Jumlah Dipinjam</td>
            <td><?= (int)$data['jumlah'] ?> unit</td>
        </tr>

        <tr>
            <td>Tanggal Pengajuan</td>
            <td><?= eBukti(tanggalBukti($data['tgl_pengajuan'])) ?></td>
        </tr>

        <tr>
            <td>Tanggal Pinjam</td>
            <td><?= eBukti(tanggalBukti($data['tgl_pinjam'])) ?></td>
        </tr>

        <tr>
            <td>Rencana Kembali</td>
            <td><?= eBukti(tanggalBukti($data['tgl_kembali_rencana'])) ?></td>
        </tr>

        <tr>
            <td>Tanggal Dikembalikan</td>
            <td><?= eBukti(tanggalBukti($data['tgl_kembali'])) ?></td>
        </tr>

        <tr>
            <td>Status Peminjaman</td>
            <td>
                <span class="receipt-status">
                    <?= eBukti(ucfirst($data['status'])) ?>
                </span>
            </td>
        </tr>

        <tr>
            <td>Kondisi Pengembalian</td>
            <td><?= eBukti(ucfirst($data['kondisi_kembali'] ?? '-')) ?></td>
        </tr>

        <tr>
            <td>Keterlambatan</td>
            <td><?= (int)($data['hari_terlambat'] ?? 0) ?> hari</td>
        </tr>

        <tr>
            <td>Denda</td>
            <td><?= eBukti(rupiahBukti($data['denda'])) ?></td>
        </tr>

        <tr>
            <td>Petugas</td>
            <td><?= eBukti($data['nama_petugas'] ?? '-') ?></td>
        </tr>

    </table>

    <div class="receipt-note">
        <strong>Catatan:</strong><br>
        <?= nl2br(eBukti($data['catatan'] ?: 'Tidak ada catatan.')) ?>
    </div>

    <div class="receipt-signature">
        <div>
            Peminjam
            <strong><?= eBukti($data['nama_lengkap'] ?? '-') ?></strong>
        </div>

        <div>
            Petugas
            <strong><?= eBukti($data['nama_petugas'] ?? 'Petugas') ?></strong>
        </div>
    </div>

    <div class="receipt-footer">
        Bukti peminjaman ini dicetak melalui Sistem Lab RPL.<br>
        Dicetak pada <?= date('d-m-Y H:i:s') ?>
    </div>

</div>

<div class="receipt-actions">
    <button onclick="window.print()">Cetak / Simpan PDF</button>
    <button class="back" onclick="window.close()">Tutup</button>
</div>

<?php if ($otomatisCetak): ?>
<script>
window.addEventListener('load', function () {
    window.print();
});
</script>
<?php endif; ?>

</body>
</html>
