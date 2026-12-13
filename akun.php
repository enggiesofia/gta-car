akun.php

<?php
require 'config.php';
require 'includes/functions.php';

require_login();
verify_csrf();

$id_user = $_SESSION['user']['id_user'];
$is_admin = ($_SESSION['user']['role'] ?? '') === 'admin';

// Ambil data pengguna
$st = $pdo->prepare("SELECT * FROM users WHERE id_user = ? LIMIT 1");
$st->execute([$id_user]);
$user = $st->fetch();

if (!$user) {
    redirect('logout.php');
}

// Deteksi apakah akun sudah memiliki password
$has_password = !empty($user['password']);

$err = '';

// =============================================
// PROSES FORM
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    // =========================================
    // 1. UPDATE INFORMASI PROFIL
    // =========================================
    if ($aksi === 'update_profil') {
        $nama = trim($_POST['nama_user'] ?? '');
        $hp = trim($_POST['no_hp_user'] ?? '');
        $nomor = preg_replace('/[\s\-()+]/', '', $hp);
        if ($nama === '' || strlen($nama) > 100) {
            $err = 'Nama wajib diisi dan maksimal 100 karakter.';
        } elseif ($hp !== '' && !preg_match('/^\d{8,15}$/', $nomor)) {
            $err = 'Nomor HP harus terdiri dari 8 sampai 15 digit.';
        } else {
            $up = $pdo->prepare("
                UPDATE users
                SET nama_user = ?, no_hp_user = ?
                WHERE id_user = ?
            ");
            $up->execute([
                $nama,
                $hp !== '' ? $hp : '-',
                $id_user
            ]);
            $_SESSION['user']['nama_user'] = $nama;
            flash('Informasi profil berhasil diperbarui.');
            redirect('akun.php');
        }
    }

    // =========================================
    // 2. BUAT / GANTI PASSWORD
    // =========================================
    elseif ($aksi === 'ganti_password') {
        $lama = $_POST['password_lama'] ?? '';
        $baru = $_POST['password_baru'] ?? '';
        $ulang = $_POST['password_ulang'] ?? '';
        if ($has_password && !password_verify($lama, $user['password'])) {
            $err = 'Password lama salah.';
        } elseif (strlen($baru) < 8) {
            $err = 'Password baru minimal 8 karakter.';
        } elseif ($baru !== $ulang) {
            $err = 'Konfirmasi password tidak sama.';
        } elseif ($has_password && password_verify($baru, $user['password'])) {
            $err = 'Password baru tidak boleh sama dengan password lama.';
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $up = $pdo->prepare("
                UPDATE users
                SET password = ?
                WHERE id_user = ?
            ");
            $up->execute([$hash, $id_user]);
            session_regenerate_id(true);
            flash('Password berhasil diperbarui.');
            redirect('akun.php');
        }
    }

    // =========================================
    // 3. HAPUS AKUN
    // =========================================
    elseif ($aksi === 'hapus_akun') {
        $password = $_POST['password_hapus'] ?? '';
        if ($is_admin) {
            $err = 'Akun admin tidak dapat dihapus dari halaman ini.';
        } elseif (
            $has_password &&
            !password_verify($password, $user['password'])
        ) {
            $err = 'Password yang dimasukkan salah.';
        } else {
            try {
                $del = $pdo->prepare("
                    DELETE FROM users
                    WHERE id_user = ?
                ");
                $del->execute([$id_user]);
                // Hapus sesi pengguna
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(
                        session_name(),
                        '',
                        time() - 42000,
                        $params['path'],
                        $params['domain'],
                        $params['secure'],
                        $params['httponly']
                    );
                }
                session_destroy();
                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                error_log('Gagal menghapus akun: ' . $e->getMessage());
                $err = 'Akun tidak dapat dihapus karena masih memiliki data terkait.';
            }
        }
    }
}

// =============================================
// TAMPILAN HALAMAN
// =============================================

$page_title = 'Pengaturan Akun';
require 'includes/header.php';
?>

<style>
.account-heading {
    margin-bottom: 28px;
}

.account-heading p {
    color: var(--text-muted, #aaa);
}

.account-card {
    height: 100%;
    border-radius: 18px;
    overflow: hidden;
}

.account-card .card-header {
    padding: 18px 22px;
    font-weight: 700;
}

.account-card .card-body {
    padding: 24px;
}

.account-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(220, 70, 120, .12);
    color: #e66b96;
    font-size: 20px;
    flex-shrink: 0;
}

.account-info-label {
    font-size: 12px;
    color: var(--text-muted, #aaa);
    margin-bottom: 4px;
}

.account-info-value {
    font-weight: 600;
    overflow-wrap: anywhere;
}

.account-divider {
    border-color: rgba(255,255,255,.1);
    margin: 18px 0;
}

.account-note {
    font-size: 13px;
    color: var(--text-muted, #aaa);
}

.danger-card {
    border-color: rgba(220, 53, 69, .35);
}

@media (max-width: 576px) {
    .account-card .card-body {
        padding: 18px;
    }
}
</style>


<!-- =========================================
     JUDUL HALAMAN
========================================= -->

<div class="account-heading">
    <h1 class="fw-bold mb-2">Pengaturan Akun</h1>
    <p>Kelola informasi pribadi dan keamanan akun GTA CAR kamu.</p>
</div>

<!-- PESAN ERROR -->
<?php if ($err): ?>
    <div class="alert alert-danger mb-4">
        <?= e($err) ?>
    </div>
<?php endif; ?>

<div class="row g-4">


    <!-- =====================================
         1. INFORMASI PRIBADI
    ====================================== -->

    <div class="col-lg-6">
        <div class="card account-card">
            <div class="card-header d-flex align-items-center gap-3">
                <div class="account-icon">👤</div>
                <div>
                    Informasi Pribadi
                    <div class="account-note fw-normal">
                        Perbarui informasi akun kamu.
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <div class="account-info-label">
                        Email terdaftar
                    </div>
                    <div class="account-info-value">
                        <?= e($user['email']) ?>
                    </div>
                </div>
                <div class="mb-4">
                    <div class="account-info-label">
                        Status akun
                    </div>
                    <div>
                        <?php if (!empty($user['google_id'])): ?>
                            <span class="badge bg-success">
                                Terhubung dengan Google
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary">
                                Email dan Password
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <hr class="account-divider">
                <form method="post">
                    <?= csrf_field() ?>
                    <input
                        type="hidden"
                        name="aksi"
                        value="update_profil"
                    >
                    <div class="mb-3">
                        <label class="form-label">
                            Nama lengkap
                        </label>
                        <input
                            type="text"
                            name="nama_user"
                            class="form-control"
                            maxlength="100"
                            value="<?= e($user['nama_user']) ?>"
                            required
                        >
                    </div>
                    <div class="mb-3">
                        <label class="form-label">
                            Nomor HP
                        </label>
                        <input
                            type="tel"
                            name="no_hp_user"
                            class="form-control"
                            maxlength="20"
                            placeholder="Contoh: 081234567890"
                            value="<?= e(($user['no_hp_user'] ?? '') === '-' ? '' : $user['no_hp_user']) ?>"
                        >
                        <div class="form-text">
                            Masukkan nomor HP yang aktif.
                        </div>
                    </div>
                    <button type="submit" class="btn btn-gold">
                        Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>
    <!-- =====================================
         2. KEAMANAN DAN PASSWORD
    ====================================== -->

    <div class="col-lg-6">
        <div class="card account-card">
            <div class="card-header d-flex align-items-center gap-3">
                <div class="account-icon">🔒</div>
                <div>
                    Keamanan Akun
                    <div class="account-note fw-normal">
                        Kelola password login kamu.
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if (!$has_password): ?>
                    <div class="alert alert-info">
                        Kamu masuk menggunakan Google dan belum
                        memiliki password khusus GTA CAR.
                        <br><br>
                        Buat password agar kamu juga bisa login
                        menggunakan email dan password.
                    </div>
                <?php else: ?>
                    <div class="alert alert-success">
                        Akun kamu sudah memiliki password.
                    </div>
                <?php endif; ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input
                        type="hidden"
                        name="aksi"
                        value="ganti_password"
                    >
                    <?php if ($has_password): ?>
                        <div class="mb-3">
                            <label class="form-label">
                                Password lama
                            </label>
                            <input
                                type="password"
                                name="password_lama"
                                class="form-control"
                                required
                                autocomplete="current-password"
                            >
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">
                            Password baru
                        </label>
                        <input
                            type="password"
                            name="password_baru"
                            class="form-control"
                            minlength="8"
                            required
                            autocomplete="new-password"
                        >
                        <div class="form-text">
                            Minimal 8 karakter.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">
                            Konfirmasi password baru
                        </label>
                        <input
                            type="password"
                            name="password_ulang"
                            class="form-control"
                            minlength="8"
                            required
                            autocomplete="new-password"
                        >

                    </div>


                    <button type="submit" class="btn btn-gold">

                        <?= $has_password
                            ? 'Ganti Password'
                            : 'Buat Password'
                        ?>

                    </button>

                </form>

            </div>

        </div>

    </div>



    <!-- =====================================
         3. KONEKSI GOOGLE
    ====================================== -->

    <div class="col-lg-6">

        <div class="card account-card">

            <div class="card-header d-flex align-items-center gap-3">

                <div class="account-icon">🌐</div>

                <div>
                    Koneksi Google

                    <div class="account-note fw-normal">
                        Informasi metode login akun.
                    </div>
                </div>

            </div>


            <div class="card-body">

                <?php if (!empty($user['google_id'])): ?>

                    <div class="d-flex align-items-center gap-2 mb-3">

                        <span class="badge bg-success">
                            Terhubung
                        </span>

                        <span class="account-note">
                            Login Google aktif.
                        </span>

                    </div>


                    <p class="mb-1 fw-semibold">
                        <?= e($user['email']) ?>
                    </p>


                    <p class="account-note mb-0">

                        Kamu dapat masuk menggunakan Google atau
                        password GTA CAR jika sudah membuatnya.

                    </p>

                <?php else: ?>

                    <span class="badge bg-secondary mb-3">
                        Belum terhubung
                    </span>


                    <p class="account-note">
                        Akun ini menggunakan metode login email
                        dan password.
                    </p>

                <?php endif; ?>

            </div>

        </div>

    </div>


    <div class="col-lg-6">

        <div class="card account-card danger-card">

            <div class="card-header d-flex align-items-center gap-3">

                <div class="account-icon">⚠️</div>

                <div>
                    Hapus Akun

                    <div class="account-note fw-normal">
                        Penghapusan akun secara permanen.
                    </div>
                </div>

            </div>


            <div class="card-body">


                <?php if ($is_admin): ?>

                    <div class="alert alert-warning mb-0">

                        Akun administrator tidak dapat dihapus
                        melalui halaman ini.

                    </div>

                <?php else: ?>


                    <div class="alert alert-danger">

                        <strong>Perhatian!</strong>

                        <br>

                        Menghapus akun bersifat permanen
                        dan tidak bisa dibatalkan.

                        Data akun beserta riwayat booking
                        dapat ikut terhapus jika relasi database
                        mengizinkannya.

                    </div>
                    <?php if ($err && ($_POST['aksi'] ?? '') === 'hapus_akun'): ?>
                        <div class="alert alert-danger">
                            <?= e($err) ?>
                        </div>
                    <?php endif; ?>
                    <form
                        method="post"
                        onsubmit="return confirm('Apakah kamu yakin ingin menghapus akun secara permanen? Tindakan ini tidak dapat dibatalkan.');"
                    >
                        <?= csrf_field() ?>
                        <input
                            type="hidden"
                            name="aksi"
                            value="hapus_akun"
                        >
                        <?php if ($has_password): ?>
                            <div class="mb-3">
                                <label class="form-label">Password akun</label>
                                <input
                                    type="password"
                                    name="password_hapus"
                                    class="form-control"
                                    required
                                    autocomplete="current-password"
                                >
                            </div>
                        <?php endif; ?>
                        <button type="submit"class="btn btn-outline-danger">Hapus Akun Saya</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>