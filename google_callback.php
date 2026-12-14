<?php
require 'config.php';
require 'includes/functions.php';
require 'includes/google.php';

function gagal(string $pesan): never { flash($pesan, 'danger'); redirect('login.php'); }

if (!google_aktif()) gagal('Login Google belum dikonfigurasi.');
if (isset($_GET['error'])) gagal('Login Google dibatalkan.');

$state = (string)($_SESSION['oauth_state'] ?? '');
unset($_SESSION['oauth_state']);
if ($state === '' || !is_string($_GET['state'] ?? null) || !hash_equals($state, $_GET['state'])) {
    gagal('Sesi login Google tidak valid. Coba lagi.');
}
$code = $_GET['code'] ?? '';
if (!is_string($code) || $code === '') gagal('Kode login Google tidak ditemukan.');

// 1) tukar code dengan access token (langsung ke Google lewat HTTPS)
[$c, $tok] = google_http('POST', 'https://oauth2.googleapis.com/token', [
    'code' => $code, 'client_id' => GOOGLE_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => google_redirect_uri(), 'grant_type' => 'authorization_code',
]);
if ($c !== 200 || empty($tok['access_token'])) {
    error_log('Google token gagal: HTTP ' . $c . ' ' . json_encode($tok));
    gagal('Gagal login dengan Google. Cek Client ID, Secret, dan Redirect URI.');
}
// 2) ambil profil
[$c, $g] = google_http('GET', 'https://openidconnect.googleapis.com/v1/userinfo', [], $tok['access_token']);
$sub = (string)($g['sub'] ?? '');
$email = strtolower((string)($g['email'] ?? ''));
if ($c !== 200 || $sub === '' || $email === '' || ($g['email_verified'] ?? false) !== true) {
    gagal('Email Google kamu belum terverifikasi.');
}
$nama = mb_substr(trim((string)($g['name'] ?? '')) ?: explode('@', $email)[0], 0, 100);

// 3) cari akun: google_id dulu, lalu email (disambungkan), kalau belum ada dibuat baru
$st = $pdo->prepare("SELECT * FROM users WHERE google_id=? LIMIT 1");
$st->execute([$sub]);
$user = $st->fetch();
if (!$user) {
    $st = $pdo->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();
    if ($user) {
        if (!empty($user['google_id'])) gagal('Email ini sudah terhubung ke akun Google lain.');
        $pdo->prepare("UPDATE users SET google_id=?, email_verified=true WHERE id_user=?")->execute([$sub, $user['id_user']]);
    } else {
        $id = make_id('U');
        // password acak: akun Google masuk lewat Google, bukan password
        $pdo->prepare("INSERT INTO users (id_user,nama_user,email,password,no_hp_user,role,google_id,email_verified) VALUES (?,?,?,?,?,'pelanggan',?,true)")
            ->execute([$id, $nama, $email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), '-', $sub]);
        $st = $pdo->prepare("SELECT * FROM users WHERE id_user=?");
        $st->execute([$id]);
        $user = $st->fetch();
    }
}

session_regenerate_id(true);
// Akun Google belum punya nomor HP asli ('-') -> wajib dilengkapi dulu
$_SESSION['perlu_hp'] = in_array(trim((string)($user['no_hp_user'] ?? '')), ['', '-'], true);
$_SESSION['user'] = [
    'id_user' => $user['id_user'], 'nama_user' => $user['nama_user'],
    'email' => $user['email'], 'role' => $user['role'],
];
if ($_SESSION['perlu_hp']) {
    flash('Satu langkah lagi: lengkapi nomor HP kamu.', 'warning');
    redirect('lengkapi_hp.php');
}
flash('Login berhasil. Selamat datang!');
redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
