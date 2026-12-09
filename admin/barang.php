<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] != 'admin') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$pesan = '';
$error = '';

// Helper fungsi upload gambar barang
function uploadGambarBarang($fileInputName, &$errorMsg) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = "Terjadi kesalahan saat mengupload gambar.";
        return false;
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $maxSize = 2 * 1024 * 1024; // Maksimal 2MB

    $namaAsli = $_FILES[$fileInputName]['name'];
    $ukuranFile = $_FILES[$fileInputName]['size'];
    $tmpName = $_FILES[$fileInputName]['tmp_name'];
    $ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExt)) {
        $errorMsg = "Format gambar harus JPG, JPEG, PNG, atau WEBP!";
        return false;
    }

    if ($ukuranFile > $maxSize) {
        $errorMsg = "Ukuran gambar maksimal 2MB!";
        return false;
    }

    $uploadDir = '../uploads/barang/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $namaBaru = 'brg_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $tujuan = $uploadDir . $namaBaru;

    if (move_uploaded_file($tmpName, $tujuan)) {
        return $namaBaru;
    } else {
        $errorMsg = "Gagal memindahkan file gambar ke folder uploads/barang/.";
        return false;
    }
}

// Helper mengecek apakah kode_barang sudah dipakai di tabel barang
function kodeBarangSudahAda($conn, $kode, $excludeIdBarang = 0) {
    $kodeEsc = mysqli_real_escape_string($conn, $kode);
    $sql = "SELECT id_barang FROM barang WHERE kode_barang = '$kodeEsc'";
    if ((int)$excludeIdBarang > 0) {
        $sql .= " AND id_barang != " . (int)$excludeIdBarang;
    }
    $sql .= " LIMIT 1";
    $res = mysqli_query($conn, $sql);
    return ($res && mysqli_num_rows($res) > 0);
}

// Helper membuat kode induk unik untuk setiap jenis barang (aman sebelum maupun sesudah INSERT)
function buatKodeBarangUnik($conn, $kodeDasarRaw, $idBarang = 0) {
    $bersih = preg_replace('/[^A-Za-z0-9\-_]/', '', strtoupper(trim($kodeDasarRaw)));
    if ($bersih === '') {
        $bersih = 'BRG';
    }

    // Jika belum punya idBarang (saat INSERT), coba kode dasar dulu; kalau sudah ada, tambahkan suffix unik
    $kandidat = $bersih;
    $urutan = 1;

    while (kodeBarangSudahAda($conn, $kandidat, $idBarang)) {
        if ((int)$idBarang > 0) {
            $kandidat = $bersih . '-' . str_pad((int)$idBarang, 2, '0', STR_PAD_LEFT) . ($urutan > 1 ? '-' . $urutan : '');
        } else {
            $kandidat = $bersih . '-' . str_pad($urutan, 2, '0', STR_PAD_LEFT);
        }
        $urutan++;
    }

    return $kandidat;
}

// Helper membuat kode unit unik per stok barang
function buatKodeUnitUnik($conn, $kodeIndukBarang, &$nomorUrut) {
    $prefix = preg_replace('/[^A-Za-z0-9\-_]/', '', strtoupper(trim($kodeIndukBarang)));
    if ($prefix === '') {
        $prefix = 'BRG';
    }

    while (true) {
        $kandidat = $prefix . '-' . str_pad($nomorUrut, 2, '0', STR_PAD_LEFT);
        $kandidatEsc = mysqli_real_escape_string($conn, $kandidat);
        $cek = mysqli_query($conn, "SELECT id_unit FROM unit_barang WHERE kode_unit = '$kandidatEsc' LIMIT 1");
        $nomorUrut++;
        if (!$cek || mysqli_num_rows($cek) === 0) {
            return $kandidat;
        }
    }
}

