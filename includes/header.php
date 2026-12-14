<?php
require_once __DIR__ . '/functions.php';

// Akun Google yang belum mengisi nomor HP tidak boleh membuka halaman lain
if (is_logged_in() && !empty($_SESSION['perlu_hp'])
    && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['lengkapi_hp.php', 'logout.php'], true)) {
    redirect((str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') ? '../' : '') . 'lengkapi_hp.php');
}

$is_admin_area = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
$root_prefix = $is_admin_area ? '../' : '';
?>
<!doctype html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($page_title ?? 'GTACar') ?> | GTACAR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $root_prefix ?>assets/style.css?v=<?= @filemtime(__DIR__ . '/../assets/style.css') ?>" rel="stylesheet">

    <!-- state awal animasi; dicabut otomatis kalau library gagal dimuat -->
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

        <a class="navbar-brand fw-black" href="<?= $root_prefix ?>index.php">
            GTA<span>CAR.</span>
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="nav">

            <div class="navbar-nav ms-auto align-items-lg-center">

                <a class="nav-link" href="<?= $root_prefix ?>index.php">
                    Beranda
                </a>

                <a class="nav-link" href="<?= $root_prefix ?>cars.php">
                    Daftar Mobil
                </a>

                <!-- Tombol FAQ -->
                <a class="nav-link" href="<?= $root_prefix ?>faq.php">
                    FAQ
                </a>

                <a class="nav-link" href="<?= $root_prefix ?>ketentuan.php">Cara & Ketentuan</a>

                <?php if (is_logged_in()): ?>

                    <?php $is_admin_user = ($_SESSION['user']['role'] ?? '') === 'admin'; ?>

                    <!-- Booking Saya: hanya untuk user biasa, disembunyikan untuk admin -->
                    <?php if (!$is_admin_user): ?>
                        <a class="nav-link" href="<?= $root_prefix ?>history.php">
                            Booking Saya
                        </a>
                        <a class="nav-link" href="<?= $root_prefix ?>akun.php">Akun Saya</a>

                    <?php endif; ?>

                    <?php if ($is_admin_user): ?>
                        <a class="nav-link" href="<?= $root_prefix ?>admin/index.php">
                            Admin Panel
                        </a>
                    <?php endif; ?>

                    <span class="navbar-text user-chip">
                        <?= e($_SESSION['user']['nama_user']) ?>
                    </span>

                    <a class="btn btn-outline-gold btn-sm ms-lg-2"
                        href="<?= $root_prefix ?>logout.php">
                        Keluar
                    </a>

                <?php else: ?>

                    <a class="nav-link" href="<?= $root_prefix ?>login.php">
                        Login
                    </a>

                    <a class="btn btn-gold btn-sm ms-lg-2"
                        href="<?= $root_prefix ?>register.php">
                        Daftar
                    </a>

                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>

<main class="container py-4 page-shell">
    <?php show_flash(); ?>