<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] != 'peminjam') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$pesan = '';
$error = '';

if (isset($_POST['ajukan'])) {
    $id_user = $_SESSION['id_user'];
    $id_barang = mysqli_real_escape_string($conn, $_POST['id_barang']);
    $jumlah = (int)$_POST['jumlah'];
    $tgl_kembali_rencana = mysqli_real_escape_string($conn, $_POST['tgl_kembali_rencana']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);

    // Cek stok barang tersedia
    $q_barang = mysqli_query($conn, "SELECT stok, nama_barang FROM barang WHERE id_barang = '$id_barang'");
    $d_barang = mysqli_fetch_assoc($q_barang);

    if ($d_barang && $d_barang['stok'] >= $jumlah) {
        $query = "INSERT INTO peminjaman (id_user, id_barang, jumlah, tgl_pengajuan, tgl_kembali_rencana, status, catatan) 
                  VALUES ('$id_user', '$id_barang', $jumlah, CURDATE(), '$tgl_kembali_rencana', 'menunggu', '$catatan')";
        
        if (mysqli_query($conn, $query)) {
            $pesan = "Pengajuan peminjaman berhasil dikirim dan menunggu verifikasi petugas!";
        } else {
            $error = "Gagal mengajukan peminjaman: " . mysqli_error($conn);
        }
    } else {
        $error = "Stok barang tidak mencukupi atau barang tidak ditemukan!";
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
        <h1 class="h3 fw-bold text-dark mb-0">Ajukan Peminjaman Barang</h1>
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

    <div class="row">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="id_barang" class="form-label fw-bold small">Pilih Barang / Alat Praktik</label>
                            <select class="form-select" id="id_barang" name="id_barang" required>
                                <option value="">-- Pilih Barang dari Katalog --</option>
                                <?php
                                $barang = mysqli_query($conn, "SELECT b.*, k.nama_kategori FROM barang b JOIN kategori k ON b.id_kategori = k.id_kategori WHERE b.stok > 0");
                                while ($b = mysqli_fetch_assoc($barang)) {
                                    echo "<option value='{$b['id_barang']}'>{$b['nama_barang']} (Stok: {$b['stok']} - {$b['nama_kategori']})</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="jumlah" class="form-label fw-bold small">Jumlah Pinjam</label>
                            <input type="number" class="form-control" id="jumlah" name="jumlah" min="1" value="1" required>
                        </div>
                        <div class="mb-3">
                            <label for="tgl_kembali_rencana" class="form-label fw-bold small">Rencana Tanggal Pengembalian</label>
                            <input type="date" class="form-control" id="tgl_kembali_rencana" name="tgl_kembali_rencana" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="catatan" class="form-label fw-bold small">Keperluan / Catatan Praktikum</label>
                            <textarea class="form-control" id="catatan" name="catatan" rows="3" placeholder="Contoh: Praktikum Jaringan Komputer Modul 3..." required></textarea>
                        </div>
                        <button type="submit" name="ajukan" class="btn text-white fw-bold px-4 py-2" style="background-color: #800000;">
                            <i class="bi bi-send me-2"></i> Kirim Pengajuan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>