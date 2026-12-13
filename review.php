
<?php
require 'config.php';
require 'includes/functions.php';

verify_csrf();
require_login();

$id = $_GET['id'] ?? '';
$user_id = $_SESSION['user']['id_user'];

// Ambil data mobil
$st = $pdo->prepare("
    SELECT * FROM mobil
    WHERE id_mobil = ?
");
$st->execute([$id]);
$car = $st->fetch();

if (!$car) {
    exit('Mobil tidak ditemukan.');
}

// Cek apakah user sudah menyelesaikan booking mobil ini
$st = $pdo->prepare("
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
$st->execute([$user_id, $id]);

$eligible = $st->fetchColumn() > 0;

// Cek apakah user sudah pernah memberikan ulasan
$st = $pdo->prepare("
    SELECT COUNT(*)
    FROM review
    WHERE id_user = ?
    AND id_mobil = ?
");
$st->execute([$user_id, $id]);

$already_reviewed = $st->fetchColumn() > 0;

$error = '';

if (!$eligible) {
    $error = 'Kamu hanya bisa memberikan ulasan setelah menyelesaikan penyewaan mobil ini.';
} elseif ($already_reviewed) {
    $error = 'Kamu sudah pernah memberikan ulasan untuk mobil ini.';
}

// Proses pengiriman ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {

    $rating = $_POST['rating'] ?? '';
    $komen = trim($_POST['komen'] ?? '');

    if (!in_array($rating, [
        '1/5', '2/5', '3/5', '4/5', '5/5'
    ], true)) {

        $error = 'Rating tidak valid.';

    } elseif ($komen === '') {

        $error = 'Komentar wajib diisi.';

    } else {

        // Simpan ulasan
        $ins = $pdo->prepare("
            INSERT INTO review
            (id_review, id_user, id_mobil, rating, komen)
            VALUES (?, ?, ?, ?, ?)
        ");

        $ins->execute([
            make_id('R'),
            $user_id,
            $id,
            $rating,
            mb_substr($komen, 0, 200)
        ]);

        flash('Ulasan berhasil dikirim.');

        redirect('car.php?id=' . urlencode($id));
    }
}

$page_title = 'Ulasan';

require 'includes/header.php';
?>

<div class="card form-card">
    <div class="card-body p-4">

        <h3 class="fw-bold mb-3">
            Ulasan <?= e($car['nama_mobil']) ?>
        </h3>

        <?php if ($error): ?>

            <div class="alert alert-warning">
                <?= e($error) ?>
            </div>

            <a href="car.php?id=<?= urlencode($id) ?>"
               class="btn btn-outline-dark w-100">
                Kembali ke detail mobil
            </a>

        <?php else: ?>

            <p class="muted mb-3">
                Bagikan pengalamanmu setelah menyewa mobil ini.
            </p>

            <form method="post">

                <?= csrf_field() ?>

                <label class="form-label">
                    Rating
                </label>

                <select name="rating"
                        class="form-select mb-3"
                        required>

                    <option value="5/5">★★★★★ - Sangat baik</option>
                    <option value="4/5">★★★★ - Baik</option>
                    <option value="3/5">★★★ - Cukup</option>
                    <option value="2/5">★★ - Kurang</option>
                    <option value="1/5">★ - Buruk</option>

                </select>

                <label class="form-label">
                    Komentar
                </label>

                <textarea
                    name="komen"
                    maxlength="200"
                    class="form-control mb-3"
                    placeholder="Tuliskan pengalamanmu menyewa mobil ini..."
                    required
                ></textarea>

                <button class="btn btn-warning w-100">
                    Kirim ulasan
                </button>

            </form>

        <?php endif; ?>

    </div>
</div>

<?php require 'includes/footer.php'; ?>
