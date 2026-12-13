<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_admin();

$count = fn(string $table) => $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();

$stats = [
    'Total Mobil'        => $count('mobil'),
    'Total Driver'       => $count('driver'),
    'Total Pengguna'     => $count('users'),
    'Total Booking'      => $count('booking'),
    'Pendapatan Dibayar' => $pdo->query("SELECT COALESCE(SUM(gross_amount),0) FROM payment WHERE status_transaksi IN ('settlement','capture')")->fetchColumn(),
];

$bookings = $pdo->query("
    SELECT b.id_booking, u.nama_user, m.nama_mobil, b.tgl_pinjam, b.tgl_kembali, b.total_harga, b.status
    FROM booking b
    JOIN users u ON b.id_user = u.id_user
    JOIN mobil m ON b.id_mobil = m.id_mobil
    ORDER BY b.tgl_pinjam DESC
    LIMIT 5
")->fetchAll();

$page_title = 'Dashboard Admin';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
    <div>
        <div class="eyebrow text-uppercase fw-bold small">Control Center</div>
        <h1 class="admin-title">Dashboard Admin</h1>
        <p class="muted">Panel administrator GTACAR.</p>
    </div>
    <span class="badge rounded-pill text-bg-dark border border-secondary p-2">Administrator</span>
</div>

<?php require '_nav.php'; ?>

<div class="row g-3 mb-4">
    <?php foreach ($stats as $label => $value): ?>
        <div class="col-6 col-lg">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="muted small"><?= e($label) ?></div>
                    <div class="stat-number"><?= $label === 'Pendapatan Dibayar' ? rupiah($value) : number_format($value) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card mb-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Booking Terbaru</h5>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th>Kode Booking</th><th>Pelanggan</th><th>Mobil</th><th>Tanggal</th><th>Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><?= e($b['id_booking']) ?></td>
                            <td><?= e($b['nama_user']) ?></td>
                            <td><?= e($b['nama_mobil']) ?></td>
                            <td><?= e($b['tgl_pinjam']) ?> - <?= e($b['tgl_kembali']) ?></td>
                            <td><?= rupiah($b['total_harga']) ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($b['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$bookings): ?>
                        <tr><td colspan="6" class="text-center muted">Belum ada booking.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="bookings.php" class="btn btn-gold">Kelola Semua Booking</a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>