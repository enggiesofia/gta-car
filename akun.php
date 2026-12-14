<?php
require 'config.php';
require 'includes/functions.php';

require_login();
verify_csrf();

$id_user = $_SESSION['user']['id_user'];
$is_admin = ($_SESSION['user']['role'] ?? '') === 'admin';

$st = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
$st->execute([$id_user]);
$user = $st->fetch();

if (!$user) {
    redirect('logout.php');
}

$via_google = ($user['daftar_via'] ?? 'manual') === 'google';

function password_cocok(array $user, string $input): bool
{
    $hash = (string)$user['password'];

    if (password_get_info($hash)['algo'] === null) {
        return hash_equals($hash, $input);
    }

    return password_verify($input, $hash);
}

$err_pass = '';
$err_del = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'ganti_password') {
        $lama = (string)($_POST['password_lama'] ?? '');
        $baru = (string)($_POST['password_baru'] ?? '');
        $ulang = (string)($_POST['password_ulang'] ?? '');

        if ($via_google) {
            $err_pass = 'Akun yang daftar lewat Google tidak bisa mengganti password di sini.';
        } elseif (!password_cocok($user, $lama)) {
            $err_pass = 'Password lama salah.';
        } elseif (strlen($baru) < 8) {
            $err_pass = 'Password baru minimal 8 karakter.';
        } elseif ($baru !== $ulang) {
            $err_pass = 'Konfirmasi password tidak sama.';
        } elseif (password_cocok($user, $baru)) {
            $err_pass = 'Password baru tidak boleh sama dengan password lama.';
        } else {
            $up = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
            $up->execute([password_hash($baru, PASSWORD_DEFAULT), $id_user]);
            session_regenerate_id(true);
            flash('Password berhasil diperbarui.');
            redirect('akun.php');
        }
    }

    if ($aksi === 'hapus_akun') {
        $konfirmasi = (string)($_POST['konfirmasi'] ?? '');

        if ($is_admin) {
            $err_del = 'Akun admin tidak dapat dihapus dari halaman ini.';
        } elseif ($via_google && trim($konfirmasi) !== 'HAPUS') {
            $err_del = 'Ketik HAPUS (huruf besar) untuk mengonfirmasi.';
        } elseif (!$via_google && !password_cocok($user, $konfirmasi)) {
            $err_del = 'Password salah.';
        } else {
            try {
                $pdo->prepare("DELETE FROM users WHERE id_user = ?")->execute([$id_user]);

                $_SESSION = [];
                session_destroy();
                session_start();
                flash('Akun kamu sudah dihapus permanen.');
                redirect('index.php');
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $err_del = 'Akun tidak dapat dihapus karena masih terhubung dengan riwayat booking atau ulasan.';
            }
        }
    }
}

$page_title = 'Akun Saya';
require 'includes/header.php';
?>

<h1 class="fw-bold mb-1 fs-2">Akun saya</h1>
<p class="muted mb-4">
    <?= e($user['email']) ?> ·
</p>

<div class="row g-4">
    <div class="col-lg-6" id="ganti-password">
        <div class="card h-100">
            <div class="card-header p-3 fw-bold">Ganti password</div>
            <div class="card-body p-4">
                <?php if ($via_google): ?>
                    <p class="muted mb-0">
                        Akunmu masuk lewat Google, jadi password dikelola oleh Google dan tidak bisa diganti di sini.
                    </p>
                <?php else: ?>
                    <?php if ($err_pass): ?>
                        <div class="alert alert-danger"><?= e($err_pass) ?></div>
                    <?php endif; ?>

                    <form method="post" class="row g-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="ganti_password">

                        <div class="col-12">
                            <label class="form-label">Password lama</label>
                            <input class="form-control" type="password" name="password_lama" required autocomplete="current-password">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Password baru</label>
                            <input class="form-control" type="password" name="password_baru" minlength="8" required autocomplete="new-password">
                            <div class="form-text muted">Minimal 8 karakter.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Ulangi password baru</label>
                            <input class="form-control" type="password" name="password_ulang" minlength="8" required autocomplete="new-password">
                        </div>

                        <div class="col-12">
                            <button class="btn btn-gold">Simpan password</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6" id="hapus-akun">
        <div class="card h-100">
            <div class="card-header p-3 fw-bold">Hapus akun</div>
            <div class="card-body p-4">
                <?php if ($is_admin): ?>
                    <p class="muted mb-0">Akun admin tidak dapat dihapus dari halaman ini.</p>
                <?php else: ?>
                    <div class="alert alert-danger">
                        Menghapus akun bersifat <b>permanen</b> dan tidak bisa dibatalkan.
                    </div>

                    <?php if ($err_del): ?>
                        <div class="alert alert-danger"><?= e($err_del) ?></div>
                    <?php endif; ?>

                    <form method="post" class="row g-3" onsubmit="return confirm('Yakin ingin menghapus akun secara permanen?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus_akun">

                        <div class="col-12">
                            <?php if ($via_google): ?>
                                <label class="form-label">Ketik <b>HAPUS</b> untuk mengonfirmasi</label>
                                <input class="form-control" type="text" name="konfirmasi" required autocomplete="off">
                            <?php else: ?>
                                <label class="form-label">Masukkan password untuk konfirmasi</label>
                                <input class="form-control" type="password" name="konfirmasi" required autocomplete="current-password">
                            <?php endif; ?>
                        </div>

                        <div class="col-12">
                            <button class="btn btn-outline-danger">Hapus akun saya</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>