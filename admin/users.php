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
        <h1 class="h3 fw-bold text-dark mb-0">Manajemen Pengguna</h1>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-people me-2 text-danger"></i>Daftar Pengguna Sistem</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase fs-7 text-muted">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3">Nama Lengkap</th>
                            <th class="py-3">Username</th>
                            <th class="py-3">Role</th>
                            <th class="py-3">No Telp</th>
                            <th class="py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $data = mysqli_query($conn, "SELECT * FROM users");
                        while ($d = mysqli_fetch_assoc($data)) {
                            $badgeRole = $d['role'] == 'admin' ? 'bg-danger' : ($d['role'] == 'petugas' ? 'bg-warning text-dark' : 'bg-info text-dark');
                            $badgeStatus = $d['status'] == 'aktif' ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary';
                        ?>
                        <tr>
                            <td class="px-4 text-muted"><?php echo $no++; ?></td>
                            <td class="fw-bold text-dark"><?php echo $d['nama_lengkap']; ?></td>
                            <td><code><?php echo $d['username']; ?></code></td>
                            <td><span class="badge <?php echo $badgeRole; ?> px-2 py-1"><?php echo strtoupper($d['role']); ?></span></td>
                            <td><?php echo $d['no_telp'] ? $d['no_telp'] : '<span class="text-muted">-</span>'; ?></td>
                            <td class="text-center">
                                <span class="badge <?php echo $badgeStatus; ?> px-3 py-1 fw-semibold text-uppercase">
                                    <?php echo $d['status']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>