// Helper sinkronisasi jumlah unit_barang agar selalu sama dengan stok barang
function sinkronkanUnitBarang($conn, $idBarang, $kodeIndukBarang, $kondisi, $stokTarget) {
    $idBarang = (int)$idBarang;
    $stokTarget = max(0, (int)$stokTarget);
    $kondisiEsc = mysqli_real_escape_string($conn, $kondisi);
    $kodeIndukEsc = mysqli_real_escape_string($conn, $kodeIndukBarang);

    mysqli_query($conn, "UPDATE unit_barang
                         SET kondisi = '$kondisiEsc'
                         WHERE id_barang = $idBarang AND status_pinjam = 'tersedia'");

    $qUnit = mysqli_query($conn, "SELECT id_unit, kode_unit, status_pinjam
                            FROM unit_barang
                            WHERE id_barang = $idBarang
                            ORDER BY id_unit ASC");
    $units = [];
    while ($row = mysqli_fetch_assoc($qUnit)) {
        $units[] = $row;
    }

    $jumlahSaatIni = count($units);

    if ($stokTarget > $jumlahSaatIni) {
        $selisihTambah = $stokTarget - $jumlahSaatIni;
        $nomorUrut = $jumlahSaatIni + 1;
        for ($i = 0; $i < $selisihTambah; $i++) {
            $kodeUnitBaru = buatKodeUnitUnik($conn, $kodeIndukBarang, $nomorUrut);
            $kodeUnitEsc = mysqli_real_escape_string($conn, $kodeUnitBaru);
            mysqli_query($conn, "INSERT INTO unit_barang (id_barang, kode_unit, kondisi, status_pinjam)
                                 VALUES ($idBarang, '$kodeUnitEsc', '$kondisiEsc', 'tersedia')");
        }
    } elseif ($stokTarget < $jumlahSaatIni) {
        $selisihKurang = $jumlahSaatIni - $stokTarget;
        $tersediaIds = [];
        for ($i = count($units) - 1; $i >= 0; $i--) {
            if ($units[$i]['status_pinjam'] === 'tersedia') {
                $tersediaIds[] = (int)$units[$i]['id_unit'];
                if (count($tersediaIds) >= $selisihKurang) {
                    break;
                }
            }
        }

        if (!empty($tersediaIds)) {
            $idsStr = implode(',', $tersediaIds);
            mysqli_query($conn, "DELETE FROM unit_barang
                                 WHERE id_unit IN ($idsStr) AND id_barang = $idBarang");
        }

        $qCekUlang = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM unit_barang WHERE id_barang = $idBarang");
        $dCekUlang = mysqli_fetch_assoc($qCekUlang);
        $stokAktual = (int)($dCekUlang['jml'] ?? $stokTarget);
        mysqli_query($conn, "UPDATE barang SET stok = $stokAktual, kode_barang = '$kodeIndukEsc' WHERE id_barang = $idBarang");
    }
}

// Proses Tambah Barang
if (isset($_POST['tambah_barang'])) {
    $id_kategori = (int)$_POST['id_kategori'];
    $nama_barang_raw = trim($_POST['nama_barang']);
    $nama_barang = mysqli_real_escape_string($conn, $nama_barang_raw);
    $kode_dasar_raw = isset($_POST['kode_dasar']) ? trim($_POST['kode_dasar']) :
                      (isset($_POST['kode_barang']) ? trim($_POST['kode_barang']) : '');
    $kondisi = mysqli_real_escape_string($conn, $_POST['kondisi']);
    $stok = (int)$_POST['stok'];

    $uploadErr = '';
    $namaGambar = uploadGambarBarang('gambar', $uploadErr);

    if ($namaGambar === false) {
        $error = $uploadErr;
    } elseif ($id_kategori > 0 && $nama_barang_raw !== '' && $kode_dasar_raw !== '' && $stok > 0) {
        $gambarSql = $namaGambar ? "'" . mysqli_real_escape_string($conn, $namaGambar) . "'" : "NULL";
        $inserted = false;
        $kode_induk_final = '';
        $percobaan = 0;

        while (!$inserted && $percobaan < 20) {
            $percobaan++;
            $kandidatKode = buatKodeBarangUnik($conn, $kode_dasar_raw, 0);
            if ($percobaan > 1) {
                $kandidatKode .= '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));
            }
            $kandidatEsc = mysqli_real_escape_string($conn, $kandidatKode);

            $query_barang = "INSERT INTO barang (id_kategori, kode_barang, nama_barang, gambar, kondisi, stok)
                             VALUES ($id_kategori, '$kandidatEsc', '$nama_barang', $gambarSql, '$kondisi', $stok)";
            try {
                if (mysqli_query($conn, $query_barang)) {
                    $inserted = true;
                    $kode_induk_final = $kandidatKode;
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() != 1062) {
                    throw $e;
                }
            }
        }

        if ($inserted) {
            $id_barang_baru = (int)mysqli_insert_id($conn);
            sinkronkanUnitBarang($conn, $id_barang_baru, $kode_induk_final, $kondisi, $stok);

            $id_user = (int)$_SESSION['id_user'];
            mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                                 VALUES ($id_user, 'Tambah Barang', 'Menambahkan barang $nama_barang ($kode_induk_final) dengan $stok unit unik')");
            $pesan = "Barang berhasil ditambahkan dengan kode <strong>" . htmlspecialchars($kode_induk_final) . "</strong> beserta $stok kode unit unik!";
        } else {
            if ($namaGambar && file_exists('../uploads/barang/' . $namaGambar)) {
                unlink('../uploads/barang/' . $namaGambar);
            }
            $error = "Gagal membuat kode barang unik setelah beberapa percobaan. Silakan coba prefix kode lain.";
        }
    } else {
        if ($namaGambar && file_exists('../uploads/barang/' . $namaGambar)) {
            unlink('../uploads/barang/' . $namaGambar);
        }
        $error = "Semua field wajib diisi dengan benar!";
    }
}

// Proses Edit Barang
if (isset($_POST['edit_barang'])) {
    $id_barang = (int)$_POST['id_barang'];
    $id_kategori = (int)$_POST['id_kategori'];
    $kode_dasar_raw = trim($_POST['kode_barang']);
    $nama_barang_raw = trim($_POST['nama_barang']);
    $nama_barang = mysqli_real_escape_string($conn, $nama_barang_raw);
    $kondisi = mysqli_real_escape_string($conn, $_POST['kondisi']);
    $stok_baru = (int)$_POST['stok'];

    $q_lama = mysqli_query($conn, "SELECT gambar, kode_barang FROM barang WHERE id_barang = $id_barang");
    $d_lama = mysqli_fetch_assoc($q_lama);
    $gambarLama = $d_lama['gambar'] ?? null;
    $kodeLama = $d_lama['kode_barang'] ?? '';

    $uploadErr = '';
    $gambarBaru = uploadGambarBarang('gambar', $uploadErr);

    if ($gambarBaru === false) {
        $error = $uploadErr;
    } elseif ($id_barang > 0 && $id_kategori > 0 && $kode_dasar_raw !== '' && $nama_barang_raw !== '' && $stok_baru >= 0) {
        $bersihInput = preg_replace('/[^A-Za-z0-9\-_]/', '', strtoupper($kode_dasar_raw));
        if ($bersihInput === $kodeLama) {
            $kode_induk_baru = $kodeLama;
        } else {
            $kode_induk_baru = buatKodeBarangUnik($conn, $kode_dasar_raw, $id_barang);
        }
        $kode_induk_esc = mysqli_real_escape_string($conn, $kode_induk_baru);

        $gambarFinalSql = "";
        if ($gambarBaru) {
            $gambarFinalSql = ", gambar = '" . mysqli_real_escape_string($conn, $gambarBaru) . "'";
        }

        $query_update = "UPDATE barang
                         SET id_kategori = $id_kategori,
                             kode_barang = '$kode_induk_esc',
                             nama_barang = '$nama_barang'
                             $gambarFinalSql,
                             kondisi = '$kondisi',
                             stok = $stok_baru
                         WHERE id_barang = $id_barang";

        try {
            if (mysqli_query($conn, $query_update)) {
                if ($gambarBaru && $gambarLama && file_exists('../uploads/barang/' . $gambarLama)) {
                    unlink('../uploads/barang/' . $gambarLama);
                }

                sinkronkanUnitBarang($conn, $id_barang, $kode_induk_baru, $kondisi, $stok_baru);

                $id_user = (int)$_SESSION['id_user'];
                mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                                     VALUES ($id_user, 'Edit Barang', 'Mengubah data barang: $nama_barang ($kode_induk_baru, Stok: $stok_baru)')");
                $pesan = "Data barang dan kode unit berhasil diperbarui!";
            } else {
                if ($gambarBaru && file_exists('../uploads/barang/' . $gambarBaru)) {
                    unlink('../uploads/barang/' . $gambarBaru);
                }
                $error = "Gagal memperbarui barang: " . mysqli_error($conn);
            }
        } catch (mysqli_sql_exception $e) {
            if ($gambarBaru && file_exists('../uploads/barang/' . $gambarBaru)) {
                unlink('../uploads/barang/' . $gambarBaru);
            }
            $error = "Kode barang sudah digunakan oleh barang lain!";
        }
    } else {
        if ($gambarBaru && file_exists('../uploads/barang/' . $gambarBaru)) {
            unlink('../uploads/barang/' . $gambarBaru);
        }
        $error = "Semua field wajib diisi dengan benar!";
    }
}

// Proses Hapus Barang
if (isset($_GET['hapus'])) {
    $id_barang = (int)$_GET['hapus'];
    $q_cek = mysqli_query($conn, "SELECT nama_barang, gambar FROM barang WHERE id_barang = $id_barang");
    $d_cek = mysqli_fetch_assoc($q_cek);

    if ($d_cek) {
        mysqli_query($conn, "DELETE FROM unit_barang WHERE id_barang = $id_barang");
        $query = "DELETE FROM barang WHERE id_barang = $id_barang";
        if (mysqli_query($conn, $query)) {
            if (!empty($d_cek['gambar']) && file_exists('../uploads/barang/' . $d_cek['gambar'])) {
                unlink('../uploads/barang/' . $d_cek['gambar']);
            }
            $id_user = (int)$_SESSION['id_user'];
            mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                                 VALUES ($id_user, 'Hapus Barang', 'Menghapus barang: {$d_cek['nama_barang']}')");
            $pesan = "Data barang dan seluruh kode unitnya berhasil dihapus!";
        } else {
            $error = "Gagal menghapus barang!";
        }
    }
}

// Pencarian
$keyword = isset($_GET['keyword']) ? mysqli_real_escape_string($conn, $_GET['keyword']) : '';
$where_sql = "";
if (!empty($keyword)) {
    $where_sql = "WHERE b.nama_barang LIKE '%$keyword%'
                  OR b.kode_barang LIKE '%$keyword%'
                  OR k.nama_kategori LIKE '%$keyword%'
                  OR EXISTS (SELECT 1 FROM unit_barang u WHERE u.id_barang = b.id_barang AND u.kode_unit LIKE '%$keyword%')";
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<style>
    .img-barang-thumb {
        width: 96px;
        height: 96px;
        object-fit: contain;
        background-color: #ffffff;
        padding: 4px;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .img-barang-thumb:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.14);
    }
    .img-barang-placeholder {
        width: 96px;
        height: 96px;
        background-color: #f8f9fa;
    }
    .barcode-label-card {
        border: 1.5px dashed #444;
        border-radius: 10px;
        padding: 12px 10px;
        background: #fff;
        text-align: center;
        break-inside: avoid;
        overflow-x: auto;
    }
    .barcode-svg-box {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 66px;
        background: #ffffff;
    }
    .jsbarcode-target {
        display: block;
        max-width: 100%;
        height: auto;
    }
    .barcode-code-text {
        font-family: 'Courier New', Courier, monospace;
        font-weight: 700;
        font-size: 0.9rem;
        letter-spacing: 1px;
        margin-top: 4px;
        color: #111;
    }

    @media print {
        body.printing-barcode-modal * {
            visibility: hidden !important;
        }
        body.printing-barcode-modal .modal.show,
        body.printing-barcode-modal .modal.show * {
            visibility: visible !important;
        }
        body.printing-barcode-modal .modal.show {
            position: static !important;
            display: block !important;
            overflow: visible !important;
        }
        body.printing-barcode-modal .modal-dialog {
            max-width: 100% !important;
            margin: 0 !important;
        }
        body.printing-barcode-modal .modal-content {
            border: none !important;
            box-shadow: none !important;
        }
        body.printing-barcode-modal .modal-header,
        body.printing-barcode-modal .modal-footer,
        body.printing-barcode-modal .no-print {
            display: none !important;
        }
        body.printing-barcode-modal .barcode-label-card {
            border: 1px solid #000 !important;
            page-break-inside: avoid;
            background: #fff !important;
        }
        body.printing-barcode-modal .jsbarcode-target {
            max-width: none !important;
        }
    }
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
        <h1 class="h3 fw-bold text-dark mb-0">Manajemen Data Barang & Kode Unik Unit</h1>
        <button type="button" class="btn text-white fw-bold shadow-sm" style="background-color: #800000;" data-bs-toggle="modal" data-bs-target="#modalTambahBarang">
            <i class="bi bi-plus-lg me-2"></i> Tambah Barang
        </button>
    </div>

    <?php if (!empty($pesan)) { ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo $pesan; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php } ?>

    <?php if (!empty($error)) { ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php } ?>

    <!-- Card Pencarian -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="" class="row g-2 align-items-center">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-danger"><i class="bi bi-upc-scan fs-5"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" name="keyword" value="<?php echo htmlspecialchars($keyword); ?>" placeholder="Cari berdasarkan nama barang, kode dasar, atau kode unit...">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-dark w-100 fw-bold"><i class="bi bi-search me-1"></i> Cari</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-box-seam me-2 text-danger"></i>Daftar Inventaris Alat & Daftar Kode Unit</h5>
            <?php if (!empty($keyword)) { ?>
                <a href="barang.php" class="btn btn-sm btn-outline-secondary">Reset Pencarian</a>
            <?php } ?>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase fs-7 text-muted">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 text-center">Foto Barang</th>
                            <th class="py-3">Nama Barang</th>
                            <th class="py-3">Kategori</th>
                            <th class="py-3">Daftar Kode / Barcode Unik per Unit</th>
                            <th class="py-3 text-center">Kondisi</th>
                            <th class="py-3 text-center">Total Stok</th>
                            <th class="py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $query_str = "SELECT b.*, k.nama_kategori
                                      FROM barang b
                                      LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
                                      $where_sql
                                      ORDER BY b.id_barang DESC";
                        $data = mysqli_query($conn, $query_str);

                        if (mysqli_num_rows($data) > 0) {
                            while ($d = mysqli_fetch_assoc($data)) {
                                $id_b = (int)$d['id_barang'];
                                $stokBarang = (int)$d['stok'];
                                $badgeKondisi = $d['kondisi'] == 'baik'
                                    ? 'bg-success bg-opacity-10 text-success'
                                    : ($d['kondisi'] == 'rusak ringan'
                                        ? 'bg-warning bg-opacity-10 text-dark'
                                        : 'bg-danger bg-opacity-10 text-danger');

                                $pathGambar = (!empty($d['gambar']) && file_exists('../uploads/barang/' . $d['gambar']))
                                    ? '../uploads/barang/' . htmlspecialchars($d['gambar'])
                                    : null;

                                $units = [];
                                $q_unit = mysqli_query($conn, "SELECT * FROM unit_barang WHERE id_barang = $id_b ORDER BY id_unit ASC");
                                while ($u = mysqli_fetch_assoc($q_unit)) {
                                    $units[] = $u;
                                }

                                if (count($units) < $stokBarang) {
                                    $kodeInduk = !empty($d['kode_barang']) ? $d['kode_barang'] : ('BRG-' . str_pad($id_b, 2, '0', STR_PAD_LEFT));
                                    sinkronkanUnitBarang($conn, $id_b, $kodeInduk, $d['kondisi'], $stokBarang);
                                    $units = [];
                                    $q_unit_ulang = mysqli_query($conn, "SELECT * FROM unit_barang WHERE id_barang = $id_b ORDER BY id_unit ASC");
                                    while ($u = mysqli_fetch_assoc($q_unit_ulang)) {
                                        $units[] = $u;
                                    }
                                } elseif (count($units) > $stokBarang && $stokBarang >= 0) {
                                    $units = array_slice($units, 0, $stokBarang);
                                }
                        ?>
                        <tr>
                            <td class="px-4 text-muted"><?php echo $no++; ?></td>
                            <td class="text-center">
                                <?php if ($pathGambar) { ?>
                                    <img src="<?php echo $pathGambar; ?>"
                                         alt="<?php echo htmlspecialchars($d['nama_barang']); ?>"
                                         class="rounded-3 border shadow-sm img-barang-thumb"
                                         data-bs-toggle="modal"
                                         data-bs-target="#modalPreviewGambar<?php echo $id_b; ?>"
                                         title="Klik untuk memperbesar gambar">
                                <?php } else { ?>
                                    <div class="rounded-3 border d-inline-flex flex-column align-items-center justify-content-center text-muted img-barang-placeholder">
                                        <i class="bi bi-image fs-3"></i>
                                        <span style="font-size: 0.7rem;">Tanpa Foto</span>
                                    </div>
                                <?php } ?>
                            </td>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($d['nama_barang']); ?></td>
                            <td><span class="badge bg-light text-secondary border"><?php echo htmlspecialchars($d['nama_kategori'] ?? '-'); ?></span></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php
                                    if (count($units) > 0) {
                                        foreach ($units as $u) {
                                            $badgeBg = $u['status_pinjam'] == 'tersedia'
                                                ? 'bg-success bg-opacity-10 text-success border-success'
                                                : 'bg-warning bg-opacity-10 text-dark border-warning';
                                            echo "<span class='badge {$badgeBg} border px-2 py-1'>" . htmlspecialchars($u['kode_unit']) . "</span>";
                                        }
                                    } else {
                                        echo "<code class='text-dark'>" . htmlspecialchars($d['kode_barang']) . "</code>";
                                    }
                                    ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge <?php echo $badgeKondisi; ?> px-3 py-1 text-uppercase">
                                    <?php echo htmlspecialchars($d['kondisi']); ?>
                                </span>
                            </td>
                            <td class="text-center fw-bold"><?php echo $stokBarang; ?></td>
                            <td class="text-center text-nowrap">
                                <button type="button"
                                        class="btn btn-sm btn-outline-dark me-1 btn-buka-barcode"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalCetakBarcode<?php echo $id_b; ?>"
                                        title="Cetak Barcode Tiap Unit">
                                    <i class="bi bi-upc"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-sm btn-outline-warning me-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditBarang<?php echo $id_b; ?>"
                                        title="Edit Barang">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <a href="barang.php?hapus=<?php echo $id_b; ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Yakin ingin menghapus barang ini beserta seluruh unit kodenya?')"
                                   title="Hapus Barang">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- Modal Cetak Barcode Unik per Stok Barang -->
                        <div class="modal fade" id="modalCetakBarcode<?php echo $id_b; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header text-white" style="background-color: #800000;">
                                        <h5 class="modal-title fw-bold">
                                            <i class="bi bi-upc-scan me-2"></i>Cetak Barcode Unit — <?php echo htmlspecialchars($d['nama_barang']); ?> (<?php echo count($units); ?> Unit)
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-4 bg-light">
                                        <div class="row g-3">
                                            <?php
                                            if (count($units) > 0) {
                                                foreach ($units as $idxUnit => $u) {
                                                    $svgId = "barcodeSvg_" . $id_b . "_" . $idxUnit;
                                            ?>
                                            <div class="col-sm-6 col-md-4">
                                                <div class="barcode-label-card shadow-sm">
                                                    <div class="fw-bold small text-dark text-truncate" title="<?php echo htmlspecialchars($d['nama_barang']); ?>">
                                                        <?php echo htmlspecialchars($d['nama_barang']); ?>
                                                    </div>
                                                    <div class="text-muted mb-2" style="font-size: 0.72rem;">
                                                        <?php echo htmlspecialchars($d['nama_kategori'] ?? 'Umum'); ?> • <?php echo strtoupper(htmlspecialchars($u['status_pinjam'])); ?>
                                                    </div>
                                                    <div class="barcode-svg-box">
                                                        <svg id="<?php echo $svgId; ?>"
                                                             class="jsbarcode-target"
                                                             data-code="<?php echo htmlspecialchars($u['kode_unit']); ?>"></svg>
                                                    </div>
                                                    <div class="barcode-code-text"><?php echo htmlspecialchars($u['kode_unit']); ?></div>
                                                </div>
                                            </div>
                                            <?php
                                                }
                                            } else {
                                                echo "<div class='col-12 text-center text-muted py-4'>Belum ada unit barang untuk dicetak.</div>";
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    <div class="modal-footer bg-white px-4 py-3">
                                        <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                                        <button type="button"
                                                class="btn text-white btn-sm px-4 fw-bold btn-cetak-barcode-langsung"
                                                style="background-color: #800000;">
                                            <i class="bi bi-printer me-1"></i> Cetak Barcode
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($pathGambar) { ?>
                        <!-- Modal Preview Gambar Ukuran Besar -->
                        <div class="modal fade" id="modalPreviewGambar<?php echo $id_b; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header text-white" style="background-color: #800000;">
                                        <h5 class="modal-title fw-bold">
                                            <i class="bi bi-image me-2"></i><?php echo htmlspecialchars($d['nama_barang']); ?>
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-4 text-center bg-light">
                                        <img src="<?php echo $pathGambar; ?>"
                                             alt="<?php echo htmlspecialchars($d['nama_barang']); ?>"
                                             class="img-fluid rounded-3 border bg-white p-2 shadow-sm"
                                             style="max-height: 460px; object-fit: contain;">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php } ?>

                        <!-- Modal Edit Barang -->
                        <div class="modal fade" id="modalEditBarang<?php echo $id_b; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header text-white" style="background-color: #800000;">
                                        <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Data Barang</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form method="POST" action="" enctype="multipart/form-data">
                                        <div class="modal-body p-4 text-start">
                                            <input type="hidden" name="id_barang" value="<?php echo $id_b; ?>">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Prefix / Kode Dasar Barang</label>
                                                <input type="text" class="form-control" name="kode_barang" value="<?php echo htmlspecialchars($d['kode_barang']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Nama Barang</label>
                                                <input type="text" class="form-control" name="nama_barang" value="<?php echo htmlspecialchars($d['nama_barang']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Gambar Barang (Opsional)</label>
                                                <?php if ($pathGambar) { ?>
                                                    <div class="mb-2 p-2 border rounded-3 bg-light d-inline-block">
                                                        <img src="<?php echo $pathGambar; ?>" alt="Preview" class="rounded-2 bg-white p-1" style="width: 140px; height: 140px; object-fit: contain;">
                                                    </div>
                                                <?php } ?>
                                                <input type="file" class="form-control" name="gambar" accept=".jpg,.jpeg,.png,.webp">
                                                <div class="form-text text-muted small">Kosongkan jika tidak ingin mengganti gambar. Maks 2MB (JPG, PNG, WEBP).</div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Kategori</label>
                                                <select class="form-select" name="id_kategori" required>
                                                    <?php
                                                    $kat_edit = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
                                                    while ($k = mysqli_fetch_assoc($kat_edit)) {
                                                        $selected = ($k['id_kategori'] == $d['id_kategori']) ? 'selected' : '';
                                                        echo "<option value='{$k['id_kategori']}' $selected>" . htmlspecialchars($k['nama_kategori']) . "</option>";
                                                    }
                                                    ?>
                                                </select>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-bold small">Total Stok</label>
                                                    <input type="number" class="form-control" name="stok" min="0" value="<?php echo $stokBarang; ?>" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label fw-bold small">Kondisi</label>
                                                    <select class="form-select" name="kondisi" required>
                                                        <option value="baik" <?php echo $d['kondisi'] == 'baik' ? 'selected' : ''; ?>>Baik</option>
                                                        <option value="rusak ringan" <?php echo $d['kondisi'] == 'rusak ringan' ? 'selected' : ''; ?>>Rusak Ringan</option>
                                                        <option value="rusak berat" <?php echo $d['kondisi'] == 'rusak berat' ? 'selected' : ''; ?>>Rusak Berat</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-text text-muted small">
                                                Jumlah kode unit akan otomatis menyesuaikan nilai <strong>Total Stok</strong>.
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light px-4 py-3">
                                            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="edit_barang" class="btn text-white btn-sm px-4 fw-bold" style="background-color: #800000;">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php
                            }
                        } else {
                            echo "<tr><td colspan='8' class='text-center py-4 text-muted fst-italic'>Tidak ada data barang.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah Barang -->
<div class="modal fade" id="modalTambahBarang" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header text-white" style="background-color: #800000;">
                <h5 class="modal-title fw-bold"><i class="bi bi-box-seam-fill me-2"></i>Tambah Barang & Multi Kode Unik</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nama Barang</label>
                        <input type="text" class="form-control" name="nama_barang" placeholder="Contoh: Solder Set" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Gambar Barang (Opsional)</label>
                        <input type="file" class="form-control" name="gambar" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text text-muted" style="font-size: 0.75rem;">Format JPG, JPEG, PNG, atau WEBP (Maksimal 2MB).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Prefix / Dasar Kode (Contoh: BRG-007)</label>
                        <input type="text" class="form-control" name="kode_dasar" placeholder="Contoh: BRG-007" required>
                        <div class="form-text text-muted" style="font-size: 0.75rem;">Setiap barang memiliki kode unik berbeda dan jumlah kode unit mengikuti stok.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Kategori</label>
                        <select class="form-select" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php
                            $kat = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
                            while ($k = mysqli_fetch_assoc($kat)) {
                                echo "<option value='{$k['id_kategori']}'>" . htmlspecialchars($k['nama_kategori']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small">Jumlah Stok</label>
                            <input type="number" class="form-control" name="stok" min="1" value="1" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small">Kondisi</label>
                            <select class="form-select" name="kondisi" required>
                                <option value="baik">Baik</option>
                                <option value="rusak ringan">Rusak Ringan</option>
                                <option value="rusak berat">Rusak Berat</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_barang" class="btn text-white btn-sm px-4 fw-bold" style="background-color: #800000;">Simpan Barang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function renderBarcodesInContainer(container) {
    if (typeof JsBarcode === 'undefined') return;
    const root = container || document;
    const targets = root.querySelectorAll('.jsbarcode-target');
    targets.forEach(function(svgEl) {
        const codeVal = (svgEl.getAttribute('data-code') || '').trim();
        if (!codeVal) return;
        try {
            JsBarcode(svgEl, codeVal, {
                format: "CODE128",
                width: 2,
                height: 56,
                displayValue: false,
                margin: 10,
                background: "#ffffff",
                lineColor: "#000000"
            });
        } catch (err) {
            console.error("Gagal render barcode:", codeVal, err);
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    renderBarcodesInContainer(document);
});

document.addEventListener('shown.bs.modal', function(event) {
    renderBarcodesInContainer(event.target);
});

document.addEventListener('click', function(event) {
    const printBtn = event.target.closest('.btn-cetak-barcode-langsung');
    if (!printBtn) return;

    const modalEl = printBtn.closest('.modal');
    renderBarcodesInContainer(modalEl);

    document.body.classList.add('printing-barcode-modal');
    setTimeout(function() {
        window.print();
        document.body.classList.remove('printing-barcode-modal');
    }, 150);
});
</script>

<?php include '../includes/footer.php'; ?>