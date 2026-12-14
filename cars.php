<?php
require 'config.php';
require 'includes/functions.php';

$page_title = 'Daftar Mobil';

$q = $_GET['q'] ?? '';

$sort_options = [
    'rekomendasi' => ['Rekomendasi (rating tertinggi)', 'avg_rating DESC NULLS LAST, jumlah_review DESC, m.nama_mobil'],
    'kursi_desc'  => ['Kapasitas terbanyak',  'm.kursi DESC, m.nama_mobil'],
    'kursi_asc'   => ['Kapasitas tersedikit', 'm.kursi ASC, m.nama_mobil'],
    'harga_asc'   => ['Harga termurah',       'm.harga_perhari ASC, m.nama_mobil'],
    'harga_desc'  => ['Harga termahal',       'm.harga_perhari DESC, m.nama_mobil'],
    'tahun_desc'  => ['Tahun terbaru',        'm.tahun DESC, m.nama_mobil'],
    'tahun_asc'   => ['Tahun terlama',        'm.tahun ASC, m.nama_mobil'],
];
$sort = $_GET['sort'] ?? 'rekomendasi';
if (!isset($sort_options[$sort])) {
    $sort = 'rekomendasi';
}

// Rating rata-rata dari tabel review (kolom rating berformat '4/5')
$sql = "SELECT m.*,
               AVG(NULLIF(split_part(r.rating, '/', 1), '')::int) AS avg_rating,
               COUNT(r.id_review) AS jumlah_review
        FROM mobil m
        LEFT JOIN review r ON r.id_mobil = m.id_mobil
        WHERE m.status='available'";
$args = [];

if ($q) {
    $sql .= " AND (m.nama_mobil ILIKE ? OR m.kategori ILIKE ?)";
    $args[] = "%$q%";
    $args[] = "%$q%";
}

$sql .= " GROUP BY m.id_mobil ORDER BY " . $sort_options[$sort][1];

$st = $pdo->prepare($sql);
$st->execute($args);
$cars = $st->fetchAll();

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
        <select class="form-select" name="sort" aria-label="Urutkan">
            <?php foreach ($sort_options as $key => $opt): ?>
                <option value="<?= e($key) ?>"
                    <?= $sort === $key ? 'selected' : '' ?>>
                    <?= e($opt[0]) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-md-2">
        <button class="btn btn-dark w-100">Terapkan</button>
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

                    <div class="small mb-1">
                        <?php if ($c['jumlah_review'] > 0): ?>
                            <span style="color:#f5a623">★</span>
                            <?= number_format((float) $c['avg_rating'], 1) ?>
                            <span class="muted">(<?= (int) $c['jumlah_review'] ?> ulasan)</span>
                        <?php else: ?>
                            <span class="muted">Belum ada ulasan</span>
                        <?php endif; ?>
                    </div>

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