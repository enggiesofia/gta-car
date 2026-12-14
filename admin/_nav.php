<?php
$halaman = basename($_SERVER['SCRIPT_NAME']);
$menu = [
    'index.php'    => 'Dashboard',
    'cars.php'     => 'Mobil',
    'drivers.php'  => 'Driver',
    'bookings.php' => 'Booking',
    'payments.php' => 'Pembayaran',
    'reviews.php'  => 'Ulasan',
    'users.php'    => 'Pengguna',
];
?>
<nav class="admin-nav">
    <?php foreach ($menu as $file => $label): ?>
        <a href="<?= $file ?>" class="<?= $halaman === $file ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</nav>