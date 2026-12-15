<?php
$pageTitle = $pageTitle ?? 'YGGA';
$role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | YGGA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6fb; }
        .navbar-brand span { color: #ffc107; }
        .card-account img { height: 190px; object-fit: cover; }
        .proof-img { max-height: 220px; object-fit: contain; }
        .stat-card .display-6 { font-weight: 700; }
        @media print { .no-print { display: none !important; } body { background: #fff; } }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark no-print">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/index.php">YG<span>GA</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php">Katalog</a></li>
                <?php if ($role === 'customer'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/pesanan.php">Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/pembayaran.php">Pembayaran</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/komplain.php">Komplain</a></li>
                <?php elseif ($role === 'staff'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/staff/dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/staff/verifikasi_bayar.php">Verifikasi</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/staff/pembayaran_manual.php">Bayar Manual</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/staff/status_akun.php">Status Akun</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/staff/keluhan.php">Komplain</a></li>
                <?php elseif ($role === 'owner'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/owner/dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/owner/kelola_game.php">Game</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/owner/kelola_akun.php">Akun Game</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/owner/kelola_staff.php">Staff</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/owner/laporan.php">Laporan</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                <?php if ($role): ?>
                    <li class="nav-item text-light small me-lg-3"><?= e($_SESSION['nama'] ?? '') ?> <?= status_badge($role) ?></li>
                    <li class="nav-item">
                        <form method="post" action="<?= BASE_URL ?>/auth/logout.php" class="d-inline">
                            <?= csrf_field() ?>
                            <button class="btn btn-outline-light btn-sm" type="submit">Logout</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-warning btn-sm ms-lg-2" href="<?= BASE_URL ?>/auth/register.php">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
<?= flash_render() ?>
