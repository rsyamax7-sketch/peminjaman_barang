<?php
session_start();
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['petugas', 'admin'], true)) {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$pesan = '';
$error = '';
$id_petugas = (int)($_SESSION['id_user'] ?? 0);
$preselectId = (int)($_GET['id_peminjaman'] ?? 0);

function bersihkanMultiResultKembali(mysqli $conn): void {
    while (mysqli_more_results($conn) && mysqli_next_result($conn)) {
        if ($res = mysqli_store_result($conn)) {
            mysqli_free_result($res);
        }
    }
}

// Proses Pengembalian Barang
if (isset($_POST['proses_pengembalian'])) {
    $id_peminjaman = (int)($_POST['id_peminjaman'] ?? 0);
    $tgl_kembali = trim((string)($_POST['tgl_kembali'] ?? date('Y-m-d')));
    $kondisi_kembali = $_POST['kondisi_kembali'] ?? 'baik';
    $catatan_kembali = trim((string)($_POST['catatan_kembali'] ?? ''));

    $allowedKondisi = ['baik', 'rusak ringan', 'rusak berat'];
    if (!in_array($kondisi_kembali, $allowedKondisi, true)) {
        $kondisi_kembali = 'baik';
    }

    $qPjm = mysqli_query($conn, "
        SELECT p.*, u.nama_lengkap, b.nama_barang, b.kode_barang
        FROM peminjaman p
        JOIN users u ON p.id_user = u.id_user
        JOIN barang b ON p.id_barang = b.id_barang
        WHERE p.id_peminjaman = $id_peminjaman
        LIMIT 1
    ");
    $pjm = $qPjm ? mysqli_fetch_assoc($qPjm) : null;

    if (!$pjm) {
        $error = "Data peminjaman tidak ditemukan.";
    } elseif ($pjm['status'] !== 'disetujui') {
        $error = "Peminjaman #PJM-" . str_pad($id_peminjaman, 4, '0', STR_PAD_LEFT) . " tidak berstatus aktif/disetujui.";
    } elseif ($tgl_kembali === '') {
        $error = "Tanggal kembali wajib diisi.";
    } else {
        $tglEsc = mysqli_real_escape_string($conn, $tgl_kembali);
        $kondisiEsc = mysqli_real_escape_string($conn, $kondisi_kembali);
        $catatanEsc = mysqli_real_escape_string($conn, mb_substr($catatan_kembali, 0, 250));
        $petugasParam = $id_petugas > 0 ? $id_petugas : 'NULL';
        $idBarang = (int)$pjm['id_barang'];
        $jumlah = (int)$pjm['jumlah'];

        $hariTerlambat = 0;
        $dendaNominal = 0.0;
        $spSukses = false;

        try {
            $resSp = mysqli_query($conn, "CALL sp_proses_pengembalian($id_peminjaman, $petugasParam, '$tglEsc', '$kondisiEsc')");
            if ($resSp && $rowSp = mysqli_fetch_assoc($resSp)) {
                $hariTerlambat = (int)($rowSp['hari_terlambat'] ?? 0);
                $dendaNominal = (float)($rowSp['denda'] ?? 0);
                $spSukses = true;
            }
            bersihkanMultiResultKembali($conn);
        } catch (Throwable $e) {
            bersihkanMultiResultKembali($conn);
            $spSukses = false;
        }

        if (!$spSukses) {
            mysqli_begin_transaction($conn);
            try {
                $rencana = (string)$pjm['tgl_kembali_rencana'];
                $selisihHari = (int)floor((strtotime($tgl_kembali) - strtotime($rencana)) / 86400);
                $hariTerlambat = max(0, $selisihHari);
                $dendaNominal = $hariTerlambat > 0 ? ($hariTerlambat * $jumlah * 2000.0) : 0.0;

                $okIns = mysqli_query($conn, "
                    INSERT INTO pengembalian (id_peminjaman, id_petugas, tgl_kembali, kondisi_kembali, hari_terlambat, denda, catatan)
                    VALUES ($id_peminjaman, $petugasParam, '$tglEsc', '$kondisiEsc', $hariTerlambat, $dendaNominal, " . ($catatanEsc !== '' ? "'$catatanEsc'" : "NULL") . ")
                ");
                if (!$okIns) {
                    throw new Exception("Gagal menyimpan data pengembalian.");
                }

                mysqli_query($conn, "UPDATE barang SET stok = stok + $jumlah WHERE id_barang = $idBarang");
                mysqli_query($conn, "UPDATE peminjaman SET status = 'dikembalikan' WHERE id_peminjaman = $id_peminjaman");
                mysqli_commit($conn);
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $error = "Gagal memproses pengembalian: " . htmlspecialchars($e->getMessage());
            }
        } elseif ($catatanEsc !== '') {
            mysqli_query($conn, "UPDATE pengembalian SET catatan = '$catatanEsc' WHERE id_peminjaman = $id_peminjaman");
        }

        if ($error === '') {
            // Kembalikan status unit pada unit_barang jika ada unit berstatus 'dipinjam'
            $qUnitPinjam = mysqli_query($conn, "
                SELECT id_unit
                FROM unit_barang
                WHERE id_barang = $idBarang AND status_pinjam = 'dipinjam'
                ORDER BY id_unit ASC
                LIMIT $jumlah
            ");
            while ($qUnitPinjam && $uRow = mysqli_fetch_assoc($qUnitPinjam)) {
                $idU = (int)$uRow['id_unit'];
                mysqli_query($conn, "
                    UPDATE unit_barang
                    SET status_pinjam = 'tersedia', kondisi = '$kondisiEsc'
                    WHERE id_unit = $idU
                ");
            }

            $ketLog = mysqli_real_escape_string(
                $conn,
                "Pengembalian #PJM-" . str_pad($id_peminjaman, 4, '0', STR_PAD_LEFT) .
                " ({$pjm['nama_barang']} x{$jumlah}), kondisi: {$kondisi_kembali}, terlambat: {$hariTerlambat} hari, denda: Rp " .
                number_format($dendaNominal, 0, ',', '.')
            );
            mysqli_query($conn, "
                INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                VALUES ($petugasParam, 'Proses Pengembalian', '$ketLog')
            ");

            $pesan = "Pengembalian <strong>#PJM-" . str_pad($id_peminjaman, 4, '0', STR_PAD_LEFT) . "</strong> (" .
                htmlspecialchars($pjm['nama_barang']) . ") berhasil diproses. Terlambat: <strong>{$hariTerlambat} hari</strong> • Denda: <strong>Rp " .
                number_format($dendaNominal, 0, ',', '.') . "</strong>.";
        }
    }
}

$cari = trim((string)($_GET['cari'] ?? ''));
$whereAktif = "WHERE p.status = 'disetujui'";
if ($cari !== '') {
    $cariEsc = mysqli_real_escape_string($conn, $cari);
    $whereAktif .= " AND (u.nama_lengkap LIKE '%$cariEsc%' OR u.username LIKE '%$cariEsc%' OR b.nama_barang LIKE '%$cariEsc%' OR b.kode_barang LIKE '%$cariEsc%')";
}

// Pinjaman aktif yang siap dikembalikan
$qAktif = mysqli_query($conn, "
    SELECT p.*, u.nama_lengkap, u.username, b.nama_barang, b.kode_barang
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    $whereAktif
    ORDER BY p.tgl_kembali_rencana ASC, p.id_peminjaman DESC
");

// Riwayat pengembalian terbaru
$qRiwayatKembali = mysqli_query($conn, "
    SELECT pg.*, p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, u.nama_lengkap, b.nama_barang, b.kode_barang
    FROM pengembalian pg
    JOIN peminjaman p ON pg.id_peminjaman = p.id_peminjaman
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    ORDER BY pg.id_pengembalian DESC
    LIMIT 10
");

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
    .btn-dark-violet {
        background-color: #4c1d95;
        color: #fff;
        border: none;
    }
    .btn-dark-violet:hover {
        background-color: #3b0764;
        color: #fff;
    }
    .header-dark-violet {
        background: linear-gradient(125deg, #4c1d95 0%, #3b0764 100%);
    }
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-4 border-bottom gap-2">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Pengembalian Barang</h1>
            <p class="text-muted small mb-0">Catat pengembalian barang yang sedang dipinjam, cek kondisi alat, dan hitung denda keterlambatan otomatis.</p>
        </div>
        <a href="peminjaman.php" class="btn btn-outline-dark fw-semibold rounded-3">
            <i class="bi bi-check2-square me-1"></i> Data Peminjaman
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

    <!-- Pencarian Pinjaman Aktif -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0" style="color: #4c1d95;"><i class="bi bi-search"></i></span>
                        <input type="text" name="cari" class="form-control border-start-0 ps-0" value="<?php echo htmlspecialchars($cari); ?>" placeholder="Cari peminjam atau nama/kode barang yang sedang dipinjam...">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-dark-violet w-100 fw-semibold rounded-3">Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Pinjaman Sedang Dipinjam -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-arrow-return-left me-2" style="color: #4c1d95;"></i>Daftar Peminjaman Aktif (Siap Dikembalikan)
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-muted">
                        <tr>
                            <th class="py-3 px-4">ID</th>
                            <th class="py-3">Peminjam</th>
                            <th class="py-3">Barang</th>
                            <th class="py-3 text-center">Jumlah</th>
                            <th class="py-3">Tgl Pinjam</th>
                            <th class="py-3">Rencana Kembali</th>
                            <th class="py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($qAktif && mysqli_num_rows($qAktif) > 0) {
                            while ($row = mysqli_fetch_assoc($qAktif)) {
                                $idP = (int)$row['id_peminjaman'];
                                $jml = (int)$row['jumlah'];
                                $rencana = (string)$row['tgl_kembali_rencana'];
                                $hariLewat = max(0, (int)floor((strtotime(date('Y-m-d')) - strtotime($rencana)) / 86400));
                                $estimasiDenda = $hariLewat * $jml * 2000;
                        ?>
                        <tr>
                            <td class="px-4 fw-bold text-muted">#PJM-<?php echo str_pad($idP, 4, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($row['username']); ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo htmlspecialchars($row['nama_barang']); ?></div>
                                <small class="text-muted"><code><?php echo htmlspecialchars($row['kode_barang']); ?></code></small>
                            </td>
                            <td class="text-center fw-bold fs-6"><?php echo $jml; ?></td>
                            <td><?php echo htmlspecialchars($row['tgl_pinjam']); ?></td>
                            <td>
                                <strong class="<?php echo $hariLewat > 0 ? 'text-danger' : 'text-dark'; ?>">
                                    <?php echo htmlspecialchars($rencana); ?>
                                </strong>
                                <?php if ($hariLewat > 0) { ?>
                                    <div class="small text-danger fw-semibold">
                                        Terlambat <?php echo $hariLewat; ?> hari (Est. Rp <?php echo number_format($estimasiDenda, 0, ',', '.'); ?>)
                                    </div>
                                <?php } ?>
                            </td>
                            <td class="text-center">
                                <button type="button"
                                        class="btn btn-sm btn-dark-violet fw-semibold rounded-3 px-3"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalKembali<?php echo $idP; ?>">
                                    <i class="bi bi-check2-circle me-1"></i> Kembalikan
                                </button>
                            </td>
                        </tr>

                        <!-- Modal Proses Pengembalian -->
                        <div class="modal fade" id="modalKembali<?php echo $idP; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header text-white header-dark-violet">
                                        <h5 class="modal-title fw-bold">
                                            <i class="bi bi-arrow-return-left me-2"></i>Proses Pengembalian #PJM-<?php echo str_pad($idP, 4, '0', STR_PAD_LEFT); ?>
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body p-4 text-start">
                                            <input type="hidden" name="id_peminjaman" value="<?php echo $idP; ?>">
                                            <div class="p-3 rounded-3 bg-light mb-3 small">
                                                <div><strong>Peminjam:</strong> <?php echo htmlspecialchars($row['nama_lengkap']); ?></div>
                                                <div><strong>Barang:</strong> <?php echo htmlspecialchars($row['nama_barang']); ?> (<strong><?php echo $jml; ?></strong> unit)</div>
                                                <div><strong>Rencana Kembali:</strong> <?php echo htmlspecialchars($rencana); ?></div>
                                            </div>

                                            <div class="row g-2 mb-3">
                                                <div class="col-sm-6">
                                                    <label class="form-label fw-bold small">Tanggal Kembali</label>
                                                    <input type="date" name="tgl_kembali" class="form-control rounded-3" value="<?php echo date('Y-m-d'); ?>" required>
                                                </div>
                                                <div class="col-sm-6">
                                                    <label class="form-label fw-bold small">Kondisi Barang</label>
                                                    <select name="kondisi_kembali" class="form-select rounded-3" required>
                                                        <option value="baik">Baik</option>
                                                        <option value="rusak ringan">Rusak Ringan</option>
                                                        <option value="rusak berat">Rusak Berat</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="mb-0">
                                                <label class="form-label fw-bold small">Catatan Pengembalian (Opsional)</label>
                                                <input type="text" name="catatan_kembali" class="form-control rounded-3" placeholder="Contoh: Lengkap dengan kabel daya">
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light px-4 py-3">
                                            <button type="button" class="btn btn-secondary btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="proses_pengembalian" class="btn btn-dark-violet btn-sm fw-bold rounded-3 px-4">
                                                Simpan Pengembalian
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-4 text-muted fst-italic'>Tidak ada peminjaman aktif yang perlu dikembalikan.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Riwayat Pengembalian Terbaru -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark">
                <i class="bi bi-journal-check me-2" style="color: #4c1d95;"></i>Riwayat Pengembalian Terbaru
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-muted">
                        <tr>
                            <th class="py-3 px-4">ID Pinjam</th>
                            <th class="py-3">Peminjam</th>
                            <th class="py-3">Barang</th>
                            <th class="py-3">Tgl Kembali</th>
                            <th class="py-3 text-center">Kondisi</th>
                            <th class="py-3 text-end px-4">Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($qRiwayatKembali && mysqli_num_rows($qRiwayatKembali) > 0) {
                            while ($rk = mysqli_fetch_assoc($qRiwayatKembali)) {
                                $dendaRp = (float)($rk['denda'] ?? 0);
                        ?>
                        <tr>
                            <td class="px-4 fw-bold text-muted">#PJM-<?php echo str_pad((int)$rk['id_peminjaman'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td class="fw-semibold text-dark"><?php echo htmlspecialchars($rk['nama_lengkap']); ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo htmlspecialchars($rk['nama_barang']); ?></div>
                                <small class="text-muted"><?php echo (int)$rk['jumlah']; ?> unit • <code><?php echo htmlspecialchars($rk['kode_barang']); ?></code></small>
                            </td>
                            <td><?php echo htmlspecialchars($rk['tgl_kembali']); ?></td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border rounded-pill px-3 py-1 text-uppercase">
                                    <?php echo htmlspecialchars($rk['kondisi_kembali']); ?>
                                </span>
                            </td>
                            <td class="text-end px-4 fw-bold <?php echo $dendaRp > 0 ? 'text-danger' : 'text-success'; ?>">
                                Rp <?php echo number_format($dendaRp, 0, ',', '.'); ?>
                            </td>
                        </tr>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-4 text-muted fst-italic'>Belum ada data pengembalian.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php
if ($preselectId > 0) {
    echo "<script>
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById('modalKembali" . $preselectId . "');
            if (el && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(el).show();
            }
        });
    </script>";
}
include '../includes/footer.php';
?>