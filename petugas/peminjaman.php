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

function bersihkanMultiResult(mysqli $conn): void {
    while (mysqli_more_results($conn) && mysqli_next_result($conn)) {
        if ($res = mysqli_store_result($conn)) {
            mysqli_free_result($res);
        }
    }
}

if (isset($_POST['terima_peminjaman']) || isset($_POST['setujui_peminjaman'])) {
    $id_peminjaman = (int)($_POST['id_peminjaman'] ?? 0);
    $catatan_petugas = trim((string)($_POST['catatan_petugas'] ?? ''));
    $unit_dipilih = isset($_POST['id_unit']) && is_array($_POST['id_unit'])
        ? array_values(array_unique(array_filter(array_map('intval', $_POST['id_unit']))))
        : [];

    $qPjm = mysqli_query($conn, "
        SELECT p.*, u.nama_lengkap, b.nama_barang, b.stok
        FROM peminjaman p
        JOIN users u ON p.id_user = u.id_user
        JOIN barang b ON p.id_barang = b.id_barang
        WHERE p.id_peminjaman = $id_peminjaman
        LIMIT 1
    ");
    $pjm = $qPjm ? mysqli_fetch_assoc($qPjm) : null;

    if (!$pjm) {
        $error = "Data peminjaman tidak ditemukan.";
    } elseif ($pjm['status'] !== 'menunggu') {
        $error = "Peminjaman ini berstatus <strong>" . htmlspecialchars($pjm['status']) . "</strong> dan tidak dapat diterima lagi.";
    } else {
        $id_barang = (int)$pjm['id_barang'];
        $jumlah_pinjam = (int)$pjm['jumlah'];

        $unitsDiambil = [];
        $diambilIds = [];

        if (!empty($unit_dipilih)) {
            $idsIn = implode(',', $unit_dipilih);
            $qPilihan = mysqli_query($conn, "
                SELECT id_unit, kode_unit
                FROM unit_barang
                WHERE id_barang = $id_barang
                  AND status_pinjam = 'tersedia'
                  AND id_unit IN ($idsIn)
                ORDER BY id_unit ASC
                LIMIT $jumlah_pinjam
            ");
            while ($qPilihan && $u = mysqli_fetch_assoc($qPilihan)) {
                $unitsDiambil[] = $u;
                $diambilIds[] = (int)$u['id_unit'];
            }
        }

        if (count($unitsDiambil) < $jumlah_pinjam) {
            $sisaButuh = $jumlah_pinjam - count($unitsDiambil);
            $excludeSql = !empty($diambilIds) ? " AND id_unit NOT IN (" . implode(',', $diambilIds) . ")" : "";
            $qSisa = mysqli_query($conn, "
                SELECT id_unit, kode_unit
                FROM unit_barang
                WHERE id_barang = $id_barang
                  AND status_pinjam = 'tersedia'
                  $excludeSql
                ORDER BY id_unit ASC
                LIMIT $sisaButuh
            ");
            while ($qSisa && $u = mysqli_fetch_assoc($qSisa)) {
                $unitsDiambil[] = $u;
                $diambilIds[] = (int)$u['id_unit'];
            }
        }

        if ((int)$pjm['stok'] < $jumlah_pinjam) {
            $error = "Stok barang tidak mencukupi (tersedia {$pjm['stok']} unit, dibutuhkan {$jumlah_pinjam} unit).";
        } elseif (!empty($diambilIds) && count($unitsDiambil) < $jumlah_pinjam) {
            $error = "Unit tersedia di database tidak mencukupi untuk {$jumlah_pinjam} unit.";
        } else {
            mysqli_begin_transaction($conn);
            try {
                $kodeList = [];
                foreach ($unitsDiambil as $u) {
                    $idU = (int)$u['id_unit'];
                    $kodeList[] = $u['kode_unit'];
                    mysqli_query($conn, "
                        UPDATE unit_barang
                        SET status_pinjam = 'dipinjam'
                        WHERE id_unit = $idU AND status_pinjam = 'tersedia'
                    ");
                }

                $spBerhasil = false;
                $petugasParam = $id_petugas > 0 ? $id_petugas : 'NULL';
                try {
                    $spBerhasil = (bool)mysqli_query($conn, "CALL sp_setujui_peminjaman($id_peminjaman, $petugasParam)");
                    bersihkanMultiResult($conn);
                } catch (Throwable $e) {
                    bersihkanMultiResult($conn);
                    $spBerhasil = false;
                }

                if (!$spBerhasil) {
                    $setPetugas = $id_petugas > 0 ? "id_petugas = $id_petugas," : "";
                    $okPjm = mysqli_query($conn, "
                        UPDATE peminjaman
                        SET $setPetugas status = 'disetujui'
                        WHERE id_peminjaman = $id_peminjaman AND status = 'menunggu'
                    ");
                    if (!$okPjm || mysqli_affected_rows($conn) === 0) {
                        throw new Exception("Status peminjaman gagal diubah menjadi disetujui.");
                    }

                    $okStok = mysqli_query($conn, "
                        UPDATE barang
                        SET stok = stok - $jumlah_pinjam
                        WHERE id_barang = $id_barang AND stok >= $jumlah_pinjam
                    ");
                    if (!$okStok || mysqli_affected_rows($conn) === 0) {
                        throw new Exception("Gagal mengurangi stok barang.");
                    }
                }

                $infoBagian = [];
                if (!empty($kodeList)) {
                    $infoBagian[] = "Unit: " . implode(', ', $kodeList);
                }
                if ($catatan_petugas !== '') {
                    $infoBagian[] = "Petugas: " . $catatan_petugas;
                }
                $catatanLama = trim((string)($pjm['catatan'] ?? ''));
                if (!empty($infoBagian)) {
                    $gabungan = $catatanLama !== ''
                        ? $catatanLama . " | " . implode(" | ", $infoBagian)
                        : implode(" | ", $infoBagian);
                    $gabunganEsc = mysqli_real_escape_string($conn, mb_substr($gabungan, 0, 250));
                    mysqli_query($conn, "
                        UPDATE peminjaman
                        SET catatan = '$gabunganEsc'
                        WHERE id_peminjaman = $id_peminjaman
                    ");
                }

                $unitKet = !empty($kodeList) ? " [" . implode(', ', $kodeList) . "]" : "";
                $ketLog = mysqli_real_escape_string(
                    $conn,
                    "Menerima peminjaman #PJM-" . str_pad($id_peminjaman, 4, '0', STR_PAD_LEFT) .
                    " oleh {$pjm['nama_lengkap']} ({$pjm['nama_barang']} x{$jumlah_pinjam}){$unitKet}"
                );
                mysqli_query($conn, "
                    INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                    VALUES ($petugasParam, 'Terima Peminjaman', '$ketLog')
                ");

                mysqli_commit($conn);
                $kodeStr = !empty($kodeList) ? " • Unit: <code>" . htmlspecialchars(implode(', ', $kodeList)) . "</code>" : "";
                $pesan = "Peminjaman <strong>#PJM-" . str_pad($id_peminjaman, 4, '0', STR_PAD_LEFT) . "</strong> berhasil diterima{$kodeStr}.";
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $error = "Gagal menerima peminjaman: " . htmlspecialchars($e->getMessage());
            }
        }
    }
}

if (isset($_POST['tolak_peminjaman'])) {
    $id_peminjaman = (int)($_POST['id_peminjaman'] ?? 0);
    $alasan = trim((string)($_POST['alasan_tolak'] ?? 'Ditolak oleh petugas'));

    $qPjm = mysqli_query($conn, "SELECT status FROM peminjaman WHERE id_peminjaman = $id_peminjaman LIMIT 1");
    $pjm = $qPjm ? mysqli_fetch_assoc($qPjm) : null;

    if (!$pjm || $pjm['status'] !== 'menunggu') {
        $error = "Pengajuan tidak dapat ditolak atau sudah diproses.";
    } else {
        $alasanEsc = mysqli_real_escape_string($conn, mb_substr($alasan, 0, 200));
        $petugasParam = $id_petugas > 0 ? $id_petugas : 'NULL';
        $setPetugas = $id_petugas > 0 ? "id_petugas = $id_petugas," : "";

        mysqli_query($conn, "
            UPDATE peminjaman
            SET $setPetugas
                status = 'ditolak',
                catatan = TRIM(BOTH ' | ' FROM CONCAT(COALESCE(catatan, ''), ' | Ditolak: ', '$alasanEsc'))
            WHERE id_peminjaman = $id_peminjaman AND status = 'menunggu'
        ");

        $ketLog = mysqli_real_escape_string(
            $conn,
            "Menolak pengajuan peminjaman #PJM-" . str_pad($id_peminjaman, 4, '0', STR_PAD_LEFT) . " ($alasan)"
        );
        mysqli_query($conn, "
            INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
            VALUES ($petugasParam, 'Tolak Peminjaman', '$ketLog')
        ");

        $pesan = "Pengajuan peminjaman <strong>#PJM-" . str_pad($id_peminjaman, 4, '0', STR_PAD_LEFT) . "</strong> telah ditolak.";
    }
}

$filterStatus = $_GET['status'] ?? 'menunggu';
$allowedFilter = ['semua', 'menunggu', 'disetujui', 'dikembalikan', 'ditolak'];
if (!in_array($filterStatus, $allowedFilter, true)) {
    $filterStatus = 'menunggu';
}

$cari = trim((string)($_GET['cari'] ?? ''));
$whereParts = [];
if ($filterStatus !== 'semua') {
    $whereParts[] = "p.status = '" . mysqli_real_escape_string($conn, $filterStatus) . "'";
}
if ($cari !== '') {
    $cariEsc = mysqli_real_escape_string($conn, $cari);
    $whereParts[] = "(u.nama_lengkap LIKE '%$cariEsc%' OR u.username LIKE '%$cariEsc%' OR b.nama_barang LIKE '%$cariEsc%' OR b.kode_barang LIKE '%$cariEsc%')";
}
$whereSql = !empty($whereParts) ? "WHERE " . implode(" AND ", $whereParts) : "";

$queryList = mysqli_query($conn, "
    SELECT p.*, u.nama_lengkap, u.username, b.nama_barang, b.kode_barang, b.stok
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    $whereSql
    ORDER BY FIELD(p.status, 'menunggu', 'disetujui', 'dikembalikan', 'ditolak'), p.id_peminjaman DESC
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
    .nav-pills .nav-link.active {
        background-color: #4c1d95 !important;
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
            <h1 class="h3 fw-bold text-dark mb-1">Penerimaan & Verifikasi Peminjaman</h1>
            <p class="text-muted small mb-0">Terima pengajuan peminjaman siswa, tetapkan unit barcode, atau tolak pengajuan yang tidak sesuai.</p>
        </div>
        <a href="pengembalian.php" class="btn btn-dark-violet fw-semibold rounded-3">
            <i class="bi bi-arrow-return-left me-1"></i> Proses Pengembalian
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

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <ul class="nav nav-pills gap-2">
                <?php
                $tabs = [
                    'menunggu'     => 'Menunggu',
                    'disetujui'    => 'Diterima / Aktif',
                    'dikembalikan' => 'Dikembalikan',
                    'ditolak'      => 'Ditolak',
                    'semua'        => 'Semua'
                ];
                foreach ($tabs as $key => $label) {
                    $active = ($filterStatus === $key) ? 'active fw-bold' : '';
                    $url = "peminjaman.php?status=" . urlencode($key) . ($cari !== '' ? "&cari=" . urlencode($cari) : "");
                    echo "<li class='nav-item'><a class='nav-link rounded-3 px-3 py-2 small $active' href='$url'>$label</a></li>";
                }
                ?>
            </ul>

            <form method="GET" class="d-flex gap-2" style="min-width: 260px;">
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($filterStatus); ?>">
                <input type="text" name="cari" class="form-control form-control-sm rounded-3" value="<?php echo htmlspecialchars($cari); ?>" placeholder="Cari siswa / barang...">
                <button type="submit" class="btn btn-sm btn-dark-violet rounded-3 px-3">
                    <i class="bi bi-search"></i>
                </button>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-muted">
                        <tr>
                            <th class="py-3 px-4">ID</th>
                            <th class="py-3">Peminjam</th>
                            <th class="py-3">Barang & Stok</th>
                            <th class="py-3 text-center">Jumlah</th>
                            <th class="py-3">Tgl Pinjam / Kembali</th>
                            <th class="py-3 text-center">Status</th>
                            <th class="py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($queryList && mysqli_num_rows($queryList) > 0) {
                            while ($d = mysqli_fetch_assoc($queryList)) {
                                $idP = (int)$d['id_peminjaman'];
                                $idB = (int)$d['id_barang'];
                                $jml = (int)$d['jumlah'];
                                $stokTersedia = (int)$d['stok'];
                                $st  = $d['status'];

                                $badge = match ($st) {
                                    'menunggu'     => 'bg-warning bg-opacity-25 text-dark border border-warning',
                                    'disetujui'    => 'bg-primary bg-opacity-10 text-primary border border-primary',
                                    'dikembalikan' => 'bg-success bg-opacity-10 text-success border border-success',
                                    'ditolak'      => 'bg-danger bg-opacity-10 text-danger border border-danger',
                                    default        => 'bg-secondary bg-opacity-10 text-secondary'
                                };

                                $unitTersedia = [];
                                if ($st === 'menunggu') {
                                    $qU = mysqli_query($conn, "
                                        SELECT id_unit, kode_unit, kondisi
                                        FROM unit_barang
                                        WHERE id_barang = $idB AND status_pinjam = 'tersedia'
                                        ORDER BY id_unit ASC
                                    ");
                                    while ($qU && $uRow = mysqli_fetch_assoc($qU)) {
                                        $unitTersedia[] = $uRow;
                                    }
                                }
                        ?>
                        <tr>
                            <td class="px-4 fw-bold text-muted">#PJM-<?php echo str_pad($idP, 4, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($d['nama_lengkap']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($d['username']); ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo htmlspecialchars($d['nama_barang']); ?></div>
                                <small class="text-muted">Kode: <code><?php echo htmlspecialchars($d['kode_barang']); ?></code> • Stok: <strong><?php echo $stokTersedia; ?></strong></small>
                                <?php if (!empty($d['catatan'])) { ?>
                                    <div class="small text-secondary mt-1"><i class="bi bi-chat-left-text me-1"></i><?php echo htmlspecialchars($d['catatan']); ?></div>
                                <?php } ?>
                            </td>
                            <td class="text-center fw-bold fs-6"><?php echo $jml; ?></td>
                            <td class="small">
                                <div><span class="text-muted">Pinjam:</span> <?php echo htmlspecialchars($d['tgl_pinjam']); ?></div>
                                <div><span class="text-muted">Rencana Kembali:</span> <strong class="text-danger"><?php echo htmlspecialchars($d['tgl_kembali_rencana']); ?></strong></div>
                            </td>
                            <td class="text-center">
                                <span class="badge <?php echo $badge; ?> px-3 py-1 rounded-pill text-uppercase">
                                    <?php echo htmlspecialchars($st === 'disetujui' ? 'Diterima' : $st); ?>
                                </span>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if ($st === 'menunggu') { ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="id_peminjaman" value="<?php echo $idP; ?>">
                                        <button type="submit"
                                                name="terima_peminjaman"
                                                class="btn btn-sm btn-dark-violet fw-semibold rounded-3 me-1"
                                                onclick="return confirm('Terima peminjaman #PJM-<?php echo str_pad($idP, 4, '0', STR_PAD_LEFT); ?>?')">
                                            <i class="bi bi-check-lg"></i> Terima
                                        </button>
                                    </form>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-dark fw-semibold rounded-3 me-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDetailTerima<?php echo $idP; ?>"
                                            title="Pilih Unit & Catatan">
                                        <i class="bi bi-upc-scan"></i> Unit
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger fw-semibold rounded-3"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalTolak<?php echo $idP; ?>">
                                        <i class="bi bi-x-lg"></i> Tolak
                                    </button>
                                <?php } elseif ($st === 'disetujui') { ?>
                                    <a href="struk_peminjaman.php?id=<?php echo $idP; ?>" target="_blank" class="btn btn-sm btn-dark-violet fw-semibold rounded-3 me-1">
                                        <i class="bi bi-printer me-1"></i> Struk
                                    </a>
                                    <a href="pengembalian.php?id_peminjaman=<?php echo $idP; ?>" class="btn btn-sm btn-outline-primary fw-semibold rounded-3">
                                        <i class="bi bi-arrow-return-left me-1"></i> Kembali
                                    </a>
                                <?php } else { ?>
                                    <a href="struk_peminjaman.php?id=<?php echo $idP; ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3">
                                        <i class="bi bi-printer me-1"></i> Struk
                                    </a>
                                <?php } ?>
                            </td>
                        </tr>

                        <?php if ($st === 'menunggu') { ?>
                        <div class="modal fade" id="modalDetailTerima<?php echo $idP; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header text-white header-dark-violet">
                                        <h5 class="modal-title fw-bold">
                                            <i class="bi bi-check2-circle me-2"></i>Terima Peminjaman #PJM-<?php echo str_pad($idP, 4, '0', STR_PAD_LEFT); ?>
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body p-4 text-start">
                                            <input type="hidden" name="id_peminjaman" value="<?php echo $idP; ?>">
                                            <div class="p-3 rounded-3 bg-light mb-3 small">
                                                <div><strong>Peminjam:</strong> <?php echo htmlspecialchars($d['nama_lengkap']); ?></div>
                                                <div><strong>Barang:</strong> <?php echo htmlspecialchars($d['nama_barang']); ?> (Pinjam <strong><?php echo $jml; ?></strong> unit • Stok <strong><?php echo $stokTersedia; ?></strong>)</div>
                                            </div>

                                            <label class="form-label fw-bold small">Pilih Kode Unit Tersedia (Opsional)</label>
                                            <?php if (!empty($unitTersedia)) { ?>
                                                <div class="border rounded-3 p-3 bg-light mb-3" style="max-height: 180px; overflow-y: auto;">
                                                    <?php foreach ($unitTersedia as $idx => $uOpt) { ?>
                                                        <div class="form-check mb-1">
                                                            <input class="form-check-input"
                                                                   type="checkbox"
                                                                   name="id_unit[]"
                                                                   value="<?php echo (int)$uOpt['id_unit']; ?>"
                                                                   id="unit_<?php echo $idP . '_' . $idx; ?>"
                                                                   <?php echo ($idx < $jml) ? 'checked' : ''; ?>>
                                                            <label class="form-check-label small" for="unit_<?php echo $idP . '_' . $idx; ?>">
                                                                <code><?php echo htmlspecialchars($uOpt['kode_unit']); ?></code>
                                                                <span class="text-muted">(<?php echo htmlspecialchars($uOpt['kondisi']); ?>)</span>
                                                            </label>
                                                        </div>
                                                    <?php } ?>
                                                </div>
                                            <?php } else { ?>
                                                <div class="alert alert-info small py-2 mb-3">
                                                    Tidak ada unit tercatat di <code>unit_barang</code> untuk barang ini; stok induk akan langsung dikurangi saat diterima.
                                                </div>
                                            <?php } ?>

                                            <div class="mb-0">
                                                <label class="form-label fw-bold small">Catatan Petugas (Opsional)</label>
                                                <input type="text" name="catatan_petugas" class="form-control rounded-3" placeholder="Contoh: Kabel & charger lengkap">
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light px-4 py-3">
                                            <button type="button" class="btn btn-secondary btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="terima_peminjaman" class="btn btn-dark-violet btn-sm fw-bold rounded-3 px-4">
                                                <i class="bi bi-check-lg me-1"></i> Terima Peminjaman
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="modalTolak<?php echo $idP; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title fw-bold">
                                            <i class="bi bi-x-circle me-2"></i>Tolak Peminjaman #PJM-<?php echo str_pad($idP, 4, '0', STR_PAD_LEFT); ?>
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body p-4 text-start">
                                            <input type="hidden" name="id_peminjaman" value="<?php echo $idP; ?>">
                                            <label class="form-label fw-bold small">Alasan Penolakan</label>
                                            <textarea name="alasan_tolak" class="form-control rounded-3" rows="3" required placeholder="Contoh: Barang sedang dipakai kelas lain / stok terbatas"></textarea>
                                        </div>
                                        <div class="modal-footer bg-light px-4 py-3">
                                            <button type="button" class="btn btn-secondary btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="tolak_peminjaman" class="btn btn-danger btn-sm fw-bold rounded-3 px-4">Tolak Pengajuan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php } ?>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-4 text-muted fst-italic'>Tidak ada data peminjaman yang cocok.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>