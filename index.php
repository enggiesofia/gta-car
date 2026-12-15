<?php
require 'config.php';
require 'includes/functions.php';
$page_title = 'Beranda';
$cars = $pdo->query("SELECT * FROM mobil WHERE status='available' ORDER BY id_mobil LIMIT 6")->fetchAll();
require 'includes/header.php'; ?>
<section class="hero mb-5">
    <video class="hero-video" autoplay muted loop playsinline preload="none"
        poster="assets/video/hero-poster.webp"
        data-src="assets/video/hero.mp4" data-src-mobile="assets/video/hero-mobile.mp4"
        aria-hidden="true" tabindex="-1"></video>
    <div class="hero-copy">
        <span class="badge text-bg-warning mb-3">PREMIUM CAR RENTAL</span>
        <h1 class="display-4 fw-bold">Jangan tunggu punya mobil impian,<br>Pinjem dulu aja!</h1>
        <p class="lead">Vroom vroom... stutututu.....</p><a href="cars.php" class="btn btn-warning btn-sm mt-2">Jelajahi Mobil</a>
    </div>
</section>
<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <p class="text-uppercase text-warning fw-bold mb-1">Pilihan terbaik</p>
        <h2 class="fw-bold">Mobil tersedia</h2>
    </div><a href="cars.php">Lihat semua →</a>
</div>
<div class="row g-4"><?php foreach ($cars as $c): ?><div class="col-md-4">
            <div class="card car-card"><img src="uploads/mobil/<?= e($c['image']) ?>" onerror="this.src='https://placehold.co/800x500?text=<?= e(urlencode($c['nama_mobil'])) ?>'">
                <div class="card-body">
                    <div class="small muted"><?= e($c['brand']) ?> • <?= e($c['tahun']) ?></div>
                    <h5 class="fw-bold mt-1"><?= e($c['nama_mobil']) ?></h5>
                    <div class="price"><?= rupiah($c['harga_perhari']) ?> <small class="text-muted fw-normal">/ hari</small></div><a class="btn btn-dark w-100 mt-3" href="car.php?id=<?= e($c['id_mobil']) ?>">Lihat detail</a>
                </div>
            </div>
        </div><?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>