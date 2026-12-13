
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'Cara & Ketentuan Rental';

$langkah = [
    ['Daftar dan login', 'Buat akun dengan email dan nomor HP aktif.'],
    ['Pilih mobil', 'Buka menu Mobil, pakai filter tanggal, harga, kapasitas, atau brand.'],
    ['Isi form booking', 'Tentukan tanggal pinjam, tanggal kembali, lokasi ambil, dan driver jika perlu.'],
    ['Bayar', 'Selesaikan pembayaran lewat Midtrans. Status booking otomatis menjadi dikonfirmasi.'],
    ['Ambil mobil', 'Tunjukkan kode booking, KTP, dan SIM A saat pengambilan.'],
    ['Kembalikan dan beri ulasan', 'Setelah admin menandai rental selesai, beri bintang di menu Booking Saya.'],
];

$syarat = [
    'Penyewa' => [
        'Usia minimal 21 tahun.',
        'Wajib memiliki KTP dan SIM A yang masih berlaku (untuk lepas kunci).',
        'Mobil tidak boleh dipindahtangankan atau disewakan kembali.'
    ],
    'Sewa dan pembayaran' => [
        'Harga dihitung per hari, maksimal ' . MAKS_HARI . ' hari per booking.',
        'Booking baru pasti setelah pembayaran berhasil.',
        'Bahan bakar, tol, dan parkir ditanggung penyewa.'
    ],
    'Pembatalan' => [
        'Booking bisa dibatalkan sebelum rental berlangsung.',
        'Pengembalian dana untuk booking yang sudah dibayar diproses manual oleh admin.',
        'Booking hanya bisa diubah selama belum dibayar.'
    ],
    'Penggunaan kendaraan' => [
        'Keterlambatan pengembalian dikenakan biaya tambahan.',
        'Kerusakan atau kehilangan akibat kelalaian menjadi tanggung jawab penyewa.',
        'Dilarang untuk balapan atau kegiatan melanggar hukum.'
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="fw-bold">Cara Rental</h1>

<div class="row g-3 mb-5">
    <?php foreach ($langkah as $i => [$judul, $isi]): ?>
        <div class="col-md-4">
            <div class="stat">
                <div class="price fs-3"><?= $i + 1 ?></div>
                <h5 class="fw-bold"><?= e($judul) ?></h5>
                <p class="mb-0 muted"><?= e($isi) ?></p>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<h2 class="fw-bold">Ketentuan Rental</h2>

<div class="table-wrap">
    <?php foreach ($syarat as $judul => $list): ?>
        <h5 class="fw-bold mt-2"><?= e($judul) ?></h5>
        <ul>
            <?php foreach ($list as $s): ?>
                <li><?= e($s) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
