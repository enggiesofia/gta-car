
<?php
require 'config.php';
require 'includes/functions.php';
require 'includes/midtrans.php';

require_login();
sinkron_user($pdo, $_SESSION['user']['id_user']);

// Mengambil booking, mobil, driver, dan informasi pembayaran
$st = $pdo->prepare("
    SELECT
        b.*,
        m.nama_mobil,
        d.nama_driver,
        p.status_transaksi,
        p.method
    FROM booking b
    JOIN mobil m
        ON m.id_mobil = b.id_mobil
    LEFT JOIN driver d
        ON d.id_driver = b.id_driver
    LEFT JOIN payment p
        ON p.id_payment = (
            SELECT id_payment FROM payment
            WHERE id_booking = b.id_booking
            ORDER BY tgl_payment DESC LIMIT 1
        )
    WHERE b.id_user = ?
    ORDER BY b.tgl_pinjam DESC
");

$st->execute([$_SESSION['user']['id_user']]);
$rows = $st->fetchAll();

$page_title = 'Booking Saya';

require 'includes/header.php';
?>

<h1 class="fw-bold mb-4">Booking saya</h1>

<div class="table-wrap">

    <table class="table">

        <thead>
            <tr>
                <th>Kode</th>
                <th>Mobil</th>
                <th>Driver</th>
                <th>Tanggal</th>
                <th>Total</th>
                <th>Status booking</th>
                <th>Pembayaran</th>
                <th></th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($rows as $r): ?>

                <tr>

                    <!-- Kode Booking -->
                    <td>
                        <?= e($r['id_booking']) ?>
                    </td>

                    <!-- Nama Mobil -->
                    <td>
                        <?= e($r['nama_mobil']) ?>
                    </td>

                    <!-- Nama Driver -->
                    <td>
                        <?php if (!empty($r['nama_driver'])): ?>

                            <span class="text-warning fw-semibold">
                                <?= e($r['nama_driver']) ?>
                            </span>

                        <?php else: ?>

                            <span class="muted">
                                Tanpa Driver
                            </span>

                        <?php endif; ?>
                    </td>

                    <!-- Tanggal Penyewaan -->
                    <td>
                        <?= e($r['tgl_pinjam']) ?>
                        –
                        <?= e($r['tgl_kembali']) ?>
                    </td>

                    <!-- Total Harga -->
                    <td>
                        <?= rupiah($r['total_harga']) ?>
                    </td>

                    <!-- Status Booking -->
                    <td>
                        <?= e($r['status']) ?>
                    </td>

                    <!-- Status Pembayaran -->
                    <td>
                        <?= e($r['status_transaksi'] ?? 'belum bayar') ?>
                    </td>

                    <td>
                        <?php if ($r['status'] === 'menunggu'): ?>
                            <a class="btn btn-sm btn-gold" href="payment.php?booking=<?= e($r['id_booking']) ?>">Bayar</a>
                        <?php endif; ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

    <?php if (empty($rows)): ?>
        <p class="muted">Belum ada booking.</p>
    <?php endif; ?>

</div>

<?php require 'includes/footer.php'; ?>
