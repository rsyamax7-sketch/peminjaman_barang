<?php
session_start();
include '../config/koneksi.php';

$error = '';
$pesan = '';

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'belum_login') {
        $error = "Silakan login terlebih dahulu untuk mengakses halaman tersebut.";
    } elseif ($_GET['pesan'] === 'logout') {
        $pesan = "Anda telah berhasil keluar dari sistem.";
    }
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, trim((string)($_POST['username'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    $query = mysqli_query(
        $conn,
        "SELECT * FROM users WHERE username = '$username' AND password = SHA2('$password', 256) AND status = 'aktif' LIMIT 1"
    );

    if ($query && mysqli_num_rows($query) === 1) {
        $user = mysqli_fetch_assoc($query);

        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['status'] = 'login';

        if ($user['role'] === 'admin') {
            header("location: ../admin/dashboard.php");
        } elseif ($user['role'] === 'petugas') {
            header("location: ../petugas/dashboard.php");
        } elseif ($user['role'] === 'peminjam') {
            header("location: ../peminjam/dashboard.php");
        } else {
            header("location: ../peminjam/dashboard.php");
        }
        exit;
    } else {
        $error = "Username atau Password salah, atau akun nonaktif!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Peminjaman Barang SMK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            background-color: #f1f5f9;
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
            opacity: 0.24;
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

        .login-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
        }

        .card-login {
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

        .btn-login-anim {
            background-color: #1d4ed8;
            border: none;
            transition: transform 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease;
        }
        .btn-login-anim:hover {
            background-color: #1e40af;
            transform: translateY(-2px);
            box-shadow: 0 0.6rem 1.25rem rgba(29, 78, 216, 0.24);
        }

        .btn-register-anim {
            transition: transform 0.18s ease, background-color 0.18s ease, color 0.18s ease;
        }
        .btn-register-anim:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="py-4">
    <!-- Emoji alat & elektronik bergerak di background polos -->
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

    <div class="container login-wrapper">
        <div class="row justify-content-center">
            <div class="col-11 col-sm-8 col-md-6 col-lg-5 col-xl-4">
                <div class="card card-login p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="brand-icon-box mb-3">
                            <i class="bi bi-box-seam-fill fs-1"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-1">SMK Peminjaman</h3>
                        <p class="text-muted small mb-0">Silakan masuk ke akun Anda</p>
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
                            <label for="username" class="form-label small fw-bold text-dark">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-primary">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="text"
                                       class="form-control border-start-0 ps-0 py-2"
                                       id="username"
                                       name="username"
                                       placeholder="Masukkan username"
                                       required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label small fw-bold text-dark">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-primary">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password"
                                       class="form-control border-start-0 border-end-0 ps-0 py-2"
                                       id="password"
                                       name="password"
                                       placeholder="Masukkan password"
                                       required>
                                <button class="btn btn-light border border-start-0 text-muted"
                                        type="button"
                                        id="togglePassword"
                                        aria-label="Tampilkan atau sembunyikan password">
                                    <i class="bi bi-eye" id="iconPassword"></i>
                                </button>
                            </div>
                        </div>

                        <button class="btn btn-primary btn-login-anim w-100 py-2 fw-bold rounded-3 mb-3" type="submit" name="login">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Login
                        </button>
                    </form>

                    <div class="position-relative text-center my-2">
                        <hr class="text-muted">
                        <span class="position-absolute top-50 start-50 translate-middle px-2 bg-white text-muted small">
                            Belum punya akun?
                        </span>
                    </div>

                    <a href="register.php" class="btn btn-outline-primary btn-register-anim w-100 py-2 fw-semibold rounded-3 mt-2">
                        <i class="bi bi-person-plus me-2"></i> Register Akun Peminjam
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