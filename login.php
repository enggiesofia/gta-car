<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/google.php';
require_once 'includes/verifikasi.php';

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

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $cari = $pdo->prepare(
        "SELECT * FROM users WHERE lower(email) = lower(?) LIMIT 1"
    );
    $cari->execute([$email]);
    $user = $cari->fetch(PDO::FETCH_ASSOC);

    // Password hash; akun lama yang masih menyimpan password polos tetap bisa masuk lalu otomatis di-hash
    $legacy = $user && password_get_info($user['password'])['algo'] === null;
    $cocok = $user && ($legacy ? hash_equals((string)$user['password'], (string)$password): password_verify((string)$password, $user['password']));

    if ($cocok) {

        if ($legacy) {
            $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?")
                ->execute([password_hash((string)$password, PASSWORD_DEFAULT), $user['id_user']]);
        }

        if (!pg_bool($user['email_verified'] ?? false)) {
            $kirim = otp_kirim($pdo, strtolower($user['email']), 'login');
            if ($kirim['ok'] || $kirim['cooldown']) {
                $_SESSION['verif_email']  = strtolower($user['email']);
                $_SESSION['verif_tujuan'] = 'login';
                flash('Email akunmu belum diverifikasi. ' . $kirim['pesan'], 'warning');
                redirect('verifikasi_email.php');
            }
            $error = $kirim['pesan'];
        }
    }

    if ($cocok && $error === '') {

        unset($_SESSION['gagal_login']); // RESET: login berhasil, hitungan salah dikosongkan

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id_user' => $user['id_user'],
            'via' => $user['daftar_via'] ?? 'manual',
            'nama_user' => $user['nama_user'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        flash('Login berhasil. Selamat datang!');

        // Pengalihan berdasarkan role
        if ($user['role'] === 'admin') {
            redirect('admin/index.php');
        } else {
            redirect('index.php');
        }

    } elseif (!$cocok) {
        $error = 'Email atau password salah!';
        $_SESSION['gagal_login'] = ($_SESSION['gagal_login'] ?? 0) + 1; // RESET: hitung salah password
    }
}

$page_title = 'Login';
require_once 'includes/header.php';
?>

<div class="card form-card">
    <div class="card-body p-4 p-md-5">

        <h2 class="fw-bold">Selamat datang</h2>
        <p class="muted">Masuk ke akun GTACAR kamu.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if (($_SESSION['gagal_login'] ?? 0) >= 3): /* RESET: muncul setelah 3x salah */ ?>
            <div class="alert alert-warning">
                Sudah salah beberapa kali.
                <a href="lupa_password.php">Reset password lewat email</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <?= csrf_field() ?>

            <label class="form-label">Email</label>
            <input
                class="form-control mb-3"
                type="email"
                name="email"
                required
            >

            <label class="form-label">Password</label>
            <input
                class="form-control mb-3"
                type="password"
                name="password"
                required
            >

            <button
                type="submit"
                class="btn btn-dark w-100"
            >
                Login
            </button>

        </form>

        <?= tombol_google() ?>

        <p class="mt-3 mb-0">
            Belum punya akun?
            <a href="register.php">Daftar</a>
        </p>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>