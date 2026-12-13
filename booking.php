<?php
require 'config.php';
require 'includes/functions.php';

// Lokasi pengambilan sama untuk semua booking
define('LOKASI_AMBIL', 'Gedung A10 Teknik Informatika, Universitas Negeri Surabaya');

verify_csrf();
require_login();

// Ambil data mobil
$st = $pdo->prepare("
    SELECT * FROM mobil
    WHERE id_mobil = ? AND status = 'available'
");
$st->execute([$_GET['id'] ?? '']);
$car = $st->fetch();

if (!$car) {
    exit('Mobil tidak tersedia.');
}

$error = '';

// Cek apakah pelanggan memilih driver
$driver_id = $_POST['driver_id'] ?? $_GET['driver_id'] ?? '';
$driver = null;

if ($driver_id !== '') {
    $st = $pdo->prepare("
        SELECT * FROM driver
        WHERE id_driver = ? AND status = 'available'
    ");
    $st->execute([$driver_id]);
    $driver = $st->fetch();

    if (!$driver) {
        $error = 'Driver tidak tersedia atau sudah tidak aktif.';
    }
}

// Proses booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {

    $start = $_POST['tgl_pinjam'] ?? '';
    $end = $_POST['tgl_kembali'] ?? '';
    $loc = LOKASI_AMBIL;

    // Validasi tanggal
    $startDate = DateTime::createFromFormat('!Y-m-d', $start);
    $endDate = DateTime::createFromFormat('!Y-m-d', $end);

    if (
        !$startDate ||
        !$endDate ||
        $startDate->format('Y-m-d') !== $start ||
        $endDate->format('Y-m-d') !== $end ||
        $endDate <= $startDate ||
        $startDate < new DateTime('today') ||
        !$loc
    ) {
        $error = 'Tanggal kembali harus setelah tanggal pinjam, dan tanggal pinjam tidak boleh sebelum hari ini.';
    } else {

        $days = (int)$startDate->diff($endDate)->days;

        // Cek ketersediaan mobil
        $check = $pdo->prepare("
            SELECT COUNT(*)
            FROM booking
            WHERE id_mobil = ?
            AND status IN ('menunggu', 'dikonfirmasi', 'berlangsung')
            AND NOT (
                tgl_kembali <= ?
                OR tgl_pinjam >= ?
            )
        ");

        $check->execute([
            $car['id_mobil'],
            $start,
            $end
        ]);

        if ($check->fetchColumn() > 0) {

            $error = 'Mobil sudah dibooking pada rentang tanggal tersebut.';

        } else {

            // Cek ketersediaan driver jika dipilih
            if ($driver) {

                $checkDriver = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM booking
                    WHERE id_driver = ?
                    AND status IN ('menunggu', 'dikonfirmasi', 'berlangsung')
                    AND NOT (
                        tgl_kembali <= ?
                        OR tgl_pinjam >= ?
                    )
                ");

                $checkDriver->execute([
                    $driver['id_driver'],
                    $start,
                    $end
                ]);

                if ($checkDriver->fetchColumn() > 0) {
                    $error = 'Driver sudah memiliki jadwal booking pada tanggal tersebut.';
                }
            }

            if (!$error) {

                // Hitung total biaya mobil
                $total = $days * (int)$car['harga_perhari'];

                // Tambahkan biaya driver jika dipilih
                if ($driver) {
                    $total += $days * (int)$driver['daily_fee'];
                }

                // Buat kode booking
                $id = make_id('B');

                // Simpan booking beserta driver
                $ins = $pdo->prepare("
                    INSERT INTO booking (
                        id_booking,
                        id_user,
                        id_mobil,
                        id_driver,
                        tgl_pinjam,
                        tgl_kembali,
                        total_harga,
                        lokasi_ambil,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')
                ");

                $ins->execute([
                    $id,
                    $_SESSION['user']['id_user'],
                    $car['id_mobil'],
                    $driver ? $driver['id_driver'] : null,
                    $start,
                    $end,
                    $total,
                    $loc
                ]);

                redirect('payment.php?booking=' . $id);
            }
        }
    }
}

$page_title = 'Booking';

require 'includes/header.php';
?>

<div class="card form-card">
    <div class="card-body p-4">

        <h2 class="fw-bold">
            Booking <?= e($car['nama_mobil']) ?>
        </h2>

        <p class="price">
            <?= rupiah($car['harga_perhari']) ?> / hari
        </p>

        <?php if ($driver): ?>

            <div class="alert alert-success">
                <strong>Booking dengan Driver</strong>
                <br>
                Nama Driver: <?= e($driver['nama_driver']) ?>
                <br>
                Nomor HP: <?= e($driver['no_hp_driver']) ?>
                <br>
                Tarif Driver:
                <?= rupiah($driver['daily_fee']) ?> / hari
            </div>

        <?php else: ?>

            <div class="alert alert-secondary">
                Booking tanpa driver.
            </div>

        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <?= csrf_field() ?>

            <!-- Pertahankan pilihan driver -->
            <input
                type="hidden"
                name="driver_id"
                value="<?= e($driver_id) ?>"
            >

            <label class="form-label">
                Tanggal pinjam
            </label>

            <input
                class="form-control mb-3"
                type="date"
                name="tgl_pinjam"
                min="<?= date('Y-m-d') ?>"
                value="<?= e($_POST['tgl_pinjam'] ?? '') ?>"
                required
            >

            <label class="form-label">
                Tanggal kembali
            </label>

            <input
                class="form-control mb-3"
                type="date"
                name="tgl_kembali"
                min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                value="<?= e($_POST['tgl_kembali'] ?? '') ?>"
                required
            >

            <label class="form-label">
                Lokasi pengambilan
            </label>

            <input
                type="text"
                class="form-control mb-3"
                value="<?= e(LOKASI_AMBIL) ?>"
                readonly
            >

            <button class="btn btn-warning w-100">
                Lanjut ke pembayaran
            </button>

        </form>

    </div>
</div>

<?php require 'includes/footer.php'; ?>