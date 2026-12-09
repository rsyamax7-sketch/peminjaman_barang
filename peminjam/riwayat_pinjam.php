<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'peminjam') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$id_user = (int)($_SESSION['id_user'] ?? 0);

$filter = $_GET['status'] ?? 'semua';
$allowed = ['semua', 'menunggu', 'disetujui', 'dikembalikan', 'ditolak'];
if (!in_array($filter, $allowed, true)) {
    $filter = 'semua';
}

$whereStatus = $filter !== 'semua'
    ? " AND p.status = '" . mysqli_real_escape_string($conn, $filter) . "'"
    : "";

$qRiwayat = mysqli_query($conn, "
    SELECT
        p.*,
        b.nama_barang,
        b.kode_barang,
        k.nama_kategori,
        pg.tgl_kembali,
        pg.kondisi_kembali,
        pg.hari_terlambat,
        pg.denda
    FROM peminjaman p
    JOIN barang b ON p.id_barang = b.id_barang
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
    WHERE p.id_user = $id_user $whereStatus
    ORDER BY p.id_peminjaman DESC
");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
    .btn-plum {
        background-color: #7e22ce;
        color: #fff;
        border: none;
    }
    .btn-plum:hover {
        background-color: #6b21a8;
        color: #fff;
    }
    .nav-pills .nav-link.active {
        background-color: #7e22ce !important;
        color: #fff !important;
    }
    .nav-pills .nav-link {
        color: #495057;
        background-color: #f8f9fa;
    }
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-4 border-bottom gap-2">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Riwayat Peminjaman Siswa</h1>
            <p class="text-muted small mb-0">Pantau status pengajuan, tanggal pengembalian, serta rincian denda jika ada.</p>
        </div>
        <a href="barang.php" class="btn btn-plum fw-semibold rounded-3">
            <i class="bi bi-plus-circle me-1"></i> Ajukan Pinjaman Baru
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <ul class="nav nav-pills gap-2 flex-wrap">
                <?php
                $tabs = [
                    'semua'        => 'Semua',
                    'menunggu'     => 'Menunggu',
                    'disetujui'    => 'Dipinjam',
                    'dikembalikan' => 'Dikembalikan',
                    'ditolak'      => 'Ditolak'
                ];
                foreach ($tabs as $key => $label) {
                    $active = ($filter === $key) ? 'active fw-bold' : '';
                    echo "<li class='nav-item'><a class='nav-link rounded-3 px-3 py-2 small $active' href='riwayat.php?status=" . urlencode($key) . "'>$label</a></li>";
                }
                ?>
            </ul>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-muted">
                        <tr>
                            <th class="py-3 px-4">ID</th>
                            <th class="py-3">Barang</th>
                            <th class="py-3 text-center">Jumlah</th>
                            <th class="py-3">Jadwal</th>
                            <th class="py-3">Pengembalian & Denda</th>
                            <th class="py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($qRiwayat && mysqli_num_rows($qRiwayat) > 0) {
                            while ($r = mysqli_fetch_assoc($qRiwayat)) {
                                $st = $r['status'];
                                $denda = (float)($r['denda'] ?? 0);
                                $badge = match ($st) {
                                    'menunggu'     => 'bg-warning bg-opacity-25 text-dark border border-warning',
                                    'disetujui'    => 'bg-primary bg-opacity-10 text-primary border border-primary',
                                    'dikembalikan' => 'bg-success bg-opacity-10 text-success border border-success',
                                    'ditolak'      => 'bg-danger bg-opacity-10 text-danger border border-danger',
                                    default        => 'bg-secondary bg-opacity-10 text-secondary'
                                };
                        ?>
                        <tr>
                            <td class="px-4 fw-bold text-muted">#PJM-<?php echo str_pad((int)$r['id_peminjaman'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($r['nama_barang']); ?></div>
                                <small class="text-muted"><code><?php echo htmlspecialchars($r['kode_barang']); ?></code> • <?php echo htmlspecialchars($r['nama_kategori'] ?? '-'); ?></small>
                                <?php if (!empty($r['catatan'])) { ?>
                                    <div class="small text-secondary mt-1"><i class="bi bi-info-circle me-1"></i><?php echo htmlspecialchars($r['catatan']); ?></div>
                                <?php } ?>
                            </td>
                            <td class="text-center fw-bold fs-6"><?php echo (int)$r['jumlah']; ?></td>
                            <td class="small">
                                <div><span class="text-muted">Pinjam:</span> <?php echo htmlspecialchars($r['tgl_pinjam']); ?></div>
                                <div><span class="text-muted">Rencana Kembali:</span> <strong><?php echo htmlspecialchars($r['tgl_kembali_rencana']); ?></strong></div>
                            </td>
                            <td class="small">
                                <?php if (!empty($r['tgl_kembali'])) { ?>
                                    <div><span class="text-muted">Kembali:</span> <?php echo htmlspecialchars($r['tgl_kembali']); ?> (<?php echo htmlspecialchars($r['kondisi_kembali'] ?? '-'); ?>)</div>
                                    <div class="fw-bold <?php echo $denda > 0 ? 'text-danger' : 'text-success'; ?>">
                                        Denda: Rp <?php echo number_format($denda, 0, ',', '.'); ?>
                                    </div>
                                <?php } else { ?>
                                    <span class="text-muted">-</span>
                                <?php } ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?php echo $badge; ?> px-3 py-1 rounded-pill text-uppercase">
                                    <?php echo htmlspecialchars($st); ?>
                                </span>
                            </td>
                        </tr>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-4 text-muted fst-italic'>Tidak ada riwayat peminjaman siswa untuk filter ini.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>