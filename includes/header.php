<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roleAktif = strtolower((string)($_SESSION['role'] ?? 'peminjam'));

$temaRole = match ($roleAktif) {
    'admin' => [
        'top_bg'       => '#580000',
        'accent'       => '#800000',
        'accent_soft'  => 'rgba(128, 0, 0, 0.12)',
        'icon_accent'  => '#fca5a5',
    ],
    'petugas' => [
        'top_bg'       => '#4c1d95',
        'accent'       => '#6d28d9',
        'accent_soft'  => 'rgba(109, 40, 217, 0.12)',
        'icon_accent'  => '#ddd6fe',
    ],
    default => [ // peminjam -> hijau zamrud
        'top_bg'       => '#064e3b',
        'accent'       => '#047857',
        'accent_soft'  => 'rgba(4, 120, 87, 0.12)',
        'icon_accent'  => '#a7f3d0',
    ],
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMK Peminjaman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --role-top-bg: <?php echo $temaRole['top_bg']; ?>;
            --role-accent: <?php echo $temaRole['accent']; ?>;
            --role-accent-soft: <?php echo $temaRole['accent_soft']; ?>;
            --role-icon-accent: <?php echo $temaRole['icon_accent']; ?>;
        }
        body {
            background-color: #f8fafc;
        }
        .app-topbar {
            background-color: var(--role-top-bg);
            min-height: 54px;
        }
        .app-sidebar {
            background-color: #ffffff;
            color: #1e293b;
            border-right: 1px solid #e2e8f0;
            min-height: calc(100vh - 54px);
        }
        .app-sidebar .sidebar-profile {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .app-sidebar .sidebar-heading {
            color: #64748b;
        }
        .app-sidebar .nav-link {
            color: #334155;
            border-radius: 0.65rem;
            padding: 0.6rem 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .app-sidebar .nav-link:hover {
            background-color: var(--role-accent-soft);
            color: var(--role-accent);
        }
        .app-sidebar .nav-link.active {
            background-color: var(--role-accent) !important;
            color: #ffffff !important;
            font-weight: 600;
            box-shadow: 0 4px 12px var(--role-accent-soft);
        }
        .app-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background-color: var(--role-accent);
            color: #ffffff;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .app-role-badge {
            background-color: var(--role-accent-soft);
            color: var(--role-accent);
            font-weight: 700;
            font-size: 0.68rem;
            letter-spacing: 0.04em;
        }
    </style>
</head>
<body>
<header class="navbar navbar-dark sticky-top app-topbar px-3 shadow-sm">
    <div class="d-flex align-items-center gap-2">
        <button class="navbar-toggler d-md-none border-0" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2 m-0" href="#">
            <i class="bi bi-box-seam-fill" style="color: var(--role-icon-accent);"></i>
            <span>SMK Peminjaman</span>
        </a>
    </div>
</header>

<div class="container-fluid">
    <div class="row">