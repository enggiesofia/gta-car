<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/verifikasi.php';

if (is_logged_in()) redirect('index.php');

$email  = (string)($_SESSION['verif_email'] ?? '');
$tujuan = (string)($_SESSION['verif_tujuan'] ?? '');
if ($email === '' || !in_array($tujuan, ['daftar', 'login'], true)) {
    redirect('register.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'kirim_ulang') {
        $kirim = otp_kirim($pdo, $email, $tujuan);   // data pendaftaran lama tetap tersimpan
        flash($kirim['pesan'], $kirim['ok'] ? 'success' : 'warning');
        redirect('verifikasi_email.php');
    }

    if ($aksi === 'verifikasi') {
        $kode = preg_replace('/\D/', '', (string)($_POST['kode'] ?? ''));
        $hasil = strlen($kode) === 6
            ? otp_periksa($pdo, $email, $tujuan, $kode)
            : ['ok' => false, 'pesan' => 'Masukkan 6 digit kode.', 'data' => null];

        if (!$hasil['ok']) {
            $error = $hasil['pesan'];

        } elseif ($tujuan === 'daftar') {
            $d = $hasil['data'];
            try {
                $cek = $pdo->prepare("SELECT 1 FROM users WHERE lower(email) = ?");
                $cek->execute([$email]);
                if ($cek->fetch()) {
                    $error = 'Email sudah terdaftar. Silakan login.';
                } elseif (empty($d['nama']) || empty($d['password'])) {
                    $error = 'Data pendaftaran hilang. Silakan daftar ulang.';
                } else {
                    $pdo->prepare("INSERT INTO users (id_user, nama_user, email, password, no_hp_user, role, email_verified)
                                   VALUES (?, ?, ?, ?, ?, 'pelanggan', true)")
                        ->execute([make_id('U'), $d['nama'], $email, $d['password'], $d['hp'] ?? '-']);
                    unset($_SESSION['verif_email'], $_SESSION['verif_tujuan']);
                    flash('Email terverifikasi, registrasi berhasil. Silakan login.');
                    redirect('login.php');
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Registrasi gagal. Coba daftar ulang.';
            }

        } else { // login: akun lama yang emailnya belum terverifikasi
            $pdo->prepare("UPDATE users SET email_verified = true WHERE lower(email) = lower(?)")->execute([$email]);
            unset($_SESSION['verif_email'], $_SESSION['verif_tujuan']);
            flash('Email terverifikasi. Silakan login.');
            redirect('login.php');
        }
    }
}

// Sembunyikan sebagian email: ab***@gmail.com
[$lokal, $domain] = explode('@', $email, 2) + [1 => ''];
$tampil = mb_substr($lokal, 0, 2) . str_repeat('*', max(1, mb_strlen($lokal) - 2)) . '@' . $domain;

$page_title = 'Verifikasi Email';
require_once 'includes/header.php';
?>

<div class="card form-card">
    <div class="card-body p-4 p-md-5">

        <h2 class="fw-bold">Verifikasi email</h2>
        <p class="muted">
            Kami mengirim kode 6 digit ke <b><?= e($tampil) ?></b>.
            Masukkan kodenya di bawah (berlaku <?= OTP_MENIT ?> menit).
            Cek folder spam kalau belum masuk.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="verifikasi_email.php">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="verifikasi">

            <label class="form-label">Kode verifikasi</label>
            <input class="form-control mb-3 text-center fs-3" style="letter-spacing:.4em"
                   type="text" name="kode" inputmode="numeric" pattern="[0-9]{6}"
                   maxlength="6" autocomplete="one-time-code" required autofocus>

            <button type="submit" class="btn btn-warning w-100">Verifikasi</button>
        </form>

        <form method="POST" action="verifikasi_email.php" class="mt-3">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="kirim_ulang">
            <button type="submit" class="btn btn-link p-0">Kirim ulang kode</button>
            <span class="muted small"> · salah email? <a href="register.php">Daftar ulang</a></span>
        </form>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
