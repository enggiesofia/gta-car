<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_login();

define('SKIP_DATA_CHECK', true);

if (($_SESSION['user']['role'] ?? '') === 'admin') {
    redirect('admin/index.php');
}
if (data_diri_lengkap()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $hp = normalisasi_hp(trim($_POST['no_hp_user'] ?? ''));
    if ($hp === null) {
        $error = 'Nomor HP tidak valid. Contoh: 08123456789';
    } else {
        try {
            $pdo->prepare("UPDATE users SET no_hp_user = ? WHERE id_user = ?")
                ->execute([$hp, $_SESSION['user']['id_user']]);
            $_SESSION['hp_ok'] = $_SESSION['user']['id_user'];
            flash('Data diri tersimpan. Selamat datang, ' . ($_SESSION['user']['nama_user'] ?? '') . '!');
            redirect('index.php');
        } catch (PDOException $e) {
            error_log('Lengkapi data: ' . $e->getMessage());
            $error = 'Gagal menyimpan data, coba lagi.';
        }
    }
}

$page_title = 'Lengkapi Data';
require_once 'includes/header.php';
?>
<div class="card form-card">
    <div class="card-body p-4 p-md-5">
        <h2 class="fw-bold">Satu langkah lagi</h2>
        <p class="muted">
            Halo, <?= e($_SESSION['user']['nama_user'] ?? '') ?>! Lengkapi nomor HP kamu
            supaya kami bisa menghubungi kamu untuk konfirmasi pesanan.
        </p>
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="lengkapi_data.php">
            <?= csrf_field() ?>
            <label class="form-label">Nomor HP</label>
            <input
                type="tel"
                class="form-control mb-3"
                name="no_hp_user"
                inputmode="numeric"
                placeholder="08123456789"
                value="<?= e($_POST['no_hp_user'] ?? '') ?>"
                required
            >
            <button type="submit" class="btn btn-warning w-100">
                Simpan &amp; lanjut
            </button>
        </form>
        <p class="mt-3 mb-0">
            <a href="logout.php">Keluar</a>
        </p>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>