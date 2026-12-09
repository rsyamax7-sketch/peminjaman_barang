<?php
session_start();
include '../config/koneksi.php';

// Jika sudah login, arahkan ke dashboard sesuai role
if (isset($_SESSION['status']) && $_SESSION['status'] === 'login') {
    $roleLogin = strtolower((string)($_SESSION['role'] ?? 'peminjam'));
    if ($roleLogin === 'admin') {
        header("location: ../admin/dashboard.php");
        exit;
    } elseif ($roleLogin === 'petugas') {
        header("location: ../petugas/dashboard.php");
        exit;
    } else {
        header("location: ../peminjam/dashboard.php");
        exit;
    }
}

$pesan = '';
$error = '';

$namaLengkap = '';
$username = '';
$noTelp = '';

if (isset($_POST['register_peminjam'])) {
    $namaLengkap = trim((string)($_POST['nama_lengkap'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $noTelp = trim((string)($_POST['no_telp'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $konfirmasiPassword = (string)($_POST['konfirmasi_password'] ?? '');

    if ($namaLengkap === '' || $username === '' || $password === '' || $konfirmasiPassword === '') {
        $error = "Nama lengkap, username, dan password wajib diisi.";
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
        $error = "Username hanya boleh berisi huruf, angka, titik, underscore, atau strip (3-50 karakter).";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirmasiPassword) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        $usernameEsc = mysqli_real_escape_string($conn, $username);
        $qCek = mysqli_query($conn, "SELECT id_user FROM users WHERE username = '$usernameEsc' LIMIT 1");

        if ($qCek && mysqli_num_rows($qCek) > 0) {
            $error = "Username " . htmlspecialchars($username) . " sudah digunakan. Silakan pilih username lain.";
        } else {
            $namaEsc = mysqli_real_escape_string($conn, mb_substr($namaLengkap, 0, 100));
            $telpBersih = preg_replace('/[^0-9+\-\s]/', '', $noTelp);
            $telpSql = $telpBersih !== ''
                ? "'" . mysqli_real_escape_string($conn, mb_substr($telpBersih, 0, 15)) . "'"
                : "NULL";

            $passwordHash = hash('sha256', $password);
            $hashEsc = mysqli_real_escape_string($conn, $passwordHash);

            $okInsert = mysqli_query($conn, "
                INSERT INTO users (nama_lengkap, username, password, role, no_telp, status)
                VALUES ('$namaEsc', '$usernameEsc', '$hashEsc', 'peminjam', $telpSql, 'aktif')
            ");

            if ($okInsert) {
                $newUserId = (int)mysqli_insert_id($conn);
                $ketLog = mysqli_real_escape_string(
                    $conn,
                    "Registrasi akun peminjam baru: {$namaLengkap} ({$username})"
                );
                mysqli_query($conn, "
                    INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                    VALUES ($newUserId, 'Register Peminjam', '$ketLog')
                ");

                $pesan = "Registrasi akun peminjam untuk " . htmlspecialchars($namaLengkap) . " berhasil! Silakan login menggunakan username " . htmlspecialchars($username) . ".";
                $namaLengkap = '';
                $username = '';
                $noTelp = '';
            } else {
                $error = "Gagal mendaftarkan akun: " . htmlspecialchars(mysqli_error($conn));
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Peminjam - SMK Peminjaman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            background-color: #ffffff;
            color: #1e293b;
            overflow-x: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .floating-gear-layer {
            position: fixed;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }

        .gear-emoji {
            position: absolute;
            font-size: 2rem;
            opacity: 0.22;
            user-select: none;
            animation: driftEmoji var(--dur, 12s) ease-in-out var(--delay, 0s) infinite;
        }

        @keyframes driftEmoji {
            0% {
                transform: translate3d(0, 0, 0) rotate(0deg);
            }
            33% {
                transform: translate3d(var(--dx1, 18px), var(--dy1, -22px), 0) rotate(12deg);
            }
            66% {
                transform: translate3d(var(--dx2, -16px), var(--dy2, 16px), 0) rotate(-10deg);
            }
            100% {
                transform: translate3d(0, 0, 0) rotate(0deg);
            }
        }

        .register-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
        }

        .card-register {
            border: 1px solid #e2e8f0;
            border-radius: 1.35rem;
            background-color: #ffffff;
            box-shadow: 0 1rem 2.25rem rgba(15, 23, 42, 0.08);
            animation: cardEntrance 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes cardEntrance {
            from {
                opacity: 0;
                transform: translateY(18px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .brand-icon-box {
            width: 66px;
            height: 66px;
            border-radius: 1.1rem;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #eff6ff;
            color: #1d4ed8;
            animation: gentleBob 3.2s ease-in-out infinite;
        }

        @keyframes gentleBob {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.14);
        }

        .btn-register-anim {
            background-color: #1d4ed8;
            border: none;
            color: #ffffff;
            transition: transform 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease;
        }
        .btn-register-anim:hover {
            background-color: #1e40af;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 0.6rem 1.25rem rgba(29, 78, 216, 0.24);
        }

        .btn-login-link {
            transition: transform 0.18s ease, background-color 0.18s ease, color 0.18s ease;
        }
        .btn-login-link:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="py-4">
    <!-- Emoji alat & elektronik bergerak di background putih polos -->
    <div class="floating-gear-layer" aria-hidden="true">
        <span class="gear-emoji" style="top: 8%; left: 7%; --dur: 11s; --delay: 0s; --dx1: 20px; --dy1: -18px; --dx2: -14px; --dy2: 14px;">🛠️</span>
        <span class="gear-emoji" style="top: 14%; right: 9%; font-size: 2.2rem; --dur: 13s; --delay: -2s; --dx1: -22px; --dy1: 16px; --dx2: 14px; --dy2: -16px;">💻</span>
        <span class="gear-emoji" style="top: 34%; left: 4%; font-size: 1.85rem; --dur: 10s; --delay: -4s; --dx1: 16px; --dy1: 20px; --dx2: -12px; --dy2: -14px;">🔧</span>
        <span class="gear-emoji" style="top: 42%; right: 5%; font-size: 2.1rem; --dur: 12.5s; --delay: -1.5s; --dx1: -18px; --dy1: -20px; --dx2: 16px; --dy2: 12px;">📷</span>
        <span class="gear-emoji" style="bottom: 18%; left: 8%; font-size: 2.15rem; --dur: 14s; --delay: -3s; --dx1: 22px; --dy1: -16px; --dx2: -18px; --dy2: -10px;">🔌</span>
        <span class="gear-emoji" style="bottom: 12%; right: 10%; font-size: 1.95rem; --dur: 11.5s; --delay: -5s; --dx1: -20px; --dy1: -18px; --dx2: 12px; --dy2: 16px;">🖨️</span>
        <span class="gear-emoji" style="top: 66%; left: 14%; font-size: 1.75rem; --dur: 13.5s; --delay: -6s; --dx1: 15px; --dy1: -20px; --dx2: -15px; --dy2: 12px;">⚡</span>
        <span class="gear-emoji" style="top: 22%; left: 22%; font-size: 1.7rem; --dur: 15s; --delay: -2.5s; --dx1: -14px; --dy1: 18px; --dx2: 18px; --dy2: -12px;">📡</span>
        <span class="gear-emoji" style="bottom: 28%; right: 20%; font-size: 1.8rem; --dur: 12s; --delay: -4.5s; --dx1: 18px; --dy1: 15px; --dx2: -14px; --dy2: -18px;">🎛️</span>
    </div>

    <div class="container register-wrapper">
        <div class="row justify-content-center">
            <div class="col-11 col-sm-9 col-md-7 col-lg-5">
                <div class="card card-register p-4 p-md-5 bg-white">
                    <div class="text-center mb-4">
                        <div class="brand-icon-box mb-3">
                            <i class="bi bi-person-plus-fill fs-1"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-1">Register Peminjam</h3>
                        <p class="text-muted small mb-0">Buat akun siswa untuk meminjam barang SMK</p>
                    </div>

                    <?php if (!empty($pesan)) { ?>
                        <div class="alert alert-success alert-dismissible fade show small rounded-3" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($pesan); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php } ?>

                    <?php if (!empty($error)) { ?>
                        <div class="alert alert-danger alert-dismissible fade show small rounded-3" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php } ?>

                    <form method="POST" action="" autocomplete="off">
                        <div class="mb-3">
                            <label for="nama_lengkap" class="form-label small fw-bold text-dark">Nama Lengkap</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-primary">
                                    <i class="bi bi-card-text"></i>
                                </span>
                                <input type="text"
                                       class="form-control border-start-0 ps-0 py-2"
                                       id="nama_lengkap"
                                       name="nama_lengkap"
                                       value="<?php echo htmlspecialchars($namaLengkap); ?>"
                                       placeholder="Masukkan nama lengkap"
                                       required>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="username" class="form-label small fw-bold text-dark">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-primary">
                                        <i class="bi bi-person"></i>
                                    </span>
                                    <input type="text"
                                           class="form-control border-start-0 ps-0 py-2"
                                           id="username"
                                           name="username"
                                           value="<?php echo htmlspecialchars($username); ?>"
                                           placeholder="Username"
                                           required>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label for="no_telp" class="form-label small fw-bold text-dark">No. Telepon</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-primary">
                                        <i class="bi bi-telephone"></i>
                                    </span>
                                    <input type="text"
                                           class="form-control border-start-0 ps-0 py-2"
                                           id="no_telp"
                                           name="no_telp"
                                           value="<?php echo htmlspecialchars($noTelp); ?>"
                                           placeholder="08xxxxxxxxxx">
                                </div>
                            </div>
                        </div>

                        <div class="row g-2 mb-4">
                            <div class="col-sm-6">
                                <label for="password" class="form-label small fw-bold text-dark">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-primary">
                                        <i class="bi bi-lock"></i>
                                    </span>
                                    <input type="password"
                                           class="form-control border-start-0 border-end-0 ps-0 py-2"
                                           id="password"
                                           name="password"
                                           placeholder="Min. 6 karakter"
                                           required>
                                    <button class="btn btn-light border border-start-0 text-muted"
                                            type="button"
                                            id="togglePassword"
                                            aria-label="Tampilkan atau sembunyikan password">
                                        <i class="bi bi-eye" id="iconPassword"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label for="konfirmasi_password" class="form-label small fw-bold text-dark">Konfirmasi</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-primary">
                                        <i class="bi bi-shield-lock"></i>
                                    </span>
                                    <input type="password"
                                           class="form-control border-start-0 ps-0 py-2"
                                           id="konfirmasi_password"
                                           name="konfirmasi_password"
                                           placeholder="Ulangi password"
                                           required>
                                </div>
                            </div>
                        </div>

                        <button class="btn btn-primary btn-register-anim w-100 py-2 fw-bold rounded-3 mb-3" type="submit" name="register_peminjam">
                            <i class="bi bi-person-plus me-2"></i> Daftar Akun Peminjam
                        </button>
                    </form>

                    <div class="position-relative text-center my-2">
                        <hr class="text-muted">
                        <span class="position-absolute top-50 start-50 translate-middle px-2 bg-white text-muted small">
                            Sudah punya akun?
                        </span>
                    </div>

                    <a href="login.php" class="btn btn-outline-primary btn-login-link w-100 py-2 fw-semibold rounded-3 mt-2">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Kembali ke Login
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('togglePassword').addEventListener('click', function () {
            const input = document.getElementById('password');
            const icon = document.getElementById('iconPassword');
            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    </script>
</body>
</html>