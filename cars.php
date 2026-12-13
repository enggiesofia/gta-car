
<?php
require 'config.php';
require 'includes/functions.php';

$page_title = 'Daftar Mobil';

$brand = $_GET['brand'] ?? '';
$q = $_GET['q'] ?? '';

$sql = "SELECT * FROM mobil WHERE status='available'";
$args = [];

if ($brand) {
    $sql .= " AND brand=?";
    $args[] = $brand;
}

if ($q) {
    $sql .= " AND (nama_mobil ILIKE ? OR kategori ILIKE ?)";
    $args[] = "%$q%";
    $args[] = "%$q%";
}

$sql .= " ORDER BY brand,nama_mobil";

$st = $pdo->prepare($sql);
$st->execute($args);
$cars = $st->fetchAll();

$brands = $pdo->query(
    "SELECT DISTINCT brand FROM mobil ORDER BY brand"
)->fetchAll(PDO::FETCH_COLUMN);

require 'includes/header.php';
?>

<h1 class="fw-bold">Katalog mobil</h1>
<p class="muted">Pilih kendaraan sesuai kebutuhan perjalananmu.</p>

<form class="row g-2 mb-4">
    <div class="col-md-6">
        <input
            class="form-control"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Cari nama atau kategori mobil"
        >
    </div>

    <div class="col-md-4">
        <select class="form-select" name="brand">
            <option value="">Semua brand</option>

            <?php foreach ($brands as $b): ?>
                <option value="<?= e($b) ?>"
                    <?= $brand === $b ? 'selected' : '' ?>>
                    <?= e($b) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-2">
        <button class="btn btn-dark w-100">Filter</button>
    </div>
</form>

<div class="row g-4">

    <?php foreach ($cars as $c): ?>

        <?php
        // Menyesuaikan path foto dari database
        $image = trim($c['image'] ?? '');

        if ($image !== '' &&
            strpos($image, 'uploads/mobil/') !== 0) {
            $image = 'uploads/mobil/' . $image;
        }
        ?>

        <div class="col-md-4">
            <div class="card car-card">

                <img
                    src="<?= e($image) ?>"
                    alt="<?= e($c['nama_mobil']) ?>"
                    onerror="this.onerror=null;this.src='https://placehold.co/800x500?text=Car';"
                >

                <div class="card-body">

                    <div class="small muted">
                        <?= e($c['brand']) ?>
                        • <?= e($c['kategori']) ?>
                        • <?= e($c['tahun']) ?>
                    </div>

                    <h5 class="fw-bold">
                        <?= e($c['nama_mobil']) ?>
                    </h5>

                    <div class="price">
                        <?= rupiah($c['harga_perhari']) ?> / hari
                    </div>

                    <a
                        class="btn btn-dark w-100 mt-3"
                        href="car.php?id=<?= e($c['id_mobil']) ?>"
                    >
                        Detail & Booking
                    </a>

                </div>
            </div>
        </div>

    <?php endforeach; ?>

</div>

<?php if (!$cars): ?>
    <div class="alert alert-info mt-3">
        Mobil tidak ditemukan.
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
