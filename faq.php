<?php
require 'config.php';
require 'includes/functions.php';

$page_title = 'FAQ';

$faq = [
    'Apa saja syarat untuk menyewa?' =>
        'Usia minimal 21 tahun, KTP, dan SIM A untuk penyewaan tanpa driver. Pastikan dokumen masih berlaku.',

    'Apakah bisa menyewa mobil dengan driver?' =>
        'Bisa. Pilih menu Booking dengan Driver pada halaman detail mobil, kemudian pilih driver yang tersedia. Biaya driver dihitung per hari dan ditambahkan ke total pembayaran.',

    'Metode pembayaran apa saja yang tersedia?' =>
        'Pembayaran dilakukan melalui Midtrans. Pilihan metode pembayaran akan ditampilkan pada halaman pembayaran.',

    'Bagaimana cara melihat riwayat booking?' =>
        'Buka menu Booking Saya untuk melihat daftar pemesanan mobil yang pernah kamu lakukan.',

    'Bagaimana jika ingin membatalkan booking?' =>
        'Silakan hubungi admin untuk mendapatkan bantuan terkait pembatalan pemesanan dan proses pengembalian dana jika diperlukan.',

    'Kenapa saya belum bisa memberikan ulasan?' =>
        'Ulasan hanya dapat diberikan oleh pengguna yang sudah pernah melakukan penyewaan mobil tersebut. Setiap pengguna hanya dapat memberikan satu ulasan untuk setiap mobil.',

    'Bagaimana cara mengganti password akun?' =>
        'Kamu dapat mengakses pengaturan akun melalui menu profil jika fitur pengaturan akun sudah tersedia.'
];

require 'includes/header.php';
?>

<h1 class="fw-bold mb-3">
    Pertanyaan yang Sering Diajukan
</h1>

<p class="muted mb-4">
    Temukan jawaban dari beberapa pertanyaan mengenai layanan GTACAR.
</p>

<div class="accordion" id="faq">

    <?php $i = 0; foreach ($faq as $q => $a): $i++; ?>

        <div class="accordion-item">

            <div class="accordion-header">

                <button
                    class="accordion-button collapsed fw-bold"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#f<?= $i ?>"
                    aria-expanded="false"
                    aria-controls="f<?= $i ?>"
                >
                    <?= e($q) ?>
                </button>

            </div>

            <div
                id="f<?= $i ?>"
                class="accordion-collapse collapse"
                data-bs-parent="#faq"
            >

                <div class="accordion-body">
                    <?= e($a) ?>
                </div>

            </div>

        </div>

    <?php endforeach; ?>

</div>

<?php require 'includes/footer.php'; ?>