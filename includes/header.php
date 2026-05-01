<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Tentukan base url agar link konsisten ketika di-include dari subfolder
$base_url = '/yesplis/';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Tiket Event</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/style.css">
    
    <!-- Theme Initializer (Prevents Flash) -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('yesplis_theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>
</head>
<body>

<nav class="navbar navbar-expand-lg glass-nav sticky-top mb-4">
  <div class="container py-2">
    <a class="navbar-brand fw-bold" href="<?= $base_url ?>">
        <i class="fa-solid fa-ticket"></i> YesPlis
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <?php if(isset($_SESSION['role'])): ?>
            <?php if($_SESSION['role'] === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>admin/dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>admin/venue.php">Venue</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>admin/event.php">Event</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>admin/tiket.php">Tiket</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>admin/voucher.php">Voucher</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>admin/laporan.php">Laporan</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>petugas/attendee.php">Data Kehadiran</a></li>
                <li class="nav-item"><a class="nav-link text-warning" href="<?= $base_url ?>petugas/checkin.php"><i class="fa fa-qrcode"></i> Scan Check-in</a></li>
            <?php elseif($_SESSION['role'] === 'user'): ?>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>user/dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>user/riwayat.php">Riwayat</a></li>
            <?php elseif($_SESSION['role'] === 'petugas'): ?>
                <li class="nav-item"><a class="nav-link text-warning" href="<?= $base_url ?>petugas/checkin.php"><i class="fa fa-qrcode"></i> Scan Check In</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= $base_url ?>petugas/attendee.php">Data Kehadiran</a></li>
            <?php endif; ?>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto">
        <?php if(isset($_SESSION['id_user'])): ?>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="navbarUser" role="button" data-bs-toggle="dropdown">
                    <i class="fa fa-user-circle"></i> <?= htmlspecialchars($_SESSION['nama']) ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                    <li><a class="dropdown-item" href="<?= $base_url ?>user/profil.php"><i class="fa fa-user-cog"></i> Pengaturan Akun</></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger fw-bold" href="<?= $base_url ?>logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </li>
        <?php else: ?>
            <li class="nav-item"><a class="nav-link fw-bold" href="<?= $base_url ?>login.php"><i class="fa fa-sign-in-alt"></i> Masuk</a></li>
            <li class="nav-item"><a class="btn btn-primary text-white fw-bold px-4 ms-lg-2 rounded-pill shadow-sm" href="<?= $base_url ?>register.php"><i class="fa fa-user-plus"></i> Daftar Akun</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div class="container main-content">
<!-- Konten Utama Mulai Disini -->

