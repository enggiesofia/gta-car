<?php
require_once 'config.php';
require_once 'includes/functions.php';

if (is_logged_in()) redirect('index.php');

$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$valid = false;
$email = '';
$error = '';

try {
    if (preg_match('/^[0-9a-f]{64}$/', $token)) {
        $st = $pdo->prepare("SELECT email FROM reset_password WHERE token_hash = ? AND kedaluwarsa > now()");
        $st->execute([hash('sha256', $token)]);
        $row = $st->fetch();
        if ($row) {
            $valid = true;
            $email = $row['email'];
        }
    }

    if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $baru  = $_POST['password_baru'] ?? '';
        $ulang = $_POST['password_ulang'] ?? '';

        if (strlen($baru) < 8) {
            $error = 'Password minimal 8 karakter!';
        } elseif ($baru !== $ulang) {
            $error = 'Konfirmasi password tidak sama.';
        } else {
            // Lewat link email berarti pemilik email terbukti -> email ikut ditandai terverifikasi
            $pdo->prepare("UPDATE users SET password = ?, email_verified = true WHERE lower(email) = ?")
                ->execute([password_hash($baru, PASSWORD_DEFAULT), $email]);
            $pdo->prepare("DELETE FROM reset_password WHERE email = ?")->execute([$email]);

            unset($_SESSION['gagal_login']);
            flash('Password berhasil diubah. Silakan login dengan password baru.');
            redirect('login.php');
        }
    }
} catch (PDOException $e) {
    error_log('Reset password: ' . $e->getMessage());
    $error = 'Terjadi kesalahan. Coba lagi.';
}

$page_title = 'Reset Password';
require_once 'includes/header.php';
?>

<div class="card form-card">
    <div class="card-body p-4 p-md-5">

        <?php if (!$valid): ?>

            <h2 class="fw-bold">Link tidak berlaku</h2>
            <p class="muted">
                Link reset password ini tidak valid atau sudah kedaluwarsa.
                Silakan minta link yang baru.
            </p>
            <a href="lupa_password.php" class="btn btn-warning w-100">Minta link baru</a>

        <?php else: ?>

            <h2 class="fw-bold">Password baru</h2>
            <p class="muted">Buat password baru untuk akun <b><?= e($email) ?></b>.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="reset_password.php">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <label class="form-label">Password baru</label>
                <input type="password" class="form-control mb-3" name="password_baru"
                       minlength="8" autocomplete="new-password" required autofocus>

                <label class="form-label">Konfirmasi password baru</label>
                <input type="password" class="form-control mb-3" name="password_ulang"
                       minlength="8" autocomplete="new-password" required>

                <button type="submit" class="btn btn-warning w-100">Simpan password</button>
            </form>

        <?php endif; ?>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
