<?php require 'config.php';
require 'includes/functions.php';
require 'includes/midtrans.php';
verify_csrf();
require_login();

if (!function_exists('tgl_indo')) {
    function tgl_indo(?string $t, bool $jam = false): string
    {
        if (!$t) return '-';
        $ts = strtotime($t);
        if (!$ts) return '-';
        $bln = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return date('j', $ts) . ' ' . $bln[(int)date('n', $ts)] . ' ' . date('Y', $ts)
            . ($jam ? ', ' . date('H:i', $ts) . ' WIB' : '');
    }
}

$id = $_GET['id'] ?? '';
$st = $pdo->prepare("SELECT p.*, b.id_user, b.tgl_pinjam, b.tgl_kembali, m.nama_mobil
    FROM payment p
    JOIN booking b ON b.id_booking=p.id_booking
    JOIN mobil m ON m.id_mobil=b.id_mobil
    WHERE p.id_payment=? AND b.id_user=?");
$st->execute([$id, $_SESSION['user']['id_user']]);
$p = $st->fetch();
if (!$p) exit('Pembayaran tidak ditemukan.');

// Tombol simulasi hanya berlaku selama Midtrans belum dikonfigurasi
if (!midtrans_aktif() && isset($_POST['simulate']) && $p['status_transaksi'] === 'pending') {
    terapkan_status($pdo, $id, $_POST['simulate'] === 'success' ? 'settlement' : 'deny');
    redirect('payment_result.php?id=' . $id);
}
sinkron_pembayaran($pdo, $p);
$st->execute([$id, $_SESSION['user']['id_user']]);
$p = $st->fetch();

// Waktu booking diambil dari id booking (format B + yymmddHHMMSS + acak); cadangan: waktu payment dibuat
$waktuBooking = null;
if (preg_match('/^[A-Z](\d{12})/', (string)$p['id_booking'], $mm)) {
    $d = DateTime::createFromFormat('ymdHis', $mm[1], new DateTimeZone('Asia/Jakarta'));
    if ($d) $waktuBooking = $d->format('Y-m-d H:i:s');
}
if (!$waktuBooking) $waktuBooking = $p['tgl_payment'];

$namaMetode = [
    'bca_va' => 'Virtual Account BCA', 'bni_va' => 'Virtual Account BNI', 'bri_va' => 'Virtual Account BRI',
    'permata_va' => 'Virtual Account Permata', 'echannel' => 'Mandiri Bill Payment',
    'bank_transfer' => 'Transfer Bank', 'gopay' => 'GoPay',
    'qris' => 'QRIS / GoPay', 'credit_card' => 'Kartu Kredit/Debit', 'cstore' => 'Gerai (Indomaret/Alfamart)',
    'shopeepay' => 'ShopeePay', 'akulaku' => 'Akulaku', 'simulasi' => 'Simulasi',
];
if ($p['method']) {
    $metode = $namaMetode[$p['method']] ?? ucwords(str_replace('_', ' ', $p['method']));
} else {
    $metode = $p['status_transaksi'] === 'pending' ? 'Belum dipilih' : '-';
}

$s = $p['status_transaksi'];
$berhasil = in_array($s, ['settlement', 'capture'], true);
$gagal = in_array($s, ['deny', 'cancel', 'expire'], true);
$labelStatus = [
    'settlement' => 'Berhasil', 'capture' => 'Berhasil', 'pending' => 'Menunggu pembayaran',
    'deny' => 'Ditolak', 'cancel' => 'Dibatalkan', 'expire' => 'Kedaluwarsa', 'refund' => 'Dikembalikan',
][$s] ?? $s;
$kelas = $berhasil ? 'ok' : ($gagal ? 'bad' : 'wait');

$page_title = 'Hasil Pembayaran';
require 'includes/header.php'; ?>
<style>
.trx-icon { width: 68px; height: 68px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
    font-size: 34px; font-weight: 700; margin: 0 auto 14px; }
.trx-icon.ok   { background: rgba(74, 222, 128, .15); color: #4ade80; }
.trx-icon.bad  { background: rgba(248, 113, 113, .15); color: #f87171; }
.trx-icon.wait { background: rgba(251, 191, 36, .15); color: #fbbf24; }
.trx-box { background: rgba(255, 255, 255, .05); border: 1px solid rgba(255, 255, 255, .08);
    border-radius: 16px; padding: 8px 22px; text-align: left; margin: 22px 0 18px; }
.trx-box h3 { font-size: 1.15rem; font-weight: 700; margin: 14px 0 6px; }
.trx-row { display: flex; justify-content: space-between; gap: 16px; padding: 13px 0;
    border-bottom: 1px solid rgba(255, 255, 255, .08); }
.trx-row:last-child { border-bottom: 0; }
.trx-row span:first-child { opacity: .7; }
.trx-row span:last-child { text-align: right; font-weight: 600; }
.trx-row .ok { color: #4ade80; } .trx-row .bad { color: #f87171; } .trx-row .wait { color: #fbbf24; }
</style>
<div class="card form-card">
    <div class="card-body p-4 text-center">
        <div class="trx-icon <?= $kelas ?>"><?= $berhasil ? '&#10003;' : ($gagal ? '&#10005;' : '&#8987;') ?></div>
        <h2 class="fw-bold">
            <?= $berhasil ? 'Pembayaran Berhasil' : ($gagal ? 'Pembayaran Tidak Berhasil' : 'Menunggu Pembayaran') ?>
        </h2>
        <p class="muted mb-0">
            <?= $berhasil ? 'Pembayaran kamu telah terverifikasi.' : ($gagal ? 'Transaksi ini tidak dapat diselesaikan.' : 'Selesaikan pembayaran untuk mengonfirmasi booking.') ?>
        </p>

        <div class="trx-box">
            <h3>Detail Transaksi</h3>
            <div class="trx-row"><span>Mobil</span><span><?= e($p['nama_mobil']) ?></span></div>
            <div class="trx-row"><span>Tanggal Rental</span><span><?= e(tgl_indo($p['tgl_pinjam'])) ?></span></div>
            <div class="trx-row"><span>Tanggal Pengembalian</span><span><?= e(tgl_indo($p['tgl_kembali'])) ?></span></div>
            <div class="trx-row"><span>Waktu Booking</span><span><?= e(tgl_indo($waktuBooking, true)) ?></span></div>
            <div class="trx-row"><span>Metode Pembayaran</span><span><?= e($metode) ?></span></div>
            <div class="trx-row"><span>Total Harga</span><span><?= rupiah($p['gross_amount']) ?></span></div>
            <div class="trx-row"><span>Status</span><span class="<?= $kelas ?>"><?= e($labelStatus) ?></span></div>
        </div>

        <?php if ($s === 'pending' && !midtrans_aktif()): ?>
            <p class="muted">Pilih hasil transaksi untuk menguji alur aplikasi.</p>
            <form method="post" class="d-flex gap-2"><?= csrf_field() ?><button name="simulate" value="success" class="btn btn-success w-50">Simulasikan berhasil</button><button name="simulate" value="failed" class="btn btn-outline-danger w-50">Simulasikan gagal</button></form>
        <?php elseif ($s === 'pending'): ?>
            <?php if ($p['redirect_url']): ?><a class="btn btn-warning w-100" href="<?= e($p['redirect_url']) ?>">Lanjutkan pembayaran</a><?php endif; ?>
            <a class="btn btn-dark w-100 mt-2" href="payment_result.php?id=<?= e($id) ?>">Cek status</a>
        <?php elseif ($gagal): ?>
            <a href="payment.php?booking=<?= e($p['id_booking']) ?>" class="btn btn-warning w-100">Coba bayar lagi</a>
        <?php else: ?>
            <a href="index.php" class="btn btn-warning w-100">Kembali ke Beranda</a>
        <?php endif; ?>
        <a href="history.php" class="btn btn-dark w-100 mt-2">Lihat booking saya</a>
    </div>
</div><?php require 'includes/footer.php'; ?>