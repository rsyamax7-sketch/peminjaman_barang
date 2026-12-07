<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] != 'admin') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
        <h1 class="h3 fw-bold text-dark mb-0">Log Aktivitas Sistem</h1>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-clock-history me-2 text-danger"></i>Riwayat Aktivitas & Riwayat Keamanan</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase text-muted">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3">Waktu</th>
                            <th class="py-3">ID User</th>
                            <th class="py-3">Aktivitas</th>
                            <th class="py-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $data = mysqli_query($conn, "SELECT * FROM log_aktivitas ORDER BY waktu DESC");
                        while ($d = mysqli_fetch_assoc($data)) {
                        ?>
                        <tr>
                            <td class="px-4 text-muted"><?php echo $no++; ?></td>
                            <td class="text-muted"><i class="bi bi-calendar3 me-1"></i><?php echo $d['waktu']; ?></td>
                            <td><span class="badge bg-light text-dark border">ID: <?php echo $d['id_user'] ? $d['id_user'] : 'System'; ?></span></td>
                            <td class="fw-bold text-danger"><?php echo $d['aktivitas']; ?></td>
                            <td class="text-secondary"><?php echo $d['keterangan']; ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>