<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] != 'admin') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$pesan = '';
$error = '';

// Proses Tambah Barang (1 Barang Induk + Generate Kode Unit Unik Sebanyak Stok)
if (isset($_POST['tambah_barang'])) {
    $id_kategori = mysqli_real_escape_string($conn, $_POST['id_kategori']);
    $nama_barang = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    
    // Penanganan fleksibel untuk menghindari Undefined array key
    $kode_dasar = isset($_POST['kode_dasar']) ? mysqli_real_escape_string($conn, $_POST['kode_dasar']) : 
                  (isset($_POST['kode_barang']) ? mysqli_real_escape_string($conn, $_POST['kode_barang']) : '');

    $kondisi = mysqli_real_escape_string($conn, $_POST['kondisi']);
    $stok = (int)$_POST['stok'];

    if (!empty($id_kategori) && !empty($nama_barang) && !empty($kode_dasar) && $stok > 0) {
        // 1. Simpan ke tabel induk barang dengan total stok
        $query_barang = "INSERT INTO barang (id_kategori, kode_barang, nama_barang, kondisi, stok) 
                         VALUES ('$id_kategori', '$kode_dasar', '$nama_barang', '$kondisi', $stok)";
        
        if (mysqli_query($conn, $query_barang)) {
            $id_barang_baru = mysqli_insert_id($conn);

            // 2. Buat kode unit unik sebanyak jumlah stok (Contoh: BRG-0071, BRG-0072, dst.)
            for ($i = 1; $i <= $stok; $i++) {
                $kode_unit = $kode_dasar . $i; 
                mysqli_query($conn, "INSERT INTO unit_barang (id_barang, kode_unit, kondisi, status_pinjam) VALUES ('$id_barang_baru', '$kode_unit', '$kondisi', 'tersedia')");
            }

            $id_user = $_SESSION['id_user'];
            mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user', 'Tambah Barang', 'Menambahkan barang $nama_barang dengan $stok kode unit unik')");
            $pesan = "Barang berhasil ditambahkan beserta $stok kode unik yang berbeda!";
        } else {
            $error = "Gagal menambahkan barang: " . mysqli_error($conn);
        }
    } else {
        $error = "Semua field wajib diisi dengan benar!";
    }
}

// Proses Hapus Barang
if (isset($_GET['hapus'])) {
    $id_barang = $_GET['hapus'];
    $q_cek = mysqli_query($conn, "SELECT nama_barang FROM barang WHERE id_barang = '$id_barang'");
    $d_cek = mysqli_fetch_assoc($q_cek);

    if ($d_cek) {
        // Hapus unit terkait dan data barang
        mysqli_query($conn, "DELETE FROM unit_barang WHERE id_barang = '$id_barang'");
        $query = "DELETE FROM barang WHERE id_barang = '$id_barang'";
        if (mysqli_query($conn, $query)) {
            $id_user = $_SESSION['id_user'];
            mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user', 'Hapus Barang', 'Menghapus barang: {$d_cek['nama_barang']}')");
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
    $where_sql = "WHERE b.nama_barang LIKE '%$keyword%' OR b.kode_barang LIKE '%$keyword%' OR k.nama_kategori LIKE '%$keyword%'";
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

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
                        <input type="text" class="form-control border-start-0 ps-0" name="keyword" value="<?php echo htmlspecialchars($keyword); ?>" placeholder="Cari berdasarkan nama barang atau kode...">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-dark w-100 fw-bold"><i class="bi bi-search me-1"></i> Cari</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-box-seam me-2 text-danger"></i>Daftar Inventaris Alat & Daftar Kode Unit</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase fs-7 text-muted">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3">Nama Barang</th>
                            <th class="py-3">Kategori</th>
                            <th class="py-3">Daftar Kode / Barcode Unik per Unit</th>
                            <th class="py-3 text-center">Total Stok</th>
                            <th class="py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $query_str = "SELECT b.*, k.nama_kategori FROM barang b JOIN kategori k ON b.id_kategori = k.id_kategori $where_sql";
                        $data = mysqli_query($conn, $query_str);
                        
                        if (mysqli_num_rows($data) > 0) {
                            while ($d = mysqli_fetch_assoc($data)) {
                                $id_b = $d['id_barang'];
                        ?>
                        <tr>
                            <td class="px-4 text-muted"><?php echo $no++; ?></td>
                            <td class="fw-bold text-dark"><?php echo $d['nama_barang']; ?></td>
                            <td><span class="badge bg-light text-secondary border"><?php echo $d['nama_kategori']; ?></span></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php
                                    $q_unit = mysqli_query($conn, "SELECT * FROM unit_barang WHERE id_barang = '$id_b'");
                                    if (mysqli_num_rows($q_unit) > 0) {
                                        while ($u = mysqli_fetch_assoc($q_unit)) {
                                            $badgeBg = $u['status_pinjam'] == 'tersedia' ? 'bg-success bg-opacity-10 text-success border-success' : 'bg-warning bg-opacity-10 text-dark border-warning';
                                            echo "<span class='badge {$badgeBg} border px-2 py-1'>{$u['kode_unit']}</span>";
                                        }
                                    } else {
                                        echo "<code class='text-dark'>{$d['kode_barang']}</code>";
                                    }
                                    ?>
                                </div>
                            </td>
                            <td class="text-center fw-bold"><?php echo $d['stok']; ?></td>
                            <td class="text-center">
                                <a href="barang.php?hapus=<?php echo $d['id_barang']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus barang ini beserta seluruh unit kodenya?')" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-4 text-muted fst-italic'>Tidak ada data barang.</td></tr>";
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
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nama Barang</label>
                        <input type="text" class="form-control" name="nama_barang" placeholder="Contoh: Solder Set" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Prefix / Dasar Kode (Contoh: BRG-007)</label>
                        <input type="text" class="form-control" name="kode_dasar" placeholder="Contoh: BRG-007" required>
                        <div class="form-text text-small text-muted" style="font-size: 0.75rem;">Sistem otomatis menambahkan nomor urut di belakangnya (Misal: BRG-0071, BRG-0072, dst.).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Kategori</label>
                        <select class="form-select" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php
                            $kat = mysqli_query($conn, "SELECT * FROM kategori");
                            while ($k = mysqli_fetch_assoc($kat)) {
                                echo "<option value='{$k['id_kategori']}'>{$k['nama_kategori']}</option>";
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

<?php include '../includes/footer.php'; ?>[cite: 9]