<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block sidebar collapse bg-white border-end">
    <div class="position-sticky pt-3 sidebar-sticky">
        
        <!-- Info Ringkas / Profil Singkat di Sidebar -->
        <div class="px-3 mb-3 pb-3 border-bottom text-center">
            <div class="bg-light rounded-3 p-2 d-flex align-items-center">
                <div class="bg-maroon text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 38px; height: 38px; font-weight: bold; background-color: #800000;">
                    <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                </div>
                <div class="text-start overflow-hidden">
                    <h6 class="mb-0 text-dark text-truncate fw-bold" style="font-size: 0.85rem;"><?php echo $_SESSION['nama_lengkap']; ?></h6>
                    <span class="badge bg-secondary text-uppercase" style="font-size: 0.65rem;"><?php echo $_SESSION['role']; ?></span>
                </div>
            </div>
        </div>

        <ul class="nav flex-column px-2">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') { ?>
                <div class="text-muted text-uppercase fw-bold px-3 mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Menu Utama Admin</div>
                
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active fw-bold text-white bg-maroon' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../admin/dashboard.php">
                        <i class="bi bi-speedometer2 me-2 fs-6"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active fw-bold text-white bg-maroon' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../admin/users.php">
                        <i class="bi bi-people me-2 fs-6"></i> Manajemen Pengguna
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'kategori.php' ? 'active fw-bold text-white bg-maroon' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'kategori.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../admin/kategori.php">
                        <i class="bi bi-tags me-2 fs-6"></i> Kategori Barang
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'barang.php' ? 'active fw-bold text-white bg-maroon' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'barang.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../admin/barang.php">
                        <i class="bi bi-box-seam me-2 fs-6"></i> Data Barang
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'peminjaman.php' ? 'active fw-bold text-white bg-maroon' : 'text-dark'; ?>" 
                    style="<?php echo basename($_SERVER['PHP_SELF']) == 'peminjaman.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                    href="../admin/peminjaman.php">
                        <i class="bi bi-journal-bookmark me-2 fs-6"></i> Data Peminjaman
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'log_aktivitas.php' ? 'active fw-bold text-white bg-maroon' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'log_aktivitas.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../admin/log_aktivitas.php">
                        <i class="bi bi-clock-history me-2 fs-6"></i> Log Aktivitas
                    </a>
                </li>

            <?php } elseif (isset($_SESSION['role']) && $_SESSION['role'] == 'petugas') { ?>
                <div class="text-muted text-uppercase fw-bold px-3 mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Menu Petugas</div>
                
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active fw-bold text-white' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../petugas/dashboard.php">
                        <i class="bi bi-speedometer2 me-2 fs-6"></i> Dashboard Petugas
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'verifikasi_pinjam.php' ? 'active fw-bold text-white' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'verifikasi_pinjam.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../petugas/verifikasi_pinjam.php">
                        <i class="bi bi-check2-square me-2 fs-6"></i> Verifikasi Peminjaman
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'pengembalian.php' ? 'active fw-bold text-white' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'pengembalian.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../petugas/pengembalian.php">
                        <i class="bi bi-arrow-return-left me-2 fs-6"></i> Proses Pengembalian
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active fw-bold text-white' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../petugas/laporan.php">
                        <i class="bi bi-file-earmark-text me-2 fs-6"></i> Laporan
                    </a>
                </li>

            <?php } elseif (isset($_SESSION['role']) && $_SESSION['role'] == 'peminjam') { ?>
                <div class="text-muted text-uppercase fw-bold px-3 mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Menu Peminjam</div>
                
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active fw-bold text-white' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../peminjam/dashboard.php">
                        <i class="bi bi-speedometer2 me-2 fs-6"></i> Dashboard Peminjam
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'katalog_barang.php' ? 'active fw-bold text-white' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'katalog_barang.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../peminjam/katalog_barang.php">
                        <i class="bi bi-grid me-2 fs-6"></i> Katalog Barang
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'ajukan_pinjam.php' ? 'active fw-bold text-white' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'ajukan_pinjam.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../peminjam/ajukan_pinjam.php">
                        <i class="bi bi-plus-circle me-2 fs-6"></i> Ajukan Peminjaman
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link d-flex align-items-center px-3 py-2 rounded-2 <?php echo basename($_SERVER['PHP_SELF']) == 'riwayat_pinjam.php' ? 'active fw-bold text-white' : 'text-dark'; ?>" 
                       style="<?php echo basename($_SERVER['PHP_SELF']) == 'riwayat_pinjam.php' ? 'background-color: #800000 !important;' : ''; ?>" 
                       href="../peminjam/riwayat_pinjam.php">
                        <i class="bi bi-clock-history me-2 fs-6"></i> Riwayat Peminjaman
                    </a>
                </li>
            <?php } ?>
        </ul>
        
        <!-- Bagian Footer Sidebar / Tombol Logout Cepat -->
        <div class="px-3 mt-4 pt-3 border-top position-absolute bottom-0 w-100 bg-white pb-3">
            <a href="../auth/logout.php" class="btn btn-outline-danger w-100 btn-sm d-flex align-items-center justify-content-center py-2 fw-bold">
                <i class="bi bi-box-arrow-right me-2"></i> Keluar Sistem
            </a>
        </div>
    </div>
</nav>

<style>
    .sidebar .nav-link:hover:not(.active) {
        background-color: #f8f9fa;
        color: #800000 !important;
    }
</style>