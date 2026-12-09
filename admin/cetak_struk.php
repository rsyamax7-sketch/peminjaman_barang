<?php
session_start();
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['admin', 'petugas'])) {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

// Ambil ID peminjaman dari URL
if (!isset($_GET['id'])) {
    header("location: dashboard.php");
    exit;
}

$id_peminjaman = mysqli_real_escape_string($conn, $_GET['id']);

// Query data peminjaman beserta detail barang dan peminjam
$query = mysqli_query($conn, "SELECT p.*, u.nama_lengkap AS nama_peminjam, u.username, b.nama_barang, b.kode_barang, k.nama_kategori 
                              FROM peminjaman p 
                              JOIN users u ON p.id_user = u.id_user 
                              JOIN barang b ON p.id_barang = b.id_barang 
                              JOIN kategori k ON b.id_kategori = k.id_kategori 
                              WHERE p.id_peminjaman = '$id_peminjaman'");

if (mysqli_num_rows($query) == 0) {
    echo "Data peminjaman tidak ditemukan!";
    exit;
}

$data = mysqli_fetch_assoc($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Bukti Peminjaman - #<?php echo $data['id_peminjaman']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f2f2f2;
            font-family: 'Courier New', Courier, monospace;
        }
        .receipt-card {
            max-width: 450px;
            margin: 40px auto;
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .receipt-footer {
            text-align: center;
            border-top: 2px dashed #333;
            padding-top: 15px;
            margin-top: 20px;
            font-size: 0.85rem;
        }
        @media print {
            body {
                background-color: #fff;
            }
            .receipt-card {
                box-shadow: none;
                margin: 0;
                width: 100%;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body onload="window.print()">

<div class="receipt-card">
    <div class="receipt-header">
        <h4 class="fw-bold mb-1" style="color: #800000;">SMK PEMINJAMAN</h4>
        <p class="text-muted small mb-0">Bukti Resmi Peminjaman Alat & Barang Praktik</p>
    </div>

    <div class="mb-3">
        <table class="w-100 small">
            <tr>
                <td class="text-muted">No. Transaksi</td>
                <td class="text-end fw-bold">#PJM-<?php echo str_pad($data['id_peminjaman'], 4, '0', STR_PAD_LEFT); ?></td>
            </tr>
            <tr>
                <td class="text-muted">Tanggal Pengajuan</td>
                <td class="text-end"><?php echo htmlspecialchars($data['tgl_pengajuan']); ?></td>
            </tr>
            <tr>
                <td class="text-muted">Status</td>
                <td class="text-end text-uppercase fw-bold text-success"><?php echo htmlspecialchars($data['status']); ?></td>
            </tr>
        </table>
    </div>

    <hr class="text-muted">

    <div class="mb-3">
        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.9rem;">DATA PEMINJAM (SISWA)</h6>
        <table class="w-100 small">
            <tr>
                <td class="text-muted">Nama Lengkap</td>
                <td class="text-end fw-bold"><?php echo htmlspecialchars($data['nama_peminjam']); ?></td>
            </tr>
            <tr>
                <td class="text-muted">Username / NIS</td>
                <td class="text-end"><?php echo htmlspecialchars($data['username']); ?></td>
            </tr>
        </table>
    </div>

    <hr class="text-muted">

    <div class="mb-3">
        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.9rem;">DETAIL BARANG</h6>
        <table class="w-100 small">
            <tr>
                <td class="text-muted">Kode / Barcode</td>
                <td class="text-end"><code><?php echo htmlspecialchars($data['kode_barang']); ?></code></td>
            </tr>
            <tr>
                <td class="text-muted">Nama Barang</td>
                <td class="text-end fw-bold"><?php echo htmlspecialchars($data['nama_barang']); ?></td>
            </tr>
            <tr>
                <td class="text-muted">Kategori</td>
                <td class="text-end"><?php echo htmlspecialchars($data['nama_kategori']); ?></td>
            </tr>
            <tr>
                <td class="text-muted">Jumlah Dipinjam</td>
                <td class="text-end fw-bold"><?php echo (int)$data['jumlah']; ?> Unit</td>
            </tr>
            <tr>
                <td class="text-muted">Rencana Kembali</td>
                <td class="text-end text-danger fw-bold"><?php echo htmlspecialchars($data['tgl_kembali_rencana']); ?></td>
            </tr>
        </table>
    </div>

    <?php if (!empty($data['catatan'])) { ?>
        <div class="p-2 bg-light rounded small mb-3">
            <strong>Catatan:</strong> <?php echo htmlspecialchars($data['catatan']); ?>
        </div>
    <?php } ?>

    <div class="receipt-footer">
        <p class="mb-1">Barang wajib dikembalikan tepat waktu dalam kondisi baik.</p>
        <p class="text-muted mb-3" style="font-size: 0.75rem;"><?php echo date('d-m-Y H:i:s'); ?></p>
        
        <div class="no-print mt-3">
            <button type="button" onclick="window.print()" class="btn btn-sm text-white px-4 fw-bold" style="background-color: #800000;">
                <i class="bi bi-printer me-1"></i> Cetak Ulang
            </button>
            <a href="dashboard.php" class="btn btn-sm btn-outline-secondary px-3 ms-1">
                Kembali
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>