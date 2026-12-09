<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'peminjam') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$id_user = (int)($_SESSION['id_user'] ?? 0);

// Cek status akun siswa
$qAkun = mysqli_query($conn, "SELECT status FROM users WHERE id_user = $id_user LIMIT 1");
$dAkun = $qAkun ? mysqli_fetch_assoc($qAkun) : null;
$akunAktif = (($dAkun['status'] ?? 'aktif') === 'aktif');

$cari = trim((string)($_GET['cari'] ?? ''));
$katFilter = (int)($_GET['kategori'] ?? 0);

$where = [];
if ($cari !== '') {
    $cariEsc = mysqli_real_escape_string($conn, $cari);
    $where[] = "(b.nama_barang LIKE '%$cariEsc%' OR b.kode_barang LIKE '%$cariEsc%' OR COALESCE(b.keterangan, '') LIKE '%$cariEsc%')";
}
if ($katFilter > 0) {
    $where[] = "b.id_kategori = $katFilter";
}
$whereSql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$qKategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
$qBarang = mysqli_query($conn, "
    SELECT b.*, k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    $whereSql
    ORDER BY b.nama_barang ASC
");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
    .btn-emerald {
        background-color: #047857;
        color: #fff;
        border: none;
    }
    .btn-emerald:hover {
        background-color: #065f46;
        color: #fff;
    }
    .catalog-card {
        border: 1px solid rgba(4, 120, 87, 0.1);
        border-radius: 1.1rem;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .catalog-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 0.85rem 1.75rem rgba(4, 120, 87, 0.12) !important;
    }
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-4 border-bottom gap-2">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Katalog Barang Siswa</h1>
            <p class="text-muted small mb-0">Pilih barang praktik yang tersedia untuk diajukan peminjamannya oleh siswa.</p>
        </div>
        <a href="ajukan_pinjam.php" class="btn btn-emerald fw-semibold rounded-3">
            <i class="bi bi-plus-circle me-1"></i> Form Ajukan Pinjam
        </a>
    </div>

    <?php if (!$akunAktif) { ?>
        <div class="alert alert-warning rounded-3 shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Akun siswa Anda berstatus <strong>NONAKTIF</strong>. Silakan hubungi petugas untuk mengaktifkan akun sebelum mengajukan peminjaman.
        </div>
    <?php } ?>

    <!-- Filter Katalog -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0" style="color: #047857;"><i class="bi bi-search"></i></span>
                        <input type="text" name="cari" class="form-control border-start-0 ps-0" value="<?php echo htmlspecialchars($cari); ?>" placeholder="Cari nama barang atau kode barang...">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="kategori" class="form-select">
                        <option value="0">-- Semua Kategori --</option>
                        <?php
                        if ($qKategori) {
                            while ($k = mysqli_fetch_assoc($qKategori)) {
                                $sel = ((int)$k['id_kategori'] === $katFilter) ? 'selected' : '';
                                echo "<option value='" . (int)$k['id_kategori'] . "' $sel>" . htmlspecialchars($k['nama_kategori']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-emerald w-100 fw-semibold rounded-3">Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar Katalog -->
    <div class="row g-4">
        <?php
        if ($qBarang && mysqli_num_rows($qBarang) > 0) {
            while ($b = mysqli_fetch_assoc($qBarang)) {
                $idB = (int)$b['id_barang'];
                $stok = (int)$b['stok'];
                $kondisi = (string)$b['kondisi'];
                $bisaPinjam = ($akunAktif && $stok > 0 && $kondisi !== 'rusak berat');

                $badgeKondisi = match ($kondisi) {
                    'baik'         => 'bg-success bg-opacity-10 text-success',
                    'rusak ringan' => 'bg-warning bg-opacity-25 text-dark',
                    default        => 'bg-danger bg-opacity-10 text-danger'
                };
        ?>
        <div class="col-md-6 col-xl-4">
            <div class="card catalog-card shadow-sm h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-light text-secondary border rounded-pill px-3 py-1">
                                <?php echo htmlspecialchars($b['nama_kategori'] ?? 'Umum'); ?>
                            </span>
                            <span class="badge <?php echo $badgeKondisi; ?> rounded-pill px-3 py-1 text-uppercase">
                                <?php echo htmlspecialchars($kondisi); ?>
                            </span>
                        </div>

                        <h5 class="fw-bold text-dark mt-2 mb-1"><?php echo htmlspecialchars($b['nama_barang']); ?></h5>
                        <div class="small text-muted mb-3">Kode: <code><?php echo htmlspecialchars($b['kode_barang']); ?></code></div>

                        <?php if (!empty($b['keterangan'])) { ?>
                            <p class="small text-secondary mb-3"><?php echo htmlspecialchars($b['keterangan']); ?></p>
                        <?php } ?>
                    </div>

                    <div class="pt-3 border-top d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <span class="small text-muted d-block">Stok Tersedia</span>
                            <span class="fw-bold fs-5 <?php echo $stok > 0 ? 'text-dark' : 'text-danger'; ?>">
                                <?php echo $stok; ?> <small class="fw-normal fs-6 text-muted">unit</small>
                            </span>
                        </div>

                        <?php if ($bisaPinjam) { ?>
                            <a href="ajukan_pinjam.php?id_barang=<?php echo $idB; ?>" class="btn btn-emerald fw-semibold rounded-3 px-3">
                                <i class="bi bi-bag-plus me-1"></i> Ajukan Pinjam
                            </a>
                        <?php } else { ?>
                            <button type="button" class="btn btn-secondary btn-sm rounded-3 px-3" disabled>
                                Tidak Tersedia
                            </button>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
            }
        } else {
            echo "<div class='col-12'><div class='card border-0 shadow-sm rounded-4 p-5 text-center text-muted fst-italic'>Tidak ada barang yang sesuai dengan pencarian.</div></div>";
        }
        ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>