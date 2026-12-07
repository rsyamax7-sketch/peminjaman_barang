<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] != 'admin') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

$pesan = '';

// Proses Aksi Verifikasi atau Ubah Status oleh Admin
if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_peminjaman = $_GET['id'];
    $aksi = $_GET['aksi'];
    $id_admin = $_SESSION['id_user'];

    if ($aksi == 'setujui') {
        $q_p = mysqli_query($conn, "SELECT * FROM peminjaman WHERE id_peminjaman = '$id_peminjaman'");
        $d_p = mysqli_fetch_assoc($q_p);
        
        if ($d_p && $d_p['status'] == 'menunggu') {
            $id_barang = $d_p['id_barang'];
            $jumlah = $d_p['jumlah'];

            // Kurangi stok barang
            mysqli_query($conn, "UPDATE barang SET stok = stok - $jumlah WHERE id_barang = '$id_barang'");
            
            // Ubah status jadi disetujui
            mysqli_query($conn, "UPDATE peminjaman SET status = 'disetujui', id_petugas = '$id_admin', tgl_pinjam = CURDATE() WHERE id_peminjaman = '$id_peminjaman'");
            
            // Catat log aktivitas
            mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_admin', 'Setujui Peminjaman', 'Menyetujui peminjaman ID: $id_peminjaman')");
            
            $pesan = "Peminjaman berhasil disetujui dan stok barang diperbarui!";
        }
    } elseif ($aksi == 'tolak') {
        mysqli_query($conn, "UPDATE peminjaman SET status = 'ditolak', id_petugas = '$id_admin' WHERE id_peminjaman = '$id_peminjaman'");
        mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_admin', 'Tolak Peminjaman', 'Menolak peminjaman ID: $id_peminjaman')");
        $pesan = "Pengajuan peminjaman ditolak.";
    } elseif ($aksi == 'hapus') {
        mysqli_query($conn, "DELETE FROM peminjaman WHERE id_peminjaman = '$id_peminjaman'");
        mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_admin', 'Hapus Peminjaman', 'Menghapus riwayat peminjaman ID: $id_peminjaman')");
        $pesan = "Riwayat peminjaman berhasil dihapus.";
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
        <h1 class="h3 fw-bold text-dark mb-0">Manajemen & Riwayat Peminjaman</h1>
        <a href="cetak_laporan.php" target="_blank" class="btn text-white fw-bold shadow-sm btn-sm" style="background-color: #800000;">
            <i class="bi bi-printer me-2"></i> Cetak Laporan
        </a>
    </div>

    <?php if (!empty($pesan)) { ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo $pesan; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php } ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-journal-text me-2 text-danger"></i>Seluruh Data Transaksi Peminjaman</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase fs-7 text-muted">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3">Peminjam (Siswa)</th>
                            <th class="py-3">Nama Barang</th>
                            <th class="py-3 text-center">Jumlah</th>
                            <th class="py-3">Tgl Pengajuan</th>
                            <th class="py-3 text-center">Status</th>
                            <th class="py-3 text-center">Aksi / Kontrol</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $query = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, b.nama_barang, b.kode_barang 
                                                      FROM peminjaman p 
                                                      JOIN users u ON p.id_user = u.id_user 
                                                      JOIN barang b ON p.id_barang = b.id_barang 
                                                      ORDER BY p.id_peminjaman DESC");
                        if (mysqli_num_rows($query) > 0) {
                            while ($d = mysqli_fetch_assoc($query)) {
                                $badgeStatus = $d['status'] == 'disetujui' ? 'bg-success' : ($d['status'] == 'menunggu' ? 'bg-warning text-dark' : ($d['status'] == 'kembali' ? 'bg-info text-dark' : 'bg-danger'));
                        ?>
                        <tr>
                            <td class="px-4 text-muted"><?php echo $no++; ?></td>
                            <td class="fw-bold text-dark"><?php echo $d['nama_lengkap']; ?></td>
                            <td>
                                <div><?php echo $d['nama_barang']; ?></div>
                                <code class="small text-muted"><?php echo $d['kode_barang']; ?></code>
                            </td>
                            <td class="text-center fw-bold"><?php echo $d['jumlah']; ?></td>
                            <td class="text-muted"><?php echo $d['tgl_pengajuan']; ?></td>
                            <td class="text-center">
                                <span class="badge <?php echo $badgeStatus; ?> text-uppercase px-3 py-1">
                                    <?php echo $d['status']; ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if ($d['status'] == 'menunggu') { ?>
                                    <a href="peminjaman.php?aksi=setujui&id=<?php echo $d['id_peminjaman']; ?>" class="btn btn-sm btn-success fw-bold px-2 me-1" title="Setujui">
                                        <i class="bi bi-check-lg"></i>
                                    </a>
                                    <a href="peminjaman.php?aksi=tolak&id=<?php echo $d['id_peminjaman']; ?>" class="btn btn-sm btn-outline-danger fw-bold px-2 me-1" title="Tolak">
                                        <i class="bi bi-x-lg"></i>
                                    </a>
                                <?php } ?>
                                <a href="cetak_struk.php?id=<?php echo $d['id_peminjaman']; ?>" target="_blank" class="btn btn-sm btn-outline-secondary fw-bold px-2 me-1" title="Cetak Struk">
                                    <i class="bi bi-printer"></i>
                                </a>
                                <a href="peminjaman.php?aksi=hapus&id=<?php echo $d['id_peminjaman']; ?>" class="btn btn-sm btn-outline-danger fw-bold px-2" onclick="return confirm('Yakin ingin menghapus riwayat peminjaman ini?')" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-4 text-muted fst-italic'>Belum ada data peminjaman yang tercatat.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>