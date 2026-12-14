<?php
require_once 'config.php';
require_once 'includes/functions.php';

require_login();

// Hanya untuk akun yang memang belum punya nomor HP
if (empty($_SESSION['perlu_hp'])) {
    redirect('index.php');
}

$id_user = $_SESSION['user']['id_user'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // buang spasi, strip, dan kurung; sisakan angka dan tanda + di depan
    $hp = preg_replace('/[\s\-().]/', '', trim($_POST['no_hp_user'] ?? ''));

    if (!preg_match('/^\+?[0-9]{9,15}$/', $hp)) {
        $error = 'Nomor HP tidak valid. Contoh: 081234567890';
    } else {
        $pdo->prepare("UPDATE users SET no_hp_user = ? WHERE id_user = ?")->execute([$hp, $id_user]);
        unset($_SESSION['perlu_hp']);
        flash('Nomor HP tersimpan. Selamat datang!');
        redirect(($_SESSION['user']['role'] ?? '') === 'admin' ? 'admin/index.php' : 'index.php');
    }
}

$page_title = 'Lengkapi Data';
require_once 'includes/header.php';
?>

<div class="card form-card">
    <div class="card-body p-4 p-md-5">

        <h2 class="fw-bold">Lengkapi data</h2>
        <p class="muted">
            Halo, <?= e($_SESSION['user']['nama_user']) ?>. Masukkan nomor HP aktif
            untuk melanjutkan. Nomor ini dipakai untuk keperluan booking.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="lengkapi_hp.php">
            <?= csrf_field() ?>

            <label class="form-label">Nomor HP</label>
            <input type="tel" class="form-control mb-3" name="no_hp_user" placeholder="081234567890" inputmode="tel" required autofocus>

            <button type="submit" class="btn btn-warning w-100">Simpan dan lanjut</button>
        </form>

        <p class="mt-3 mb-0"><a href="logout.php">Batal dan keluar</a></p>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
