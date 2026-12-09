<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$halamanSekarang = basename($_SERVER['PHP_SELF'] ?? '');
$rolePengguna = strtolower((string)($_SESSION['role'] ?? 'peminjam'));
$namaPengguna = (string)($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna'));
$inisialNama = strtoupper(substr(trim($namaPengguna), 0, 1) ?: 'U');

$inSubfolder = preg_match('#/(admin|petugas|peminjam)/#', str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? ''));
$prefix = $inSubfolder ? '../' : '';
?>

<style>
    @media (min-width: 768px) {
        .app-sidebar-sticky {
            position: sticky;
            top: 54px;
            height: calc(100vh - 54px);
            overflow-y: auto;
        }
    }
</style>

<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block app-sidebar app-sidebar-sticky collapse py-3">
    <div class="px-2 d-flex flex-column justify-content-between h-100">
        <div>
            <!-- Profil singkat -->
            <div class="p-3 rounded-3 sidebar-profile mb-3 d-flex align-items-center gap-2">
                <div class="app-avatar"><?php echo htmlspecialchars($inisialNama); ?></div>
                <div class="overflow-hidden">
                    <div class="fw-bold text-dark small text-truncate"><?php echo htmlspecialchars($namaPengguna); ?></div>
                    <span class="badge app-role-badge rounded-pill text-uppercase">
                        <?php echo htmlspecialchars($rolePengguna); ?>
                    </span>
                </div>
            </div>

            <?php if ($rolePengguna === 'admin') { ?>
                <div class="text-uppercase fw-bold px-2 mb-2 sidebar-heading" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                    Menu Admin
                </div>
                <ul class="nav flex-column gap-1">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>admin/dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard Admin
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'barang.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>admin/barang.php">
                            <i class="bi bi-box-seam"></i> Data Barang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'users.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>admin/users.php">
                            <i class="bi bi-people"></i> Pengguna
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo in_array($halamanSekarang, ['laporan.php', 'laporan_peminjaman_inventaris.php'], true) ? 'active' : ''; ?>" href="<?php echo $prefix; ?>admin/laporan.php">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Laporan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'backup_restore.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>admin/backup_restore.php">
                            <i class="bi bi-database-gear"></i> Backup & Restore
                        </a>
                    </li>
                </ul>
            <?php } elseif ($rolePengguna === 'petugas') { ?>
                <div class="text-uppercase fw-bold px-2 mb-2 sidebar-heading" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                    Menu Petugas
                </div>
                <ul class="nav flex-column gap-1">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>petugas/dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard Petugas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'peminjaman.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>petugas/peminjaman.php">
                            <i class="bi bi-check2-square"></i> Verifikasi Pinjaman
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'pengembalian.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>petugas/pengembalian.php">
                            <i class="bi bi-arrow-return-left"></i> Pengembalian
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'verifikasi_pinjam.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>petugas/verifikasi_pinjam.php">
                            <i class="bi bi-person-check"></i> Verifikasi Peminjam
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo in_array($halamanSekarang, ['laporan.php', 'laporan_peminjaman_inventaris.php'], true) ? 'active' : ''; ?>" href="<?php echo $prefix; ?>petugas/laporan.php">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Laporan
                        </a>
                    </li>
                </ul>
            <?php } else { ?>
                <div class="text-uppercase fw-bold px-2 mb-2 sidebar-heading" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                    Menu Siswa
                </div>
                <ul class="nav flex-column gap-1">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>peminjam/dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard Siswa
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'katalog_barang.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>peminjam/katalog_barang.php">
                            <i class="bi bi-grid"></i> Katalog Barang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'ajukan_pinjam.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>peminjam/ajukan_pinjam.php">
                            <i class="bi bi-plus-circle"></i> Ajukan Peminjaman
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $halamanSekarang === 'riwayat.php' ? 'active' : ''; ?>" href="<?php echo $prefix; ?>peminjam/riwayat.php">
                            <i class="bi bi-clock-history"></i> Riwayat Peminjaman
                        </a>
                    </li>
                </ul>
            <?php } ?>
        </div>

        <!-- Tombol Logout di bagian bawah sidebar -->
        <div class="pt-3 mt-3 border-top">
            <a href="<?php echo $prefix; ?>auth/logout.php"
               class="btn btn-outline-danger w-100 rounded-3 fw-semibold d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout / Keluar</span>
            </a>
        </div>
    </div>
</nav>