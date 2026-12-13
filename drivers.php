<?php
require 'config.php';
require 'includes/functions.php';

$page_title = 'Katalog Driver';

// Mengambil ID mobil dari halaman car.php
$car_id = $_GET['car_id'] ?? '';
$car = null;

if ($car_id !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM mobil WHERE id_mobil = ?"
    );
    $stmt->execute([$car_id]);
    $car = $stmt->fetch();
}

// Mengambil data driver dari database
$stmt = $pdo->query(
    "SELECT * FROM driver ORDER BY nama_driver ASC"
);
$drivers = $stmt->fetchAll();

require 'includes/header.php';
?>

<h1 class="fw-bold">Katalog Driver</h1>
<p class="muted mb-4">
    Pilih driver untuk menemani perjalananmu.
</p>

<?php if ($car): ?>
    <div class="alert alert-secondary">
        Mobil yang kamu pilih:
        <strong><?= e($car['nama_mobil']) ?></strong>
    </div>
<?php endif; ?>

<a href="<?= $car
    ? 'car.php?id=' . urlencode($car['id_mobil'])
    : 'cars.php' ?>"
   class="btn btn-outline-gold mb-4">
    &larr; Kembali ke Mobil
</a>

<div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5">

    <?php foreach ($drivers as $d): ?>

        <?php
        $available = $d['status'] === 'available';
        $photo = basename($d['photo']);
        ?>

        <div class="col">

            <div class="card car-card h-100">

                <img
                    src="uploads/driver/<?= e($photo) ?>"
                    alt="<?= e($d['nama_driver']) ?>"
                    style="
                        width:100%;
                        height:auto;
                        aspect-ratio:1 / 1;
                        object-fit:cover;
                        object-position:center top;
                    "
                    onerror="this.src='https://placehold.co/600x400?text=Driver'">

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-3">

                        <span class="badge <?= $available
                            ? 'bg-success'
                            : 'bg-danger' ?>">
                            <?= $available
                                ? 'Tersedia'
                                : 'Tidak Tersedia' ?>
                        </span>

                    </div>

                    <h4 class="fw-bold">
                        <?= e($d['nama_driver']) ?>
                    </h4>

                    <p class="muted mb-3">
                        <i class="bi bi-telephone"></i>
                        <?= e($d['no_hp_driver']) ?>
                    </p>

                    <div class="price fw-bold">
                        <?= rupiah($d['daily_fee']) ?>
                        <small class="muted">/ hari</small>
                    </div>

                    
                    <?php if ($available): ?>

                        <a href="booking.php?id=<?= urlencode($car_id) ?>&driver_id=<?= urlencode($d['id_driver']) ?>"
                            class="btn btn-warning w-100 mt-3">
                                <i class="bi bi-calendar-check"></i>
                                Booking Driver
                        </a>

                    <?php else: ?>

                        <button class="btn btn-secondary w-100 mt-3" disabled>
                            <i class="bi bi-x-circle"></i>
                            Driver Tidak Tersedia
                        </button>

                    <?php endif; ?>


                </div>
            </div>

        </div>

    <?php endforeach; ?>

</div>

<?php if (empty($drivers)): ?>
    <div class="alert alert-info mt-3">
        Belum ada data driver.
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>