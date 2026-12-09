<?php
session_start();
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['petugas', 'admin'], true)) {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$id_peminjaman = (int)($_GET['id'] ?? ($_GET['id_peminjaman'] ?? 0));

$data = null;
if ($id_peminjaman > 0) {
    $q = mysqli_query($conn, "
        SELECT
            p.*,
            u.nama_lengkap AS nama_peminjam,
            u.username AS username_peminjam,
            u.no_telp AS telp_peminjam,
            pt.nama_lengkap AS nama_petugas,
            b.kode_barang,
            b.nama_barang,
            b.kondisi AS kondisi_barang,
            k.nama_kategori,
            pg.tgl_kembali,
            pg.kondisi_kembali,
            pg.hari_terlambat,
            pg.denda
        FROM peminjaman p
        JOIN users u ON p.id_user = u.id_user
        LEFT JOIN users pt ON p.id_petugas = pt.id_user
        JOIN barang b ON p.id_barang = b.id_barang
        LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
        LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman
        WHERE p.id_peminjaman = $id_peminjaman
        LIMIT 1
    ");
    if ($q && mysqli_num_rows($q) === 1) {
        $data = mysqli_fetch_assoc($q);
    }
}

$qDaftar = mysqli_query($conn, "
    SELECT p.id_peminjaman, p.status, p.tgl_pinjam, u.nama_lengkap, b.nama_barang
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN barang b ON p.id_barang = b.id_barang
    ORDER BY p.id_peminjaman DESC
    LIMIT 25
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $data ? 'Struk #PJM-' . str_pad((int)$data['id_peminjaman'], 4, '0', STR_PAD_LEFT) : 'Cetak Struk Peminjaman'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f1f5f9;
            color: #0f172a;
        }
        .toolbar-violet {
            background: linear-gradient(125deg, #4c1d95 0%, #3b0764 100%);
        }
        .struk-paper {
            max-width: 540px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            box-shadow: 0 1rem 2rem rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .struk-header {
            background: linear-gradient(135deg, #4c1d95 0%, #3b0764 100%);
            color: #ffffff;
            padding: 1.5rem;
            text-align: center;
        }
        .struk-divider {
            border-top: 2px dashed #cbd5e1;
            margin: 1rem 0;
        }
        .struk-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 0.55rem;
            font-size: 0.92rem;
        }
        .struk-label {
            color: #64748b;
        }
        .struk-value {
            font-weight: 600;
            text-align: right;
            color: #0f172a;
        }
        .btn-violet {
            background-color: #4c1d95;
            color: #ffffff;
            border: none;
        }
        .btn-violet:hover {
            background-color: #3b0764;
            color: #ffffff;
        }

        @media print {
            body {
                background: #ffffff !important;
            }
            .no-print {
                display: none !important;
            }
            .struk-paper {
                max-width: 100% !important;
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 0 !important;
                margin: 0 !important;
            }
        }
    </style>
</head>
<body class="py-4 px-3">
    <!-- Toolbar Petugas (tidak ikut tercetak) -->
    <div class="container no-print mb-4" style="max-width: 680px;">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="toolbar-violet text-white px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="fw-bold">
                    <i class="bi bi-receipt me-2"></i>Struk Hasil Peminjaman Petugas
                </div>
                <div class="d-flex gap-2">
                    <a href="peminjaman.php" class="btn btn-sm btn-light fw-semibold rounded-3" style="color: #4c1d95;">
                        <i class="bi bi-arrow-left me-1"></i> Peminjaman
                    </a>
                    <?php if ($data) { ?>
                        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-light fw-semibold rounded-3">
                            <i class="bi bi-printer me-1"></i> Cetak Struk
                        </button>
                    <?php } ?>
                </div>
            </div>

            <div class="card-body p-3 bg-white">
                <form method="GET" class="row g-2 align-items-center">
                    <div class="col-sm-9">
                        <select name="id" class="form-select form-select-sm rounded-3" required>
                            <option value="">-- Pilih Transaksi Peminjaman --</option>
                            <?php
                            if ($qDaftar) {
                                while ($item = mysqli_fetch_assoc($qDaftar)) {
                                    $idItem = (int)$item['id_peminjaman'];
                                    $sel = ($idItem === $id_peminjaman) ? 'selected' : '';
                                    $kodeFmt = '#PJM-' . str_pad($idItem, 4, '0', STR_PAD_LEFT);
                                    $labelOpt = $kodeFmt . ' — ' . htmlspecialchars($item['nama_lengkap']) . ' (' . htmlspecialchars($item['nama_barang']) . ') [' . strtoupper((string)$item['status']) . ']';
                                    echo "<option value='$idItem' $sel>$labelOpt</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <button type="submit" class="btn btn-sm btn-violet w-100 fw-semibold rounded-3">
                            Tampilkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if ($data) {
        $idFmt = '#PJM-' . str_pad((int)$data['id_peminjaman'], 4, '0', STR_PAD_LEFT);
        $statusRaw = strtolower((string)($data['status'] ?? 'menunggu'));
        $statusLabel = match ($statusRaw) {
            'disetujui'    => 'DITERIMA / AKTIF',
            'dikembalikan' => 'DIKEMBALIKAN',
            'ditolak'      => 'DITOLAK',
            default        => 'MENUNGGU'
        };
        $petugasTampil = trim((string)($data['nama_petugas'] ?? ''));
        if ($petugasTampil === '') {
            $petugasTampil = (string)($_SESSION['nama_lengkap'] ?? 'Petugas');
        }
        $dendaVal = (float)($data['denda'] ?? 0);
        $terlambatVal = (int)($data['hari_terlambat'] ?? 0);
    ?>
        <div class="struk-paper">
            <div class="struk-header">
                <div class="small text-uppercase fw-semibold" style="letter-spacing: 0.08em; opacity: 0.85;">
                    Bukti Transaksi Peminjaman Alat
                </div>
                <h1 class="h4 fw-bold mt-1 mb-1">SMK PEMINJAMAN</h1>
                <div class="small" style="opacity: 0.9;">No. Struk: <strong><?php echo htmlspecialchars($idFmt); ?></strong></div>
            </div>

            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="small text-muted">Status Peminjaman</span>
                    <span class="badge rounded-pill px-3 py-2" style="background-color: rgba(76, 29, 149, 0.12); color: #4c1d95;">
                        <?php echo htmlspecialchars($statusLabel); ?>
                    </span>
                </div>

                <div class="struk-divider"></div>

                <div class="struk-row">
                    <span class="struk-label">Peminjam</span>
                    <span class="struk-value"><?php echo htmlspecialchars((string)$data['nama_peminjam']); ?></span>
                </div>
                <div class="struk-row">
                    <span class="struk-label">Username</span>
                    <span class="struk-value"><?php echo htmlspecialchars((string)$data['username_peminjam']); ?></span>
                </div>
                <?php if (!empty($data['telp_peminjam'])) { ?>
                    <div class="struk-row">
                        <span class="struk-label">No. Telepon</span>
                        <span class="struk-value"><?php echo htmlspecialchars((string)$data['telp_peminjam']); ?></span>
                    </div>
                <?php } ?>

                <div class="struk-divider"></div>

                <div class="struk-row">
                    <span class="struk-label">Kode Barang</span>
                    <span class="struk-value"><?php echo htmlspecialchars((string)$data['kode_barang']); ?></span>
                </div>
                <div class="struk-row">
                    <span class="struk-label">Nama Barang</span>
                    <span class="struk-value"><?php echo htmlspecialchars((string)$data['nama_barang']); ?></span>
                </div>
                <div class="struk-row">
                    <span class="struk-label">Kategori</span>
                    <span class="struk-value"><?php echo htmlspecialchars((string)($data['nama_kategori'] ?? '-')); ?></span>
                </div>
                <div class="struk-row">
                    <span class="struk-label">Jumlah Dipinjam</span>
                    <span class="struk-value"><?php echo (int)$data['jumlah']; ?> Unit</span>
                </div>

                <div class="struk-divider"></div>

                <div class="struk-row">
                    <span class="struk-label">Tanggal Pinjam</span>
                    <span class="struk-value"><?php echo htmlspecialchars((string)$data['tgl_pinjam']); ?></span>
                </div>
                <div class="struk-row">
                    <span class="struk-label">Rencana Kembali</span>
                    <span class="struk-value"><?php echo htmlspecialchars((string)$data['tgl_kembali_rencana']); ?></span>
                </div>
                <?php if (!empty($data['tgl_kembali'])) { ?>
                    <div class="struk-row">
                        <span class="struk-label">Tanggal Kembali</span>
                        <span class="struk-value"><?php echo htmlspecialchars((string)$data['tgl_kembali']); ?></span>
                    </div>
                    <div class="struk-row">
                        <span class="struk-label">Kondisi Kembali</span>
                        <span class="struk-value text-uppercase"><?php echo htmlspecialchars((string)($data['kondisi_kembali'] ?? '-')); ?></span>
                    </div>
                    <div class="struk-row">
                        <span class="struk-label">Keterlambatan</span>
                        <span class="struk-value"><?php echo $terlambatVal; ?> Hari</span>
                    </div>
                    <div class="struk-row">
                        <span class="struk-label">Denda</span>
                        <span class="struk-value <?php echo $dendaVal > 0 ? 'text-danger' : 'text-success'; ?>">
                            Rp <?php echo number_format($dendaVal, 0, ',', '.'); ?>
                        </span>
                    </div>
                <?php } ?>

                <?php if (!empty($data['catatan'])) { ?>
                    <div class="struk-divider"></div>
                    <div class="small text-muted mb-1">Catatan</div>
                    <div class="p-2 rounded-3 bg-light small text-dark">
                        <?php echo htmlspecialchars((string)$data['catatan']); ?>
                    </div>
                <?php } ?>

                <div class="struk-divider"></div>

                <div class="row text-center mt-3 pt-2 small">
                    <div class="col-6">
                        <div class="text-muted mb-4">Peminjam</div>
                        <div class="fw-bold border-top pt-1 mx-2"><?php echo htmlspecialchars((string)$data['nama_peminjam']); ?></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted mb-4">Petugas</div>
                        <div class="fw-bold border-top pt-1 mx-2"><?php echo htmlspecialchars($petugasTampil); ?></div>
                    </div>
                </div>

                <div class="text-center text-muted mt-4" style="font-size: 0.78rem;">
                    Dicetak pada <?php echo date('d/m/Y H:i'); ?> • Simpan struk ini sebagai bukti transaksi
                </div>
            </div>
        </div>
    <?php } else { ?>
        <div class="struk-paper p-5 text-center">
            <i class="bi bi-receipt-cutoff display-4" style="color: #4c1d95;"></i>
            <h5 class="fw-bold mt-3 mb-1">Pilih Data Peminjaman</h5>
            <p class="text-muted small mb-0">
                <?php echo $id_peminjaman > 0 ? 'Data peminjaman tidak ditemukan.' : 'Silakan pilih transaksi peminjaman pada panel di atas untuk melihat dan mencetak struk.'; ?>
            </p>
        </div>
    <?php } ?>
</body>
</html>