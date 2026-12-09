<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'peminjam') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$pesan = '';
$error = '';
$id_user = (int)($_SESSION['id_user'] ?? 0);

$qAkun = mysqli_query($conn, "SELECT status FROM users WHERE id_user = $id_user LIMIT 1");
$dAkun = $qAkun ? mysqli_fetch_assoc($qAkun) : null;
$akunAktif = (($dAkun['status'] ?? 'aktif') === 'aktif');

if (isset($_POST['ajukan_peminjaman'])) {
    $id_barang = (int)($_POST['id_barang'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 1);
    $tgl_pinjam = trim((string)($_POST['tgl_pinjam'] ?? date('Y-m-d')));
    $tgl_kembali_rencana = trim((string)($_POST['tgl_kembali_rencana'] ?? ''));
    $catatan = trim((string)($_POST['catatan'] ?? ''));

    $qBrg = mysqli_query($conn, "SELECT id_barang, nama_barang, stok, kondisi FROM barang WHERE id_barang = $id_barang LIMIT 1");
    $brg = $qBrg ? mysqli_fetch_assoc($qBrg) : null;

    $qAktifUser = mysqli_query($conn, "
        SELECT COUNT(*) AS jml
        FROM peminjaman
        WHERE id_user = $id_user AND status IN ('menunggu', 'disetujui')
    ");
    $jmlAktifUser = (int)(mysqli_fetch_assoc($qAktifUser)['jml'] ?? 0);

    if (!$akunAktif) {
        $error = "Akun siswa Anda sedang berstatus nonaktif. Silakan hubungi petugas.";
    } elseif (!$brg) {
        $error = "Barang tidak ditemukan.";
    } elseif ($jmlAktifUser >= 3) {
        $error = "Batas maksimal siswa adalah 3 peminjaman aktif/menunggu.";
    } elseif ($jumlah < 1 || $jumlah > (int)$brg['stok']) {
        $error = "Jumlah pinjam harus antara 1 sampai " . (int)$brg['stok'] . " unit.";
    } elseif ($tgl_pinjam === '' || $tgl_kembali_rencana === '' || $tgl_kembali_rencana < $tgl_pinjam) {
        $error = "Tanggal rencana kembali tidak boleh lebih awal dari tanggal pinjam.";
    } else {
        $tglPinjamEsc = mysqli_real_escape_string($conn, $tgl_pinjam);
        $tglKembaliEsc = mysqli_real_escape_string($conn, $tgl_kembali_rencana);
        $catatanEsc = mysqli_real_escape_string($conn, mb_substr($catatan, 0, 200));

        $insertedId = 0;
        try {
            $resSp = mysqli_query($conn, "CALL sp_ajukan_peminjaman($id_user, $id_barang, $jumlah, '$tglPinjamEsc', '$tglKembaliEsc')");
            if ($resSp && $rowSp = mysqli_fetch_assoc($resSp)) {
                $insertedId = (int)($rowSp['id_peminjaman_baru'] ?? 0);
            }
            while (mysqli_more_results($conn) && mysqli_next_result($conn)) {
                if ($extra = mysqli_store_result($conn)) {
                    mysqli_free_result($extra);
                }
            }
        } catch (Throwable $e) {
            while (mysqli_more_results($conn) && mysqli_next_result($conn)) {
                if ($extra = mysqli_store_result($conn)) {
                    mysqli_free_result($extra);
                }
            }
            $insertedId = 0;
        }

        if ($insertedId <= 0) {
            $okIns = mysqli_query($conn, "
                INSERT INTO peminjaman (id_user, id_barang, jumlah, tgl_pinjam, tgl_kembali_rencana, status, catatan)
                VALUES ($id_user, $id_barang, $jumlah, '$tglPinjamEsc', '$tglKembaliEsc', 'menunggu', " . ($catatanEsc !== '' ? "'$catatanEsc'" : "NULL") . ")
            ");
            if ($okIns) {
                $insertedId = (int)mysqli_insert_id($conn);
            }
        } elseif ($catatanEsc !== '') {
            mysqli_query($conn, "UPDATE peminjaman SET catatan = '$catatanEsc' WHERE id_peminjaman = $insertedId");
        }

        if ($insertedId > 0) {
            $pesan = "Pengajuan siswa untuk <strong>" . htmlspecialchars($brg['nama_barang']) . "</strong> (" . $jumlah . " unit) berhasil dikirim dengan kode <strong>#PJM-" . str_pad($insertedId, 4, '0', STR_PAD_LEFT) . "</strong>.";
        } else {
            $error = "Gagal mengajukan peminjaman. Silakan coba lagi.";
        }
    }
}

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
    .header-emerald {
        background: linear-gradient(125deg, #047857 0%, #064e3b 100%);
    }
    .catalog-card {
        border: 1px solid rgba(4, 120, 87, 0.08);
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
            <p class="text-muted small mb-0">Pilih alat praktik yang tersedia untuk diajukan oleh siswa (maksimal 3 pinjaman aktif/menunggu).</p>
        </div>
        <a href="riwayat.php" class="btn btn-emerald fw-semibold rounded-3">
            <i class="bi bi-clock-history me-1"></i> Riwayat Siswa
        </a>
    </div>

    <?php if (!$akunAktif) { ?>
        <div class="alert alert-warning rounded-3 shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Akun siswa Anda berstatus <strong>NONAKTIF</strong>. Hubungi petugas untuk mengaktifkan akun sebelum mengajukan peminjaman.
        </div>
    <?php } ?>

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

                    <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                        <div>
                            <span class="small text-muted d-block">Stok Tersedia</span>
                            <span class="fw-bold fs-5 <?php echo $stok > 0 ? 'text-dark' : 'text-danger'; ?>">
                                <?php echo $stok; ?> <small class="fw-normal fs-6 text-muted">unit</small>
                            </span>
                        </div>

                        <?php if ($bisaPinjam) { ?>
                            <button type="button"
                                    class="btn btn-emerald fw-semibold rounded-3 px-3"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalPinjam<?php echo $idB; ?>">
                                <i class="bi bi-plus-circle me-1"></i> Ajukan
                            </button>
                        <?php } else { ?>
                            <button type="button" class="btn btn-secondary btn-sm rounded-3 px-3" disabled>
                                Tidak Tersedia
                            </button>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($bisaPinjam) { ?>
        <div class="modal fade" id="modalPinjam<?php echo $idB; ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-4 shadow">
                    <div class="modal-header text-white header-emerald">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-bag-plus me-2"></i>Ajukan Pinjam Siswa — <?php echo htmlspecialchars($b['nama_barang']); ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body p-4 text-start">
                            <input type="hidden" name="id_barang" value="<?php echo $idB; ?>">
                            <div class="p-3 rounded-3 bg-light mb-3 small">
                                <div><strong>Barang:</strong> <?php echo htmlspecialchars($b['nama_barang']); ?> (<code><?php echo htmlspecialchars($b['kode_barang']); ?></code>)</div>
                                <div><strong>Stok Tersedia:</strong> <?php echo $stok; ?> unit • <strong>Kondisi:</strong> <?php echo htmlspecialchars($kondisi); ?></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small">Jumlah Unit Dipinjam</label>
                                <input type="number" name="jumlah" class="form-control rounded-3" min="1" max="<?php echo $stok; ?>" value="1" required>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold small">Tanggal Pinjam</label>
                                    <input type="date" name="tgl_pinjam" class="form-control rounded-3" value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold small">Rencana Kembali</label>
                                    <input type="date" name="tgl_kembali_rencana" class="form-control rounded-3" value="<?php echo date('Y-m-d', strtotime('+3 days')); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>

                            <div class="mb-0">
                                <label class="form-label fw-bold small">Keperluan Praktik / Catatan Siswa</label>
                                <textarea name="catatan" class="form-control rounded-3" rows="2" placeholder="Contoh: Praktikum jaringan di lab komputer"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer bg-light px-4 py-3">
                            <button type="button" class="btn btn-secondary btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" name="ajukan_peminjaman" class="btn btn-emerald btn-sm fw-bold rounded-3 px-4">
                                Kirim Pengajuan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php } ?>
        <?php
            }
        } else {
            echo "<div class='col-12'><div class='card border-0 shadow-sm rounded-4 p-5 text-center text-muted fst-italic'>Tidak ada barang yang sesuai dengan pencarian.</div></div>";
        }
        ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>