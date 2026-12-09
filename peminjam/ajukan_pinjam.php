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
$batasLimitPinjam = 3;

// Cek status akun siswa
$qAkun = mysqli_query($conn, "SELECT nama_lengkap, username, status FROM users WHERE id_user = $id_user LIMIT 1");
$dAkun = $qAkun ? mysqli_fetch_assoc($qAkun) : null;
$akunAktif = (($dAkun['status'] ?? 'aktif') === 'aktif');

// Hitung jumlah transaksi peminjaman aktif / menunggu milik siswa (limit maksimal 3)
$qAktifUser = mysqli_query($conn, "
    SELECT COUNT(*) AS jml
    FROM peminjaman
    WHERE id_user = $id_user AND status IN ('menunggu', 'disetujui')
");
$jmlAktifUser = (int)(mysqli_fetch_assoc($qAktifUser)['jml'] ?? 0);
$sisaKuotaPinjam = max(0, $batasLimitPinjam - $jmlAktifUser);

$selectedBarangId = (int)($_POST['id_barang'] ?? ($_GET['id_barang'] ?? 0));
$jumlahInput = (int)($_POST['jumlah'] ?? 1);
$tglPinjamInput = trim((string)($_POST['tgl_pinjam'] ?? date('Y-m-d')));
$tglKembaliInput = trim((string)($_POST['tgl_kembali_rencana'] ?? date('Y-m-d', strtotime('+3 days'))));
$catatanInput = trim((string)($_POST['catatan'] ?? ''));

if (isset($_POST['submit_ajukan_pinjam'])) {
    // Re-query jumlah pinjaman aktif/menunggu tepat sebelum insert agar aman dari submit ganda
    $qCekLimit = mysqli_query($conn, "
        SELECT COUNT(*) AS jml
        FROM peminjaman
        WHERE id_user = $id_user AND status IN ('menunggu', 'disetujui')
    ");
    $jmlAktifUser = (int)(mysqli_fetch_assoc($qCekLimit)['jml'] ?? 0);
    $sisaKuotaPinjam = max(0, $batasLimitPinjam - $jmlAktifUser);

    $qBrg = mysqli_query($conn, "SELECT id_barang, nama_barang, kode_barang, stok, kondisi FROM barang WHERE id_barang = $selectedBarangId LIMIT 1");
    $brg = $qBrg ? mysqli_fetch_assoc($qBrg) : null;

    if (!$akunAktif) {
        $error = "Akun siswa Anda berstatus <strong>NONAKTIF</strong>. Silakan hubungi petugas terlebih dahulu.";
    } elseif ($jmlAktifUser >= $batasLimitPinjam) {
        $error = "Limit peminjaman Anda sudah penuh (<strong>$jmlAktifUser / $batasLimitPinjam</strong> transaksi aktif atau menunggu). Kembalikan atau selesaikan pinjaman terlebih dahulu.";
    } elseif (!$brg) {
        $error = "Silakan pilih barang yang ingin dipinjam.";
    } elseif ((string)$brg['kondisi'] === 'rusak berat') {
        $error = "Barang dengan kondisi <strong>rusak berat</strong> tidak dapat dipinjam.";
    } elseif ($jumlahInput < 1 || $jumlahInput > (int)$brg['stok']) {
        $error = "Jumlah pinjam harus antara 1 sampai " . (int)$brg['stok'] . " unit.";
    } elseif ($tglPinjamInput === '' || $tglKembaliInput === '' || $tglKembaliInput < $tglPinjamInput) {
        $error = "Tanggal rencana kembali tidak boleh lebih awal dari tanggal pinjam.";
    } else {
        $tglPinjamEsc = mysqli_real_escape_string($conn, $tglPinjamInput);
        $tglKembaliEsc = mysqli_real_escape_string($conn, $tglKembaliInput);
        $catatanEsc = mysqli_real_escape_string($conn, mb_substr($catatanInput, 0, 200));

        $insertedId = 0;
        try {
            $resSp = mysqli_query($conn, "CALL sp_ajukan_peminjaman($id_user, $selectedBarangId, $jumlahInput, '$tglPinjamEsc', '$tglKembaliEsc')");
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
                VALUES ($id_user, $selectedBarangId, $jumlahInput, '$tglPinjamEsc', '$tglKembaliEsc', 'menunggu', " . ($catatanEsc !== '' ? "'$catatanEsc'" : "NULL") . ")
            ");
            if ($okIns) {
                $insertedId = (int)mysqli_insert_id($conn);
            }
        } elseif ($catatanEsc !== '') {
            mysqli_query($conn, "UPDATE peminjaman SET catatan = '$catatanEsc' WHERE id_peminjaman = $insertedId");
        }

        if ($insertedId > 0) {
            $jmlAktifUser++;
            $sisaKuotaPinjam = max(0, $batasLimitPinjam - $jmlAktifUser);
            $pesan = "Pengajuan peminjaman <strong>" . htmlspecialchars($brg['nama_barang']) . "</strong> (" . $jumlahInput . " unit) berhasil diajukan dengan kode <strong>#PJM-" . str_pad($insertedId, 4, '0', STR_PAD_LEFT) . "</strong>. Sisa limit pinjam Anda: <strong>$sisaKuotaPinjam dari $batasLimitPinjam</strong>.";
            $catatanInput = '';
            $jumlahInput = 1;
        } else {
            $error = "Gagal menyimpan pengajuan peminjaman. Silakan coba lagi.";
        }
    }
}

$qDaftarBarang = mysqli_query($conn, "
    SELECT b.id_barang, b.kode_barang, b.nama_barang, b.stok, b.kondisi, k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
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
    .hero-emerald {
        background: linear-gradient(125deg, #047857 0%, #059669 55%, #064e3b 100%);
        border-radius: 1.25rem;
    }
    .form-card {
        border: 1px solid rgba(4, 120, 87, 0.12);
        border-radius: 1.15rem;
    }
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="hero-emerald p-4 p-md-5 mb-4 text-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge px-3 py-2 rounded-pill mb-2" style="background-color: rgba(255,255,255,0.18);">
                <i class="bi bi-bag-plus me-1"></i> Limit Maksimal <?php echo $batasLimitPinjam; ?> Pinjaman
            </span>
            <h1 class="h3 fw-bold mb-1">Ajukan Peminjaman Barang</h1>
            <p class="mb-0 text-white-50 small">Lengkapi detail barang, jumlah unit, serta jadwal pinjam dan rencana pengembalian.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="katalog_barang.php" class="btn btn-light fw-bold px-3 py-2 rounded-3 shadow-sm" style="color: #047857;">
                <i class="bi bi-grid me-1"></i> Katalog Barang
            </a>
            <a href="riwayat.php" class="btn btn-outline-light fw-semibold px-3 py-2 rounded-3">
                <i class="bi bi-clock-history me-1"></i> Riwayat Saya
            </a>
        </div>
    </div>

    <?php if ($pesan !== '') { ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo $pesan; ?>
            <a href="riwayat.php" class="alert-link ms-2">Lihat di Riwayat</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php } ?>

    <?php if ($error !== '') { ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php } elseif ($akunAktif && $jmlAktifUser >= $batasLimitPinjam) { ?>
        <div class="alert alert-warning rounded-3 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Anda telah mencapai batas maksimal <strong><?php echo $batasLimitPinjam; ?> peminjaman</strong> aktif/menunggu. Form pengajuan dikunci sementara hingga ada barang yang dikembalikan.
        </div>
    <?php } ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card form-card shadow-sm">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-pencil-square me-2" style="color: #047857;"></i>Formulir Peminjaman Barang
                    </h5>
                    <span class="badge rounded-pill px-3 py-2" style="background-color: rgba(4, 120, 87, 0.12); color: #047857;">
                        Sisa Limit: <?php echo $sisaKuotaPinjam; ?> / <?php echo $batasLimitPinjam; ?>
                    </span>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Pilih Barang</label>
                            <select name="id_barang" id="pilihBarang" class="form-select rounded-3" required onchange="updateInfoBarang()">
                                <option value="" data-stok="0" data-kode="-" data-kondisi="-">-- Pilih Barang Praktik --</option>
                                <?php
                                if ($qDaftarBarang) {
                                    while ($b = mysqli_fetch_assoc($qDaftarBarang)) {
                                        $idB = (int)$b['id_barang'];
                                        $stokB = (int)$b['stok'];
                                        $kondisiB = (string)$b['kondisi'];
                                        $disabled = ($stokB <= 0 || $kondisiB === 'rusak berat') ? 'disabled' : '';
                                        $sel = ($idB === $selectedBarangId && $disabled === '') ? 'selected' : '';
                                        $label = htmlspecialchars($b['nama_barang']) . " (" . htmlspecialchars($b['kode_barang']) . ") — Stok: $stokB • Kondisi: " . strtoupper($kondisiB);
                                        echo "<option value='$idB' data-stok='$stokB' data-kode='" . htmlspecialchars($b['kode_barang']) . "' data-kondisi='" . htmlspecialchars($kondisiB) . "' $sel $disabled>$label</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-4">
                                <label class="form-label fw-bold small">Jumlah Unit</label>
                                <input type="number" name="jumlah" id="inputJumlah" class="form-control rounded-3" min="1" value="<?php echo max(1, $jumlahInput); ?>" required>
                                <small class="text-muted" id="infoStok">Stok maks: -</small>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label fw-bold small">Tanggal Pinjam</label>
                                <input type="date" name="tgl_pinjam" class="form-control rounded-3" value="<?php echo htmlspecialchars($tglPinjamInput); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label fw-bold small">Rencana Kembali</label>
                                <input type="date" name="tgl_kembali_rencana" class="form-control rounded-3" value="<?php echo htmlspecialchars($tglKembaliInput); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small">Keperluan / Catatan Siswa</label>
                            <textarea name="catatan" class="form-control rounded-3" rows="3" placeholder="Contoh: Untuk kegiatan praktik mata pelajaran TKJ / Lab..."><?php echo htmlspecialchars($catatanInput); ?></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="katalog_barang.php" class="btn btn-light border rounded-3 px-4">Kembali</a>
                            <button type="submit" name="submit_ajukan_pinjam" class="btn btn-emerald fw-bold rounded-3 px-4" <?php echo (!$akunAktif || $jmlAktifUser >= $batasLimitPinjam) ? 'disabled' : ''; ?>>
                                <i class="bi bi-send me-1"></i> Ajukan Peminjaman
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-dark mb-3">
                        <i class="bi bi-person-lines-fill me-2" style="color: #047857;"></i>Informasi Siswa
                    </h6>
                    <div class="small mb-2"><strong>Nama:</strong> <?php echo htmlspecialchars($dAkun['nama_lengkap'] ?? ($_SESSION['nama_lengkap'] ?? 'Siswa')); ?></div>
                    <div class="small mb-2"><strong>Username:</strong> <code><?php echo htmlspecialchars($dAkun['username'] ?? ($_SESSION['username'] ?? '-')); ?></code></div>
                    <div class="small mb-2">
                        <strong>Status Akun:</strong>
                        <span class="badge <?php echo $akunAktif ? 'bg-success' : 'bg-danger'; ?> rounded-pill">
                            <?php echo strtoupper($dAkun['status'] ?? 'aktif'); ?>
                        </span>
                    </div>
                    <div class="small mb-2">
                        <strong>Limit Peminjaman:</strong>
                        <span class="fw-bold <?php echo $jmlAktifUser >= $batasLimitPinjam ? 'text-danger' : 'text-success'; ?>">
                            <?php echo $jmlAktifUser; ?> / <?php echo $batasLimitPinjam; ?> terpakai
                        </span>
                    </div>
                    <div class="small mb-3">
                        <strong>Sisa Kuota:</strong>
                        <span class="fw-bold"><?php echo $sisaKuotaPinjam; ?> pengajuan</span>
                    </div>
                    <hr>
                    <div class="small text-muted">
                        <div class="fw-semibold text-dark mb-1">Ketentuan Peminjaman:</div>
                        <ul class="ps-3 mb-0">
                            <li>Limit maksimal <strong><?php echo $batasLimitPinjam; ?> transaksi</strong> aktif atau menunggu persetujuan.</li>
                            <li>Barang akan diserahkan setelah diterima/disetujui petugas.</li>
                            <li>Kembalikan barang tepat waktu sesuai rencana kembali.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function updateInfoBarang() {
    const sel = document.getElementById('pilihBarang');
    const opt = sel.options[sel.selectedIndex];
    const stok = parseInt(opt ? (opt.getAttribute('data-stok') || '0') : '0', 10);
    const inputJml = document.getElementById('inputJumlah');
    const infoStok = document.getElementById('infoStok');

    if (stok > 0) {
        inputJml.max = stok;
        if (parseInt(inputJml.value || '1', 10) > stok) {
            inputJml.value = stok;
        }
        infoStok.textContent = 'Stok tersedia: ' + stok + ' unit';
    } else {
        inputJml.removeAttribute('max');
        infoStok.textContent = 'Stok maks: -';
    }
}
document.addEventListener('DOMContentLoaded', updateInfoBarang);
</script>

<?php include '../includes/footer.php'; ?>