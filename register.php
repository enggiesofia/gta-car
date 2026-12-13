<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/google.php';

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
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['no_hp_user'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!$name || !$email || !$phone || !$pass) {
        $error = 'Semua data wajib diisi!';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';

    } elseif (strlen($pass) < 8) {
        $error = 'Password minimal 8 karakter!';

    } else {

        try {

            $cek = $pdo->prepare(
                "SELECT id_user FROM users WHERE email = ?"
            );
            $cek->execute([$email]);

            if ($cek->fetch()) {
                $error = 'Email sudah terdaftar!';

            } else {

                $id = make_id('U');

                // Semua pendaftar otomatis menjadi pelanggan
                $sql = "INSERT INTO users
                    (id_user, nama_user, email, password, no_hp_user, role)
                    VALUES (?, ?, ?, ?, ?, 'pelanggan')";

                $register = $pdo->prepare($sql);

                $register->execute([
                    $id,
                    $name,
                    $email,
                    password_hash($pass, PASSWORD_DEFAULT),
                    $phone
                ]);

                flash('Registrasi berhasil. Silakan login.');
                redirect('login.php');
            }

        } catch (PDOException $e) {
            $error = 'Registrasi gagal. Periksa kembali data kamu.';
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
            Daftar untuk mulai memesan mobil.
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
