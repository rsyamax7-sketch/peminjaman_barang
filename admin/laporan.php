<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$tglAwal   = trim((string)($_GET['tgl_awal'] ?? ''));
$tglAkhir  = trim((string)($_GET['tgl_akhir'] ?? ''));
$statusFlt = trim((string)($_GET['status'] ?? 'semua'));
$allowedSt = ['semua', 'menunggu', 'disetujui', 'dikembalikan', 'ditolak'];
if (!in_array($statusFlt, $allowedSt, true)) {
    $statusFlt = 'semua';
}

$whereParts = [];
if ($tglAwal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAwal)) {
    $whereParts[] = "p.tgl_pinjam >= '" . mysqli_real_escape_string($conn, $tglAwal) . "'";
}
if ($tglAkhir !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAkhir)) {
    $whereParts[] = "p.tgl_pinjam <= '" . mysqli_real_escape_string($conn, $tglAkhir) . "'";
}
if ($statusFlt !== 'semua') {
    $whereParts[] = "p.status = '" . mysqli_real_escape_string($conn, $statusFlt) . "'";
}
$whereSql = !empty($whereParts) ? "WHERE " . implode(" AND ", $whereParts) : "";

$queryLaporan = mysqli_query($conn, "
    SELECT
        p.id_peminjaman,
        p.tgl_pinjam,
        p.jumlah,
        p.status,
        p.catatan,
        u.nama_lengkap AS nama_peminjam,
        b.nama_barang,
        b.kode_barang,
        k.nama_kategori,
        pg.tgl_kembali,
        pg.denda
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
    $whereSql
    ORDER BY p.tgl_pinjam ASC, p.id_peminjaman ASC
");

$rows = [];
$totalVolume = 0;
$totalDenda = 0;
if ($queryLaporan) {
    while ($r = mysqli_fetch_assoc($queryLaporan)) {
        $rows[] = $r;
        $totalVolume += (int)($r['jumlah'] ?? 0);
        $totalDenda += (float)($r['denda'] ?? 0);
    }
}

$minBarisKosong = 11;
$totalBaris = max($minBarisKosong, count($rows));

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
    .btn-maroon {
        background-color: #7f1d1d;
        color: #ffffff;
        border: none;
    }
    .btn-maroon:hover {
        background-color: #450a0a;
        color: #ffffff;
    }
    .sheet-wrap {
        background: #ffffff;
        padding: 32px 36px;
        border-radius: 1rem;
        border: 1px solid #e2e8f0;
        box-shadow: 0 0.5rem 1.25rem rgba(15, 23, 42, 0.06);
        color: #000000;
        font-family: Arial, Helvetica, sans-serif;
    }
    .kop-sekolah {
        text-align: center;
        margin-bottom: 18px;
    }
    .kop-judul {
        font-size: 16px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }
    .judul-laporan {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        padding-bottom: 8px;
        border-bottom: 2.5px solid #000000;
        display: inline-block;
        min-width: 65%;
    }
    .tabel-inventaris {
        width: 100%;
        border-collapse: collapse;
        font-size: 11.5px;
        margin-top: 6px;
    }
    .tabel-inventaris th,
    .tabel-inventaris td {
        border: 1px solid #000000;
        padding: 6px 8px;
        vertical-align: middle;
    }
    .tabel-inventaris th {
        text-align: center;
        font-weight: 700;
        text-transform: uppercase;
        background-color: #ffffff;
    }
    .tabel-inventaris td.num {
        text-align: center;
        height: 28px;
    }

    @media print {
        body {
            background: #ffffff !important;
        }
        .no-print {
            display: none !important;
        }
        main {
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .sheet-wrap {
            box-shadow: none !important;
            border: none !important;
            border-radius: 0 !important;
            padding: 10px 15px !important;
        }
    }
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="no-print d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-4 border-bottom gap-2">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Laporan Peminjaman Inventaris</h1>
            <p class="text-muted small mb-0">
                Admin • Total data: <strong><?php echo count($rows); ?></strong> transaksi • Total unit: <strong><?php echo $totalVolume; ?></strong> • Akumulasi denda: <strong>Rp <?php echo number_format($totalDenda, 0, ',', '.'); ?></strong>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-secondary rounded-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
            <button type="button" onclick="window.print()" class="btn btn-maroon rounded-3 fw-semibold">
                <i class="bi bi-printer me-1"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-sm-3">
                    <label class="form-label small fw-bold mb-1">Dari Tanggal Pinjam</label>
                    <input type="date" name="tgl_awal" class="form-control form-control-sm rounded-3" value="<?php echo htmlspecialchars($tglAwal); ?>">
                </div>
                <div class="col-sm-3">
                    <label class="form-label small fw-bold mb-1">Sampai Tanggal Pinjam</label>
                    <input type="date" name="tgl_akhir" class="form-control form-control-sm rounded-3" value="<?php echo htmlspecialchars($tglAkhir); ?>">
                </div>
                <div class="col-sm-3">
                    <label class="form-label small fw-bold mb-1">Status Transaksi</label>
                    <select name="status" class="form-select form-select-sm rounded-3">
                        <option value="semua" <?php echo $statusFlt === 'semua' ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="menunggu" <?php echo $statusFlt === 'menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                        <option value="disetujui" <?php echo $statusFlt === 'disetujui' ? 'selected' : ''; ?>>Disetujui / Aktif</option>
                        <option value="dikembalikan" <?php echo $statusFlt === 'dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                        <option value="ditolak" <?php echo $statusFlt === 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                    </select>
                </div>
                <div class="col-sm-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-maroon fw-semibold rounded-3 flex-grow-1">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="laporan.php" class="btn btn-sm btn-outline-secondary rounded-3">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="sheet-wrap">
        <div class="kop-sekolah">
            <div class="kop-judul">KOP SEKOLAH</div>
            <div class="judul-laporan">DAFTAR PEMINJAMAN BARANG INVENTARIS</div>
        </div>

        <table class="tabel-inventaris">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 45px;">NO.</th>
                    <th rowspan="2" style="width: 120px;">TANGGAL<br>PEMINJAMAN</th>
                    <th rowspan="2">NAMA BARANG</th>
                    <th rowspan="2" style="width: 125px;">MEREK</th>
                    <th colspan="2" style="width: 145px;">JUMLAH</th>
                    <th rowspan="2" style="width: 175px;">UNTUK<br>KEPERLUAN</th>
                    <th rowspan="2" style="width: 125px;">TANGGAL<br>PENGEMBALIAN</th>
                </tr>
                <tr>
                    <th style="width: 72px;">VOLUME</th>
                    <th style="width: 73px;">SATUAN</th>
                </tr>
            </thead>
            <tbody>
                <?php for ($i = 0; $i < $totalBaris; $i++) {
                    $item = $rows[$i] ?? null;
                    $keperluan = '';
                    if ($item) {
                        $cat = trim((string)($item['catatan'] ?? ''));
                        $peminjam = trim((string)($item['nama_peminjam'] ?? ''));
                        $keperluan = $cat !== '' ? $cat . ($peminjam !== '' ? " (" . $peminjam . ")" : "") : $peminjam;
                    }
                ?>
                <tr>
                    <td class="num"><?php echo $i + 1; ?></td>
                    <td class="text-center"><?php echo $item ? htmlspecialchars((string)$item['tgl_pinjam']) : ''; ?></td>
                    <td><?php echo $item ? htmlspecialchars((string)$item['nama_barang']) : ''; ?></td>
                    <td><?php echo $item ? htmlspecialchars((string)($item['nama_kategori'] ?? '-')) : ''; ?></td>
                    <td class="text-center"><?php echo $item ? (int)$item['jumlah'] : ''; ?></td>
                    <td class="text-center"><?php echo $item ? 'Unit' : ''; ?></td>
                    <td><?php echo $item ? htmlspecialchars($keperluan) : ''; ?></td>
                    <td class="text-center"><?php echo ($item && !empty($item['tgl_kembali'])) ? htmlspecialchars((string)$item['tgl_kembali']) : ''; ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</main>

<?php include '../includes/footer.php'; ?>