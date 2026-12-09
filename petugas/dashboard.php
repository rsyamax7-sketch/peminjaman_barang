<?php
session_start();
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['petugas', 'admin'])) {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

function hitungAngkaAman($conn, $sql) {
    $res = mysqli_query($conn, $sql);
    if ($res && $row = mysqli_fetch_assoc($res)) {
        return (int)($row['total'] ?? 0);
    }
    return 0;
}

$jml_menunggu = hitungAngkaAman($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'menunggu'");
$jml_aktif = hitungAngkaAman($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'disetujui'");
$jml_kembali = hitungAngkaAman($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status IN ('dikembalikan', 'kembali')");
$jml_unit_tersedia = hitungAngkaAman($conn, "SELECT COUNT(*) AS total FROM unit_barang WHERE status_pinjam = 'tersedia'");

$q_terbaru = mysqli_query($conn, "
    SELECT p.*, u.nama_lengkap, u.username, b.nama_barang, b.kode_barang
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    ORDER BY FIELD(p.status, 'menunggu', 'disetujui', 'dikembalikan', 'kembali', 'ditolak'), p.id_peminjaman DESC
    LIMIT 6
");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
    .petugas-hero {
        background: linear-gradient(125deg, #4c1d95 0%, #5b21b6 55%, #3b0764 100%);
        border-radius: 1.25rem;
    }
    .hero-badge {
        background-color: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }
    .stat-card {
        border: 1px solid rgba(76, 29, 149, 0.10);
        border-radius: 1.1rem;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 0.85rem 1.75rem rgba(76, 29, 149, 0.14) !important;
    }
    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 0.9rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    .btn-dark-violet {
        background-color: #4c1d95;
        color: #fff;
        border: none;
    }
    .btn-dark-violet:hover {
        background-color: #3b0764;
        color: #fff;
    }
    .table thead th {
        font-size: 0.75rem;
        letter-spacing: 0.04em;
    }
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <!-- Hero Banner -->
    <div class="petugas-hero p-4 p-md-5 mb-4 text-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge hero-badge px-3 py-2 rounded-pill mb-2">
                <i class="bi bi-person-badge me-1"></i> Dashboard Petugas
            </span>
            <h1 class="h3 fw-bold mb-1">Halo, <?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Petugas'); ?></h1>
            <p class="mb-0 text-white-50 small">Pantau antrean pengajuan, verifikasi peminjam, dan kelola pengembalian barang praktik.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="peminjaman.php" class="btn btn-light fw-bold px-3 py-2 rounded-3 shadow-sm" style="color: #4c1d95;">
                <i class="bi bi-check2-square me-1"></i> Verifikasi Pinjam
            </a>
            <a href="pengembalian.php" class="btn btn-outline-light fw-semibold px-3 py-2 rounded-3">
                <i class="bi bi-arrow-return-left me-1"></i> Pengembalian
            </a>
        </div>
    </div>

    <!-- Statistik Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body p-4 d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Menunggu</div>
                        <div class="h2 fw-bold text-dark mt-1 mb-1"><?php echo $jml_menunggu; ?></div>
                        <span class="badge bg-warning bg-opacity-25 text-dark rounded-pill">Perlu verifikasi</span>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-25 text-warning">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body p-4 d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Dipinjam</div>
                        <div class="h2 fw-bold text-dark mt-1 mb-1"><?php echo $jml_aktif; ?></div>
                        <span class="badge rounded-pill" style="background-color: rgba(91, 33, 182, 0.14); color: #4c1d95;">Sedang aktif</span>
                    </div>
                    <div class="stat-icon" style="background-color: rgba(91, 33, 182, 0.14); color: #4c1d95;">
                        <i class="bi bi-bag-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body p-4 d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Dikembalikan</div>
                        <div class="h2 fw-bold text-dark mt-1 mb-1"><?php echo $jml_kembali; ?></div>
                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill">Selesai</span>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body p-4 d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Unit Tersedia</div>
                        <div class="h2 fw-bold text-dark mt-1 mb-1"><?php echo $jml_unit_tersedia; ?></div>
                        <span class="badge rounded-pill" style="background-color: rgba(76, 29, 149, 0.14); color: #3b0764;">Siap pakai</span>
                    </div>
                    <div class="stat-icon" style="background-color: rgba(76, 29, 149, 0.14); color: #3b0764;">
                        <i class="bi bi-upc-scan"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Transaksi Terbaru -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-clock-history me-2" style="color: #4c1d95;"></i>Aktivitas Peminjaman Terbaru
            </h5>
            <a href="peminjaman.php" class="btn btn-sm btn-dark-violet fw-semibold px-3 rounded-3">
                Kelola Semua <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase text-muted">
                        <tr>
                            <th class="py-3 px-4">ID</th>
                            <th class="py-3">Peminjam</th>
                            <th class="py-3">Barang</th>
                            <th class="py-3 text-center">Jumlah</th>
                            <th class="py-3">Rencana Kembali</th>
                            <th class="py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($q_terbaru && mysqli_num_rows($q_terbaru) > 0) {
                            while ($row = mysqli_fetch_assoc($q_terbaru)) {
                                $st = $row['status'];
                                $badge = match ($st) {
                                    'menunggu'     => 'bg-warning bg-opacity-25 text-dark border border-warning',
                                    'disetujui'    => 'bg-primary bg-opacity-10 text-primary border border-primary',
                                    'dikembalikan', 'kembali' => 'bg-success bg-opacity-10 text-success border border-success',
                                    'ditolak'      => 'bg-danger bg-opacity-10 text-danger border border-danger',
                                    default        => 'bg-secondary bg-opacity-10 text-secondary'
                                };
                        ?>
                        <tr>
                            <td class="px-4 fw-bold text-muted">#PJM-<?php echo str_pad((int)$row['id_peminjaman'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($row['username']); ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo htmlspecialchars($row['nama_barang']); ?></div>
                                <small class="text-muted"><code><?php echo htmlspecialchars($row['kode_barang']); ?></code></small>
                            </td>
                            <td class="text-center fw-bold"><?php echo (int)$row['jumlah']; ?></td>
                            <td><?php echo htmlspecialchars($row['tgl_kembali_rencana']); ?></td>
                            <td class="text-center">
                                <span class="badge <?php echo $badge; ?> px-3 py-1 rounded-pill text-uppercase">
                                    <?php echo htmlspecialchars($st); ?>
                                </span>
                            </td>
                        </tr>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-4 text-muted fst-italic'>Belum ada data peminjaman.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>