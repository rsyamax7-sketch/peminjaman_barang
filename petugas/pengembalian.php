<?php
session_start();
if (!isset($_SESSION['status']) || ($_SESSION['role'] != 'petugas' && $_SESSION['role'] != 'admin')) {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$pesan = '';

// Proses Pengembalian Barang
if (isset($_POST['proses_kembali'])) {
    $id_peminjaman = $_POST['id_peminjaman'];
    $kondisi_kembali = mysqli_real_escape_string($conn, $_POST['kondisi_kembali']);
    $denda = (float)$_POST['denda'];

    // Ambil data peminjaman untuk kembalikan stok
    $q_p = mysqli_query($conn, "SELECT * FROM peminjaman WHERE id_peminjaman = '$id_peminjaman'");
    $d_p = mysqli_fetch_assoc($q_p);

    if ($d_p && $d_p['status'] == 'disetujui') {
        $id_barang = $d_p['id_barang'];
        $jumlah = $d_p['jumlah'];

        // Kembalikan stok barang ke inventaris
        mysqli_query($conn, "UPDATE barang SET stok = stok + $jumlah WHERE id_barang = '$id_barang'");
        
        // Update status peminjaman menjadi 'kembali'
        mysqli_query($conn, "UPDATE peminjaman SET status = 'kembali' WHERE id_peminjaman = '$id_peminjaman'");

        // Catat ke tabel pengembalian
        mysqli_query($conn, "INSERT INTO pengembalian (id_peminjaman, tgl_kembali, kondisi_barang, denda) VALUES ('$id_peminjaman', CURDATE(), '$kondisi_kembali', '$denda')");

        $pesan = "Barang berhasil dikembalikan dan stok diperbarui!";
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
        <h1 class="h3 fw-bold text-dark mb-0">Proses Pengembalian Barang</h1>
    </div>

    <?php if (!empty($pesan)) { ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo $pesan; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php } ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-arrow-return-left me-2 text-danger"></i>Daftar Barang yang Sedang Dipinjam</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase fs-7 text-muted">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3">Peminjam</th>
                            <th class="py-3">Nama Barang</th>
                            <th class="py-3 text-center">Jumlah</th>
                            <th class="py-3">Rencana Kembali</th>
                            <th class="py-3 text-center">Aksi Pengembalian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        // Hanya tampilkan yang statusnya 'disetujui' (sedang dipinjam)
                        $query = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, b.nama_barang, b.kode_barang 
                                                      FROM peminjaman p 
                                                      JOIN users u ON p.id_user = u.id_user 
                                                      JOIN barang b ON p.id_barang = b.id_barang 
                                                      WHERE p.status = 'disetujui' 
                                                      ORDER BY p.id_peminjaman DESC");
                        if (mysqli_num_rows($query) > 0) {
                            while ($d = mysqli_fetch_assoc($query)) {
                        ?>
                        <tr>
                            <td class="px-4 text-muted"><?php echo $no++; ?></td>
                            <td class="fw-bold text-dark"><?php echo $d['nama_lengkap']; ?></td>
                            <td>
                                <div><?php echo $d['nama_barang']; ?></div>
                                <code class="small text-muted"><?php echo $d['kode_barang']; ?></code>
                            </td>
                            <td class="text-center fw-bold"><?php echo $d['jumlah']; ?></td>
                            <td class="text-danger fw-semibold"><?php echo $d['tgl_kembali_rencana']; ?></td>
                            <td class="text-center">
                                <button class="btn btn-sm text-white fw-bold px-3" style="background-color: #800000;" data-bs-toggle="modal" data-bs-target="#modalKembali<?php echo $d['id_peminjaman']; ?>">
                                    <i class="bi bi-box-arrow-in-down-left me-1"></i> Proses Kembali
                                </button>
                            </td>
                        </tr>

                        <!-- Modal Form Pengembalian -->
                        <div class="modal fade" id="modalKembali<?php echo $d['id_peminjaman']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header text-white" style="background-color: #800000;">
                                        <h5 class="modal-title fw-bold"><i class="bi bi-arrow-return-left me-2"></i>Konfirmasi Pengembalian Barang</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body p-4 text-start">
                                            <input type="hidden" name="id_peminjaman" value="<?php echo $d['id_peminjaman']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Peminjam</label>
                                                <input type="text" class="form-control bg-light" value="<?php echo $d['nama_lengkap']; ?>" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Barang Dipinjam</label>
                                                <input type="text" class="form-control bg-light" value="<?php echo $d['nama_barang'] . ' (' . $d['jumlah'] . ' Unit)'; ?>" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Kondisi Barang Saat Dikembalikan</label>
                                                <select class="form-select" name="kondisi_kembali" required>
                                                    <option value="baik">Baik (Sesuai)</option>
                                                    <option value="rusak ringan">Rusak Ringan</option>
                                                    <option value="rusak berat / hilang">Rusak Berat / Hilang</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Denda (Jika ada, misal keterlambatan/kerusakan)</label>
                                                <input type="number" class="form-control" name="denda" min="0" value="0" required>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light px-4 py-3">
                                            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="proses_kembali" class="btn text-white btn-sm px-4 fw-bold" style="background-color: #800000;">Selesaikan Pengembalian</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-4 text-muted fst-italic'>Tidak ada barang yang sedang dipinjam saat ini.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>