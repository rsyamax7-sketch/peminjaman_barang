<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] != 'admin') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

// Ambil data untuk Grafik: Jumlah barang per kategori
$chart_labels = [];
$chart_data = [];
$q_cat = mysqli_query($conn, "SELECT k.nama_kategori, COUNT(b.id_barang) as total_barang FROM kategori k LEFT JOIN barang b ON k.id_kategori = b.id_kategori GROUP BY k.id_kategori");
while($row = mysqli_fetch_assoc($q_cat)) {
    $chart_labels[] = $row['nama_kategori'];
    $chart_data[] = $row['total_barang'];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <!-- Header Page -->
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Dashboard Administrator</h1>
            <p class="text-muted small mb-0">Selamat datang kembali, <b class="text-dark"><?php echo $_SESSION['nama_lengkap']; ?></b>. Berikut ringkasan sistem secara real-time.</p>
        </div>
        <div class="btn-toolbar mb-2 mb-md-0">
            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill shadow-sm">
                <i class="bi bi-calendar-event me-2 text-danger"></i><?php echo date('d F Y'); ?>
            </span>
        </div>
    </div>
    
    <!-- Statistik Cards (Termasuk Total Barang & Total Peminjaman) -->
    <div class="row g-4 mb-4">
        <!-- Total Barang -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 text-white overflow-hidden" style="background: linear-gradient(135deg, #198754 0%, #20c997 100%);">
                <div class="card-body p-4 position-relative">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 text-uppercase small fw-bold mb-1">Total Barang</h6>
                            <?php
                            $q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang");
                            $d = mysqli_fetch_assoc($q);
                            echo "<h2 class='fw-bold mb-0'>" . $d['total'] . "</h2>";
                            ?>
                        </div>
                        <div class="fs-1 text-white-50 opacity-50"><i class="bi bi-box-seam"></i></div>
                    </div>
                    <div class="mt-3 small text-white-50">
                        <i class="bi bi-check-circle me-1"></i> Inventaris tercatat
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Peminjaman -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 text-white overflow-hidden" style="background: linear-gradient(135deg, #800000 0%, #a83232 100%);">
                <div class="card-body p-4 position-relative">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 text-uppercase small fw-bold mb-1">Total Peminjaman</h6>
                            <?php
                            $q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman");
                            $d = mysqli_fetch_assoc($q);
                            echo "<h2 class='fw-bold mb-0'>" . $d['total'] . "</h2>";
                            ?>
                        </div>
                        <div class="fs-1 text-white-50 opacity-50"><i class="bi bi-journal-text"></i></div>
                    </div>
                    <div class="mt-3 small text-white-50">
                        <i class="bi bi-clock-history me-1"></i> Transaksi terekam
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Kategori -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 text-dark overflow-hidden" style="background: linear-gradient(135deg, #ffc107 0%, #ffca2c 100%);">
                <div class="card-body p-4 position-relative">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-black-50 text-uppercase small fw-bold mb-1">Total Kategori</h6>
                            <?php
                            $q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM kategori");
                            $d = mysqli_fetch_assoc($q);
                            echo "<h2 class='fw-bold mb-0'>" . $d['total'] . "</h2>";
                            ?>
                        </div>
                        <div class="fs-1 text-black-50 opacity-50"><i class="bi bi-tags-fill"></i></div>
                    </div>
                    <div class="mt-3 small text-black-50">
                        <i class="bi bi-folder2-open me-1"></i> Klasifikasi alat
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Pengguna -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 text-white overflow-hidden" style="background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%);">
                <div class="card-body p-4 position-relative">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 text-uppercase small fw-bold mb-1">Total Pengguna</h6>
                            <?php
                            $q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
                            $d = mysqli_fetch_assoc($q);
                            echo "<h2 class='fw-bold mb-0'>" . $d['total'] . "</h2>";
                            ?>
                        </div>
                        <div class="fs-1 text-white-50 opacity-50"><i class="bi bi-people-fill"></i></div>
                    </div>
                    <div class="mt-3 small text-white-50">
                        <i class="bi bi-shield-check me-1"></i> Seluruh role aktif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row: Chart & Stok Menipis -->
    <div class="row g-4">
        <!-- Grafik Statistik Barang per Kategori -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-bar-chart-fill me-2 text-danger"></i>Statistik Barang per Kategori</h5>
                </div>
                <div class="card-body p-4">
                    <div style="height: 300px;">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Peringatan Stok Menipis -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i>Stok Menipis (&le; 5)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light text-uppercase text-muted">
                                <tr>
                                    <th class="py-3 px-3">Nama Barang</th>
                                    <th class="py-3 text-center">Stok</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_stok = mysqli_query($conn, "SELECT * FROM barang WHERE stok <= 5 ORDER BY stok ASC LIMIT 5");
                                if (mysqli_num_rows($q_stok) > 0) {
                                    while ($s = mysqli_fetch_assoc($q_stok)) {
                                ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="fw-bold text-dark"><?php echo $s['nama_barang']; ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;"><code><?php echo $s['kode_barang']; ?></code></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-danger bg-opacity-10 text-danger px-2 py-1 fw-bold">
                                            <?php echo $s['stok']; ?> unit
                                        </span>
                                    </td>
                                </tr>
                                <?php 
                                    }
                                } else {
                                    echo "<tr><td colspan='2' class='text-center py-4 text-muted fst-italic'>Tidak ada barang dengan stok menipis.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Chart.js CDN & Skrip Grafik -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('barChart').getContext('2d');
    const barChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Jumlah Barang',
                data: <?php echo json_encode($chart_data); ?>,
                backgroundColor: 'rgba(128, 0, 0, 0.8)',
                borderColor: 'rgba(128, 0, 0, 1)',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>