<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] != 'admin') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$pesan = '';
$error = '';

// Proses Tambah Kategori
if (isset($_POST['tambah_kategori'])) {
    $nama_kategori = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);

    if (!empty($nama_kategori)) {
        $query = "INSERT INTO kategori (nama_kategori, deskripsi) VALUES ('$nama_kategori', '$deskripsi')";
        if (mysqli_query($conn, $query)) {
            $id_user = $_SESSION['id_user'];
            mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user', 'Tambah Kategori', 'Menambahkan kategori: $nama_kategori')");
            $pesan = "Kategori berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan kategori: " . mysqli_error($conn);
        }
    } else {
        $error = "Nama kategori tidak boleh kosong!";
    }
}

// Proses Edit Kategori
if (isset($_POST['edit_kategori'])) {
    $id_kategori = $_POST['id_kategori'];
    $nama_kategori = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);

    if (!empty($nama_kategori)) {
        $query = "UPDATE kategori SET nama_kategori = '$nama_kategori', deskripsi = '$deskripsi' WHERE id_kategori = '$id_kategori'";
        if (mysqli_query($conn, $query)) {
            $id_user = $_SESSION['id_user'];
            mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user', 'Edit Kategori', 'Mengubah kategori ID: $id_kategori menjadi $nama_kategori')");
            $pesan = "Kategori berhasil diperbarui!";
        } else {
            $error = "Gagal memperbarui kategori: " . mysqli_error($conn);
        }
    } else {
        $error = "Nama kategori tidak boleh kosong!";
    }
}

// Proses Hapus Kategori
if (isset($_GET['hapus'])) {
    $id_kategori = $_GET['hapus'];
    $q_cek = mysqli_query($conn, "SELECT nama_kategori FROM kategori WHERE id_kategori = '$id_kategori'");
    $d_cek = mysqli_fetch_assoc($q_cek);
    
    if ($d_cek) {
        $query = "DELETE FROM kategori WHERE id_kategori = '$id_kategori'";
        if (mysqli_query($conn, $query)) {
            $id_user = $_SESSION['id_user'];
            mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user', 'Hapus Kategori', 'Menghapus kategori: {$d_cek['nama_kategori']}')");
            $pesan = "Kategori berhasil dihapus!";
        } else {
            $error = "Gagal menghapus kategori (kemungkinan masih digunakan oleh data barang)!";
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
        <h1 class="h3 fw-bold text-dark mb-0">Manajemen Kategori Barang</h1>
        <button type="button" class="btn text-white fw-bold shadow-sm" style="background-color: #800000;" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
            <i class="bi bi-plus-lg me-2"></i> Tambah Kategori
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

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-tags me-2 text-danger"></i>Daftar Kategori Alat / Barang</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase fs-7 text-muted">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3">Nama Kategori</th>
                            <th class="py-3">Deskripsi</th>
                            <th class="py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $data = mysqli_query($conn, "SELECT * FROM kategori");
                        while ($d = mysqli_fetch_assoc($data)) {
                        ?>
                        <tr>
                            <td class="px-4 text-muted"><?php echo $no++; ?></td>
                            <td class="fw-bold text-dark"><?php echo $d['nama_kategori']; ?></td>
                            <td class="text-muted"><?php echo $d['deskripsi'] ? $d['deskripsi'] : '<span class="fst-italic">Tidak ada deskripsi</span>'; ?></td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-warning me-1" data-bs-toggle="modal" data-bs-target="#modalEditKategori<?php echo $d['id_kategori']; ?>" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <a href="kategori.php?hapus=<?php echo $d['id_kategori']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus kategori ini?')" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- Modal Edit Kategori -->
                        <div class="modal fade" id="modalEditKategori<?php echo $d['id_kategori']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header text-white" style="background-color: #800000;">
                                        <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Kategori</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body p-4 text-start">
                                            <input type="hidden" name="id_kategori" value="<?php echo $d['id_kategori']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Nama Kategori</label>
                                                <input type="text" class="form-control" name="nama_kategori" value="<?php echo $d['nama_kategori']; ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Deskripsi</label>
                                                <textarea class="form-control" name="deskripsi" rows="3"><?php echo $d['deskripsi']; ?></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light px-4 py-3">
                                            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="edit_kategori" class="btn text-white btn-sm px-4 fw-bold" style="background-color: #800000;">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header text-white" style="background-color: #800000;">
                <h5 class="modal-title fw-bold"><i class="bi bi-tags-fill me-2"></i>Tambah Kategori Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nama Kategori</label>
                        <input type="text" class="form-control" name="nama_kategori" placeholder="Contoh: Elektronika, Jaringan" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" rows="3" placeholder="Keterangan singkat kategori..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_kategori" class="btn text-white btn-sm px-4 fw-bold" style="background-color: #800000;">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>