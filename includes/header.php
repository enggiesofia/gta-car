<?php
require_once __DIR__ . '/functions.php';
$is_admin_area = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
$root_prefix = $is_admin_area ? '../' : '';
if (!defined('SKIP_DATA_CHECK')) wajib_data_lengkap(); 

?>
<!doctype html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? 'GTACar') ?> | GTACAR</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php foreach (['base', 'navbar', 'components', 'hero', 'admin', 'auth', 'payment', 'footer'] as $css): ?>
    <?php if ($css === 'admin' && !$is_admin_area) continue; ?>
    <link href="<?= $root_prefix ?>assets/<?= $css ?>.css?v=<?= @filemtime(__DIR__ . '/../assets/' . $css . '.css') ?>" rel="stylesheet">
    <?php endforeach; ?>
    <script>
        document.documentElement.classList.add('js');
        setTimeout(function () {
            if (!window.__appReady) document.documentElement.classList.remove('js');
        }, 4000);
    </script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark site-nav">
    <div class="container">
        <a class="navbar-brand fw-black" href="<?= $root_prefix ?>index.php">GTA<span>CAR.</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <div class="navbar-nav ms-auto align-items-lg-center">
                <a class="nav-link" href="<?= $root_prefix ?>index.php">Beranda</a>
                <a class="nav-link" href="<?= $root_prefix ?>cars.php">Daftar Mobil</a>
                <a class="nav-link" href="<?= $root_prefix ?>faq.php">FAQ</a>
                <a class="nav-link" href="<?= $root_prefix ?>ketentuan.php">Cara & Ketentuan</a>
                <?php if (is_logged_in()): ?>
                    <?php $is_admin_user = ($_SESSION['user']['role'] ?? '') === 'admin'; ?>
                    <?php if (!$is_admin_user): ?>
                        <a class="nav-link" href="<?= $root_prefix ?>history.php">Booking Saya</a>
                    <?php endif; ?>
                    <?php if ($is_admin_user): ?>
                        <a class="nav-link" href="<?= $root_prefix ?>admin/index.php">Admin Panel</a>
                    <?php endif; ?>
                    <div class="nav-item dropdown user-menu">
                    <a class="nav-link user-chip dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><?= e($_SESSION['user']['nama_user']) ?></a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php if (($_SESSION['user']['via'] ?? 'manual') !== 'google'): ?>
                        <li><a class="dropdown-item" href="<?= $root_prefix ?>akun.php#ganti-password">Ganti password</a></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item text-danger" href="<?= $root_prefix ?>akun.php#hapus-akun">Hapus akun</a></li>
                    </ul>
                </div>
                    <a class="btn btn-outline-gold btn-sm ms-lg-2" href="<?= $root_prefix ?>logout.php">Keluar</a>
                <?php else: ?>
                    <a class="nav-link" href="<?= $root_prefix ?>login.php">Login</a>
                    <a class="btn btn-gold btn-sm ms-lg-2" href="<?= $root_prefix ?>register.php">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4 page-shell">
    <?php show_flash(); ?>