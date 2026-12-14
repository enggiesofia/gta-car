
<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/google.php';
require_once 'includes/verifikasi.php';

// Jika sudah login
if (is_logged_in()) {
    if (($_SESSION['user']['role'] ?? '') === 'admin') {
        redirect('admin/index.php');
    } else {
        redirect('index.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $name = trim($_POST['nama_user'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['no_hp_user'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!$name || !$email || !$phone || !$pass) {
        $error = 'Semua data wajib diisi!';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';

    } elseif (strlen($pass) < 8) {
        $error = 'Password minimal 8 karakter!';

    } elseif ($msg = email_mencurigakan($email)) {
        $error = $msg;

    } else {

        try {

            $cek = $pdo->prepare(
                "SELECT id_user FROM users WHERE lower(email) = ?"
            );
            $cek->execute([$email]);

            if ($cek->fetch()) {
                $error = 'Email sudah terdaftar!';

            } else {

                // Akun BELUM dibuat. Data ditahan sementara sampai kode di email benar.
                $kirim = otp_kirim($pdo, $email, 'daftar', [
                    'nama'     => mb_substr($name, 0, 100),
                    'hp'       => mb_substr($phone, 0, 30),
                    'password' => password_hash($pass, PASSWORD_DEFAULT),
                ]);

                if ($kirim['ok'] || $kirim['cooldown']) {
                    $_SESSION['verif_email']  = $email;
                    $_SESSION['verif_tujuan'] = 'daftar';
                    flash($kirim['pesan'], $kirim['ok'] ? 'success' : 'warning');
                    redirect('verifikasi_email.php');
                }
                $error = $kirim['pesan'];
            }

        } catch (PDOException $e) {
            error_log('Register: ' . $e->getMessage());
            $error = 'Registrasi gagal: ' . $e->getMessage();
        }
    }
}

$page_title = 'Register';
require_once 'includes/header.php';
?>

<div class="card form-card">
    <div class="card-body p-4 p-md-5">

        <h2 class="fw-bold">Buat akun</h2>
        <p class="muted">
            Daftar untuk mulai memesan mobil. Kami akan mengirim kode verifikasi
            ke email kamu, jadi pakai email yang aktif.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <?= csrf_field() ?>

            <label class="form-label">Nama lengkap</label>
            <input
                type="text"
                class="form-control mb-3"
                name="nama_user"
                required
            >

            <label class="form-label">Email</label>
            <input
                type="email"
                class="form-control mb-3"
                name="email"
                required
            >

            <label class="form-label">Nomor HP</label>
            <input
                type="text"
                class="form-control mb-3"
                name="no_hp_user"
                required
            >

            <label class="form-label">Password</label>
            <input
                type="password"
                class="form-control mb-3"
                name="password"
                minlength="8"
                required
            >

            <button type="submit" class="btn btn-warning w-100">
                Daftar
            </button>

        </form>

        <?= tombol_google('Daftar dengan Google') ?>

        <p class="mt-3 mb-0">
            Sudah punya akun?
            <a href="login.php">Login</a>
        </p>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
