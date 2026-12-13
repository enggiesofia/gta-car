
<?php
require 'config.php';
require 'includes/functions.php';

// Ambil ID mobil
$id = $_GET['id'] ?? '';

$st = $pdo->prepare("
    SELECT * FROM mobil
    WHERE id_mobil = ?
    LIMIT 1
");
$st->execute([$id]);
$c = $st->fetch();

if (!$c) {
    http_response_code(404);
    exit('Mobil tidak ditemukan');
}

// ========================================
// MENENTUKAN LOKASI FOTO MOBIL
// ========================================

$image = trim((string)($c['image'] ?? ''));

if ($image !== '') {

    // Jika database sudah menyimpan path lengkap
    if (
        strpos($image, 'uploads/') === 0 ||
        filter_var($image, FILTER_VALIDATE_URL)
    ) {
        $image_src = $image;

    } else {
        // Jika database hanya menyimpan nama file
        $image_src = 'uploads/mobil/' . basename($image);
    }

} else {
    $image_src = 'https://placehold.co/1000x600?text=Car';
}

$page_title = $c['nama_mobil'];

// ========================================
// MENGAMBIL ULASAN PELANGGAN
// ========================================

$reviewsQuery = $pdo->prepare("
    SELECT r.*, u.nama_user
    FROM review r
    JOIN users u ON u.id_user = r.id_user
    WHERE r.id_mobil = ?
    ORDER BY r.id_review DESC
");

$reviewsQuery->execute([$c['id_mobil']]);
$reviews = $reviewsQuery->fetchAll();

// ========================================
// CEK HAK MEMBERIKAN ULASAN
// ========================================

$can_review = false;
$already_reviewed = false;

if (is_logged_in()) {

    $user_id = $_SESSION['user']['id_user'];

    // Cek riwayat booking
    $check = $pdo->prepare("
        SELECT COUNT(*)
        FROM booking
        WHERE id_user = ?
        AND id_mobil = ?
        AND status IN (
            'menunggu',
            'dikonfirmasi',
            'berlangsung',
            'selesai'
        )
    ");

    $check->execute([
        $user_id,
        $c['id_mobil']
    ]);

    $can_review = $check->fetchColumn() > 0;

    // Cek apakah sudah pernah memberikan ulasan
    $check = $pdo->prepare("
        SELECT COUNT(*)
        FROM review
        WHERE id_user = ?
        AND id_mobil = ?
    ");

    $check->execute([
        $user_id,
        $c['id_mobil']
    ]);

    $already_reviewed = $check->fetchColumn() > 0;
}

require 'includes/header.php';
?>

<!-- ========================================
     DETAIL MOBIL
======================================== -->

<div class="row g-4 align-items-start">

    <div class="col-lg-7">

        <img
            class="w-100 rounded-4"
            style="max-height:430px; object-fit:cover;"
            src="<?= e($image_src) ?>"
            alt="<?= e($c['nama_mobil']) ?>"
            onerror="this.onerror=null; this.src='https://placehold.co/1000x600?text=Car';"
        >

    </div>

    <div class="col-lg-5">

        <span class="badge <?= $c['status'] === 'available' ? 'text-bg-success' : 'text-bg-secondary' ?>">
            <?= e($c['status']) ?>
        </span>

        <h1 class="fw-bold mt-2">
            <?= e($c['nama_mobil']) ?>
        </h1>

        <p class="muted">
            <?= e($c['brand']) ?> •
            <?= e($c['tahun']) ?> •
            <?= e($c['kategori']) ?>
        </p>

        <h3 class="price">
            <?= rupiah($c['harga_perhari']) ?>
            <small class="text-muted fs-6">/ hari</small>
        </h3>

        <hr>

        <div class="row">

            <div class="col-6 mb-3">
                Bahan bakar:
                <?= e($c['fuel']) ?>
            </div>

            <div class="col-6 mb-3">
                Seats:
                <?= e($c['kursi']) ?> kursi
            </div>

            <div class="col-6">
                ⚙ <?= e($c['transmisi']) ?>
            </div>

        </div>

        <!-- BOOKING TANPA DRIVER -->

        <?php if ($c['status'] === 'available'): ?>

            <a
                class="btn btn-warning btn-lg w-100 mt-4"
                href="booking.php?id=<?= urlencode($c['id_mobil']) ?>"
            >
                Booking sekarang
            </a>

            <!-- BOOKING DENGAN DRIVER -->

            <a
                class="btn btn-outline-gold btn-lg w-100 mt-3"
                href="drivers.php?car_id=<?= urlencode($c['id_mobil']) ?>"
            >
                Booking dengan Driver
            </a>

        <?php else: ?>

            <div class="alert alert-secondary mt-4">
                Mobil sedang tidak tersedia untuk disewa.
            </div>

        <?php endif; ?>

    </div>

</div>


<!-- ========================================
     ULASAN PELANGGAN
======================================== -->

<div class="mt-5">

    <h3 class="fw-bold mb-4">
        Ulasan pelanggan
    </h3>

    <?php if (count($reviews) > 0): ?>

        <?php foreach ($reviews as $r): ?>

            <?php
            $nilai_rating = (int) explode('/', $r['rating'])[0];
            $nilai_rating = max(0, min(5, $nilai_rating));
            ?>

            <div class="card border-0 mb-3">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center flex-wrap">

                        <b>
                            <?= e($r['nama_user']) ?>
                        </b>

                        <span
                            class="fs-5"
                            style="letter-spacing:2px"
                        >

                            <span class="text-warning">
                                <?= str_repeat('★', $nilai_rating) ?>
                            </span>

                            <span style="color:#aaa">
                                <?= str_repeat('☆', 5 - $nilai_rating) ?>
                            </span>

                        </span>

                    </div>

                    <p class="mb-0 mt-2">
                        <?= e($r['komen']) ?>
                    </p>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="card border-0 mb-3">

            <div class="card-body muted">
                Belum ada ulasan untuk mobil ini.
            </div>

        </div>

    <?php endif; ?>


    <!-- ========================================
         TOMBOL TULIS ULASAN
    ======================================== -->

    <?php if (is_logged_in()): ?>

        <?php if ($can_review && !$already_reviewed): ?>

            <a
                class="btn btn-outline-dark mt-2"
                href="review.php?id=<?= urlencode($c['id_mobil']) ?>"
            >
                Tulis ulasan
            </a>

        <?php elseif ($already_reviewed): ?>

            <div class="alert alert-info mt-3">
                Kamu sudah memberikan ulasan untuk mobil ini.
            </div>

        <?php else: ?>

            <div class="alert alert-secondary mt-3">
                Ulasan hanya dapat diberikan oleh pelanggan
                yang telah menyelesaikan penyewaan mobil ini.
            </div>

        <?php endif; ?>

    <?php else: ?>

        <div class="alert alert-secondary mt-3">
            Login dan selesaikan penyewaan untuk memberikan ulasan.
        </div>

    <?php endif; ?>

</div>

<?php require 'includes/footer.php'; ?>
