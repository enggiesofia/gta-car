<?php
require 'config.php';
require 'includes/functions.php';

require_login();
verify_csrf();

$id_user = $_SESSION['user']['id_user'];

// Admin tidak boleh menghapus akunnya sendiri dari sini
$is_admin = ($_SESSION['user']['role'] ?? '') === 'admin';

$st = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
$st->execute([$id_user]);
$user = $st->fetch();

if (!$user) {
    redirect('logout.php');
}

// Akun yang daftar lewat Google bisa saja belum punya password
$has_password = !empty($user['password']);

$err_pass = '';
$err_del  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // ---------- UPDATE: ganti password ----------
    if ($aksi === 'ganti_password') {
        $lama  = $_POST['password_lama'] ?? '';
        $baru  = $_POST['password_baru'] ?? '';
        $ulang = $_POST['password_ulang'] ?? '';

        if ($has_password && !password_verify($lama, $user['password'])) {
            $err_pass = 'Password lama salah.';
        } elseif (strlen($baru) < 8) {
            $err_pass = 'Password baru minimal 8 karakter.';
        } elseif ($baru !== $ulang) {
            $err_pass = 'Konfirmasi password tidak sama.';
        } elseif ($has_password && password_verify($baru, $user['password'])) {
            $err_pass = 'Password baru tidak boleh sama dengan password lama.';
        } else {
            $up = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
            $up->execute([password_hash($baru, PASSWORD_DEFAULT), $id_user]);
            session_regenerate_id(true);
            flash('Password berhasil diperbarui.');
            redirect('akun.php');
        }
    }

    // ---------- DELETE: hapus akun sendiri ----------
    if ($aksi === 'hapus_akun') {
        $password = $_POST['password_hapus'] ?? '';

        if ($is_admin) {
            $err_del = 'Akun admin tidak dapat dihapus dari halaman ini.';
        } elseif ($has_password && !password_verify($password, $user['password'])) {
            $err_del = 'Password salah.';
        } else {
            try {
                $del = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
                $del->execute([$id_user]);

                // akhiri sesi, lalu mulai sesi baru hanya untuk pesan
                $_SESSION = [];
                session_destroy();
                session_start();
                flash('Akun kamu sudah dihapus permanen.');
                redirect('index.php');
            } catch (PDOException $e) {
                $err_del = 'Akun tidak dapat dihapus: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Akun Saya';
require 'includes/header.php';
?>

<h1 class="fw-bold mb-4">Akun saya</h1>

<div class="row g-4">

    <!-- Ganti password -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header p-3 fw-bold">Ganti password</div>
            <div class="card-body p-4">

                <?php if ($err_pass): ?>
                    <div class="alert alert-danger"><?= e($err_pass) ?></div>
                <?php endif; ?>

                <?php if (!$has_password): ?>
                    <p class="muted">Akunmu belum memiliki password. Kamu bisa membuatnya di sini.</p>
                <?php endif; ?>

                <form method="post" class="row g-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="ganti_password">

                    <?php if ($has_password): ?>
                        <div class="col-12">
                            <label class="form-label">Password lama</label>
                            <input class="form-control" type="password" name="password_lama" required autocomplete="current-password">
                        </div>
                    <?php endif; ?>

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
            </div>
        </div>
    </div>

    <!-- Hapus akun -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header p-3 fw-bold">Hapus akun</div>
            <div class="card-body p-4">

                <?php if ($is_admin): ?>
                    <p class="muted mb-0">Akun admin tidak dapat dihapus dari halaman ini.</p>
                <?php else: ?>

                    <div class="alert alert-danger">
                        Menghapus akun bersifat <b>permanen</b> dan tidak bisa dibatalkan.
                        Data akun beserta riwayat booking kamu akan ikut terhapus.
                    </div>

                    <?php if ($err_del): ?>
                        <div class="alert alert-danger"><?= e($err_del) ?></div>
                    <?php endif; ?>

                    <form method="post" class="row g-3"
                        onsubmit="return confirm('Yakin ingin menghapus akun secara permanen?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus_akun">

                        <?php if ($has_password): ?>
                            <div class="col-12">
                                <label class="form-label">Masukkan password untuk konfirmasi</label>
                                <input class="form-control" type="password" name="password_hapus" required autocomplete="current-password">
                            </div>
                        <?php endif; ?>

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