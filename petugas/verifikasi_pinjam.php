<?php
session_start();
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['petugas', 'admin'])) {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$pesan = '';
$error = '';
$id_petugas = (int)($_SESSION['id_user'] ?? 0);

// Proses Verifikasi / Ubah Status Akun Peminjam (aktif / nonaktif)
if (isset($_POST['aksi_verifikasi'])) {
    $id_user_target = (int)($_POST['id_user'] ?? 0);
    $status_baru = $_POST['status_akun'] ?? '';
    $catatan_verif = trim($_POST['catatan_verifikasi'] ?? '');

    $qUser = mysqli_query($conn, "
        SELECT id_user, nama_lengkap, username, role, status
        FROM users
        WHERE id_user = $id_user_target
        LIMIT 1
    ");
    $uTarget = $qUser ? mysqli_fetch_assoc($qUser) : null;

    if (!$uTarget || $uTarget['role'] !== 'peminjam') {
        $error = "Data peminjam tidak ditemukan.";
    } elseif (!in_array($status_baru, ['aktif', 'nonaktif'], true)) {
        $error = "Pilihan status peminjam tidak valid.";
    } else {
        $statusEsc = mysqli_real_escape_string($conn, $status_baru);
        $okUpdate = mysqli_query($conn, "
            UPDATE users
            SET status = '$statusEsc'
            WHERE id_user = $id_user_target
        ");

        if ($okUpdate) {
            $labelStatus = $status_baru === 'aktif' ? 'Terverifikasi / Aktif' : 'Nonaktif';
            $ketTambahan = $catatan_verif !== '' ? " (" . $catatan_verif . ")" : "";
            $ketLog = mysqli_real_escape_string(
                $conn,
                "Verifikasi peminjam {$uTarget['nama_lengkap']} ({$uTarget['username']}) -> {$labelStatus}{$ketTambahan}"
            );
            $petugasSql = $id_petugas > 0 ? $id_petugas : "NULL";

            mysqli_query($conn, "
                INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                VALUES ($petugasSql, 'Verifikasi Peminjam', '$ketLog')
            ");

            $pesan = "Status peminjam <strong>" . htmlspecialchars($uTarget['nama_lengkap']) . "</strong> berhasil diperbarui menjadi <strong>" . strtoupper($status_baru) . "</strong>.";
        } else {
            $error = "Gagal memperbarui status peminjam: " . htmlspecialchars(mysqli_error($conn));
        }
    }
}

$cari = trim($_GET['cari'] ?? '');
$whereExtra = "";
if ($cari !== '') {
    $cariEsc = mysqli_real_escape_string($conn, $cari);
    $whereExtra = " AND (u.nama_lengkap LIKE '%$cariEsc%' OR u.username LIKE '%$cariEsc%' OR COALESCE(u.no_telp, '') LIKE '%$cariEsc%')";
}

$qPeminjam = mysqli_query($conn, "
    SELECT
        u.id_user,
        u.nama_lengkap,
        u.username,
        u.no_telp,
        u.status,
        COUNT(p.id_peminjaman) AS total_pinjam,
        SUM(CASE WHEN p.status = 'disetujui' THEN 1 ELSE 0 END) AS pinjam_aktif,
        SUM(CASE WHEN p.status = 'menunggu' THEN 1 ELSE 0 END) AS pinjam_menunggu
    FROM users u
    LEFT JOIN peminjaman p ON p.id_user = u.id_user
    WHERE u.role = 'peminjam' $whereExtra
    GROUP BY u.id_user, u.nama_lengkap, u.username, u.no_telp, u.status
    ORDER BY u.nama_lengkap ASC
");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
    .btn-maroon {
        background-color: #800000;
        color: #fff;
        border: none;
    }
    .btn-maroon:hover {
        background-color: #600000;
        color: #fff;
    }
    .avatar-peminjam {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background-color: rgba(128, 0, 0, 0.12);
        color: #800000;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-4 border-bottom gap-2">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Verifikasi Peminjam</h1>
            <p class="text-muted small mb-0">Periksa data peminjam, pantau status transaksi, dan aktifkan atau nonaktifkan akun.</p>
        </div>
        <a href="peminjaman.php" class="btn btn-maroon fw-semibold rounded-3">
            <i class="bi bi-check2-square me-1"></i> Verifikasi Pinjaman
        </a>
    </div>

    <?php if ($pesan !== '') { ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo $pesan; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php } ?>

    <?php if ($error !== '') { ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php } ?>

    <!-- Pencarian -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-danger"><i class="bi bi-person-search"></i></span>
                        <input type="text" name="cari" class="form-control border-start-0 ps-0" value="<?php echo htmlspecialchars($cari); ?>" placeholder="Cari nama peminjam, username, atau no. telepon...">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-dark w-100 fw-semibold rounded-3">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Peminjam -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-person-check me-2" style="color: #800000;"></i>Daftar Peminjam
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-muted">
                        <tr>
                            <th class="py-3 px-4">Nama Peminjam</th>
                            <th class="py-3">Username</th>
                            <th class="py-3">No. Telepon</th>
                            <th class="py-3 text-center">Transaksi</th>
                            <th class="py-3 text-center">Status Akun</th>
                            <th class="py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($qPeminjam && mysqli_num_rows($qPeminjam) > 0) {
                            while ($u = mysqli_fetch_assoc($qPeminjam)) {
                                $idU = (int)$u['id_user'];
                                $namaTampil = (string)($u['nama_lengkap'] ?? 'Peminjam');
                                $inisial = strtoupper(substr($namaTampil, 0, 1));
                                $stAkun = strtolower((string)($u['status'] ?? 'aktif'));
                                $badgeSt = $stAkun === 'aktif'
                                    ? 'bg-success bg-opacity-10 text-success border border-success'
                                    : 'bg-danger bg-opacity-10 text-danger border border-danger';
                        ?>
                        <tr>
                            <td class="px-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="avatar-peminjam"><?php echo htmlspecialchars($inisial); ?></div>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($namaTampil); ?></div>
                                </div>
                            </td>
                            <td><code><?php echo htmlspecialchars($u['username']); ?></code></td>
                            <td><?php echo htmlspecialchars(!empty($u['no_telp']) ? $u['no_telp'] : '-'); ?></td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border rounded-pill px-2">
                                    Total: <?php echo (int)$u['total_pinjam']; ?>
                                </span>
                                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2">
                                    Aktif: <?php echo (int)$u['pinjam_aktif']; ?>
                                </span>
                                <span class="badge bg-warning bg-opacity-15 text-dark rounded-pill px-2">
                                    Tunggu: <?php echo (int)$u['pinjam_menunggu']; ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge <?php echo $badgeSt; ?> px-3 py-1 rounded-pill text-uppercase">
                                    <?php echo htmlspecialchars($stAkun); ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button"
                                        class="btn btn-sm btn-maroon fw-semibold rounded-3 px-3"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalVerifUser<?php echo $idU; ?>">
                                    <i class="bi bi-shield-check me-1"></i> Verifikasi
                                </button>
                            </td>
                        </tr>

                        <!-- Modal Verifikasi Peminjam -->
                        <div class="modal fade" id="modalVerifUser<?php echo $idU; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header text-white" style="background-color: #800000;">
                                        <h5 class="modal-title fw-bold">
                                            <i class="bi bi-shield-check me-2"></i>Verifikasi Peminjam
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body p-4 text-start">
                                            <input type="hidden" name="id_user" value="<?php echo $idU; ?>">
                                            <div class="p-3 rounded-3 bg-light mb-3 small">
                                                <div><strong>Nama Lengkap:</strong> <?php echo htmlspecialchars($namaTampil); ?></div>
                                                <div><strong>Username:</strong> <?php echo htmlspecialchars($u['username']); ?></div>
                                                <div><strong>No. Telepon:</strong> <?php echo htmlspecialchars(!empty($u['no_telp']) ? $u['no_telp'] : '-'); ?></div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Status Akun Peminjam</label>
                                                <select name="status_akun" class="form-select rounded-3" required>
                                                    <option value="aktif" <?php echo $stAkun === 'aktif' ? 'selected' : ''; ?>>Aktif (Terverifikasi & Bisa Meminjam)</option>
                                                    <option value="nonaktif" <?php echo $stAkun === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif (Ditangguhkan)</option>
                                                </select>
                                            </div>

                                            <div class="mb-0">
                                                <label class="form-label fw-bold small">Catatan Verifikasi (Opsional)</label>
                                                <input type="text" name="catatan_verifikasi" class="form-control rounded-3" placeholder="Contoh: Identitas siswa sudah sesuai">
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light px-4 py-3">
                                            <button type="button" class="btn btn-secondary btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="aksi_verifikasi" class="btn btn-maroon btn-sm fw-bold rounded-3 px-4">
                                                Simpan Status
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-4 text-muted fst-italic'>Belum ada data peminjam.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>