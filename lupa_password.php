<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/mailer.php';

if (is_logged_in()) redirect('index.php');

$info = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } else {
        try {
            // Jawaban selalu sama, supaya orang lain tidak bisa menebak email mana yang terdaftar
            $info = 'Jika email itu terdaftar, link reset password sudah kami kirim. Cek inbox dan folder spam.';

            // jeda 60 detik antar permintaan untuk email yang sama
            $st = $pdo->prepare("SELECT 1 FROM reset_password WHERE email = ? AND terakhir_kirim > now() - interval '60 seconds'");
            $st->execute([$email]);

            if (!$st->fetch()) {
                $u = $pdo->prepare("SELECT id_user FROM users WHERE lower(email) = ? LIMIT 1");
                $u->execute([$email]);

                if ($u->fetch()) {
                    $token = bin2hex(random_bytes(32));

                    $pdo->prepare(
                        "INSERT INTO reset_password (email, token_hash, kedaluwarsa, terakhir_kirim)
                         VALUES (?, ?, now() + interval '15 minutes', now())
                         ON CONFLICT (email) DO UPDATE SET
                            token_hash = EXCLUDED.token_hash,
                            kedaluwarsa = EXCLUDED.kedaluwarsa,
                            terakhir_kirim = now()"
                    )->execute([$email, hash('sha256', $token)]);

                    $link = app_base() . '/reset_password.php?token=' . $token;

                    $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto">'
                        . '<h2>Reset password GTACAR</h2>'
                        . '<p>Kami menerima permintaan untuk mengganti password akunmu. Klik tombol di bawah untuk membuat password baru:</p>'
                        . '<p><a href="' . e($link) . '" style="background:#ffc107;color:#000;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold">Buat password baru</a></p>'
                        . '<p>Link berlaku 15 menit dan hanya bisa dipakai sekali. Kalau kamu tidak merasa meminta reset, abaikan email ini, passwordmu tidak berubah.</p></div>';

                    if (!kirim_email($email, 'Reset password GTACAR', $html,
                        "Buka link ini untuk membuat password baru (berlaku 15 menit): $link")) {
                        error_log('Reset password: email gagal dikirim ke ' . $email);
                    }
                }
            }
        } catch (PDOException $e) {
            error_log('Lupa password: ' . $e->getMessage());
            $info = '';
            $error = 'Terjadi kesalahan. Coba lagi sebentar lagi.';
        }
    }
}

$page_title = 'Lupa Password';
require_once 'includes/header.php';
?>

<div class="card form-card">
    <div class="card-body p-4 p-md-5">

        <h2 class="fw-bold">Lupa password</h2>
        <p class="muted">
            Masukkan email akunmu. Kami akan mengirim link untuk membuat password baru.
        </p>

        <?php if ($info): ?>
            <div class="alert alert-success"><?= e($info) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="lupa_password.php">
            <?= csrf_field() ?>

            <label class="form-label">Email</label>
            <input type="email" class="form-control mb-3" name="email" required autofocus>

            <button type="submit" class="btn btn-warning w-100">Kirim link reset</button>
        </form>

        <p class="mt-3 mb-0"><a href="login.php">Kembali ke login</a></p>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
