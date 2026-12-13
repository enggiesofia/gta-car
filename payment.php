<?php
require 'config.php';
require 'includes/functions.php';
require 'includes/midtrans.php';
require_login();
verify_csrf();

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

$id = $_GET['booking'] ?? '';
$st = $pdo->prepare("SELECT b.*,m.nama_mobil FROM booking b JOIN mobil m ON m.id_mobil=b.id_mobil WHERE b.id_booking=? AND b.id_user=?");
$st->execute([$id, $_SESSION['user']['id_user']]);
$b = $st->fetch();
if (!$b) exit('Booking tidak ditemukan.');

$cek = $pdo->prepare("SELECT * FROM payment WHERE id_booking=? AND status_transaksi='pending'");
$cek->execute([$id]);
foreach ($cek->fetchAll() as $old) sinkron_pembayaran($pdo, $old);
$st->execute([$id, $_SESSION['user']['id_user']]);
$b = $st->fetch();
if ($b['status'] !== 'menunggu') {
    flash('Booking ini tidak sedang menunggu pembayaran.', 'info');
    redirect('history.php');
}

$error = '';
$daftarMetode = metode_tersedia();
$pilih = is_string($_POST['metode'] ?? null) ? $_POST['metode'] : array_key_first($daftarMetode);
if (!isset($daftarMetode[$pilih])) $pilih = array_key_first($daftarMetode);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($b['tgl_pinjam'] < date('Y-m-d')) {
        $error = 'Tanggal pinjam sudah lewat. Buat booking baru.';
    } else {
        $metode = is_string($_POST['metode'] ?? null) ? $_POST['metode'] : '';
        if (!isset($daftarMetode[$metode])) {
            $error = 'Pilih metode pembayaran terlebih dahulu.';
        } else {
            $u = $pdo->prepare("SELECT nama_user,email FROM users WHERE id_user=?");
            $u->execute([$_SESSION['user']['id_user']]);
            $p = buat_pembayaran($pdo, $b, $u->fetch(), $metode);
            if ($p) redirect($p['redirect_url'] ?: 'payment_result.php?id=' . $p['id_payment']);
            $error = 'Gagal menghubungi Midtrans.' . (!empty($GLOBALS['midtrans_err']) ? ' [' . $GLOBALS['midtrans_err'] . ']' : '');
        }
    }
}

$waktuBooking = null;
if (preg_match('/^[A-Z](\d{12})/', (string)$b['id_booking'], $mm)) {
    $d = DateTime::createFromFormat('ymdHis', $mm[1], new DateTimeZone('Asia/Jakarta'));
    if ($d) $waktuBooking = $d->format('Y-m-d H:i:s');
}

$page_title = 'Pembayaran';
require 'includes/header.php'; ?>
<div class="card form-card">
    <div class="card-body p-4">
        <h2 class="fw-bold text-center">Pembayaran</h2>
        <p class="muted text-center mb-0">Periksa detail booking sebelum membayar.</p>

        <div class="trx-box">
            <h3>Detail Booking</h3>
            <div class="trx-row"><span>Mobil</span><span><?= e($b['nama_mobil']) ?></span></div>
            <div class="trx-row"><span>Tanggal Rental</span><span><?= e(tgl_indo($b['tgl_pinjam'])) ?></span></div>
            <div class="trx-row"><span>Tanggal Pengembalian</span><span><?= e(tgl_indo($b['tgl_kembali'])) ?></span></div>
            <?php if ($waktuBooking): ?>
            <div class="trx-row"><span>Waktu Booking</span><span><?= e(tgl_indo($waktuBooking, true)) ?></span></div>
            <?php endif; ?>
            <details class="metode-dd" id="metode-dd">
                <summary class="trx-row">
                    <span>Metode Pembayaran</span>
                    <span><b id="metode-terpilih"><?= e($daftarMetode[$pilih]['label']) ?></b><i class="chev"></i></span>
                </summary>
                <div class="metode-list">
                    <?php foreach ($daftarMetode as $kunci => $m): ?>
                        <label class="metode-opt">
                            <input type="radio" form="form-bayar" name="metode" value="<?= e($kunci) ?>" data-label="<?= e($m['label']) ?>" <?= $kunci === $pilih ? 'checked' : '' ?>>
                            <span class="kotak"><span class="titik"></span>
                                <span><span class="nama"><?= e($m['label']) ?></span><span class="ket"><?= e($m['desc']) ?></span></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </details>
            <div class="trx-row"><span>Total Harga</span><span class="price"><?= rupiah($b['total_harga']) ?></span></div>
        </div>

        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" id="form-bayar"><?= csrf_field() ?>
            <button class="btn btn-warning w-100">Bayar sekarang</button>
        </form>
    </div>
</div>
<script>
document.querySelectorAll('input[name="metode"]').forEach(function (r) {
    r.addEventListener('change', function () {
        document.getElementById('metode-terpilih').textContent = r.dataset.label;
        document.getElementById('metode-dd').open = false;
    });
});
</script>
<?php require 'includes/footer.php'; ?>