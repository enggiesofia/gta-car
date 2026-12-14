<?php
// Verifikasi email dengan kode OTP 6 digit. Akun baru TIDAK dibuat sebelum kode benar.
require_once __DIR__ . '/mailer.php';

const OTP_MENIT = 10;       // masa berlaku kode
const OTP_JEDA_DETIK = 60;  // jeda minimal kirim ulang
const OTP_MAKS_SALAH = 5;   // salah input lebih dari ini -> kode hangus

function pg_bool($v): bool { return $v === true || $v === 1 || $v === '1' || $v === 't' || $v === 'true'; }

// Cek awal supaya email asal-asalan langsung ditolak. Keaslian email dibuktikan oleh kode OTP.
function email_mencurigakan(string $email): ?string
{
    $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));
    if ($domain === '' || !str_contains($domain, '.')) return 'Format email tidak valid!';

    $sekali_pakai = ['mailinator.com', 'guerrillamail.com', 'guerrillamail.net', '10minutemail.com',
        'tempmail.com', 'temp-mail.org', 'yopmail.com', 'trashmail.com', 'sharklasers.com',
        'getnada.com', 'dispostable.com', 'maildrop.cc', 'fakeinbox.com', 'throwawaymail.com',
        'example.com', 'example.org', 'test.com'];
    if (in_array($domain, $sekali_pakai, true)) return 'Gunakan email asli, bukan email sekali pakai.';

    if (function_exists('checkdnsrr') && !checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A')) {
        return 'Domain email tidak ditemukan. Periksa penulisan email kamu.';
    }
    return null;
}

function otp_email_html(string $kode): string
{
    return '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto">'
        . '<h2>Verifikasi email GTACAR</h2>'
        . '<p>Masukkan kode berikut untuk memverifikasi email kamu:</p>'
        . '<p style="font-size:32px;font-weight:bold;letter-spacing:8px">' . e($kode) . '</p>'
        . '<p>Kode berlaku ' . OTP_MENIT . ' menit. Jangan bagikan kode ini ke siapa pun. '
        . 'Kalau kamu tidak merasa mendaftar, abaikan email ini.</p></div>';
}

/** @return array{ok:bool,cooldown:bool,pesan:string} */
function otp_kirim(PDO $pdo, string $email, string $tujuan, ?array $data = null): array
{
    $st = $pdo->prepare("SELECT 1 FROM verifikasi_email WHERE email = ? AND terakhir_kirim > now() - (? || ' seconds')::interval");
    $st->execute([$email, OTP_JEDA_DETIK]);
    if ($st->fetch()) {
        return ['ok' => false, 'cooldown' => true, 'pesan' => 'Kode sudah dikirim. Tunggu sebentar sebelum kirim ulang.'];
    }

    $kode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    $pdo->prepare(
        "INSERT INTO verifikasi_email (email, tujuan, kode_hash, data, kedaluwarsa, percobaan, terakhir_kirim)
         VALUES (?, ?, ?, ?, now() + (? || ' minutes')::interval, 0, now())
         ON CONFLICT (email) DO UPDATE SET
            tujuan = EXCLUDED.tujuan,
            kode_hash = EXCLUDED.kode_hash,
            data = COALESCE(EXCLUDED.data, verifikasi_email.data),
            kedaluwarsa = EXCLUDED.kedaluwarsa,
            percobaan = 0,
            terakhir_kirim = now()"
    )->execute([$email, $tujuan, password_hash($kode, PASSWORD_DEFAULT),
        $data === null ? null : json_encode($data), OTP_MENIT]);

    if (!kirim_email($email, 'Kode verifikasi GTACAR: ' . $kode, otp_email_html($kode),
        "Kode verifikasi GTACAR kamu: $kode (berlaku " . OTP_MENIT . ' menit).')) {
        $pdo->prepare("DELETE FROM verifikasi_email WHERE email = ?")->execute([$email]);
        return ['ok' => false, 'cooldown' => false, 'pesan' => 'Email verifikasi gagal dikirim. Pastikan alamat email benar, lalu coba lagi.'];
    }
    return ['ok' => true, 'cooldown' => false, 'pesan' => 'Kode verifikasi sudah dikirim ke email kamu.'];
}

/** @return array{ok:bool,pesan:string,data:?array} */
function otp_periksa(PDO $pdo, string $email, string $tujuan, string $kode): array
{
    $st = $pdo->prepare("SELECT *, CASE WHEN kedaluwarsa < now() THEN 1 ELSE 0 END AS lewat
                         FROM verifikasi_email WHERE email = ? AND tujuan = ?");
    $st->execute([$email, $tujuan]);
    $row = $st->fetch();

    if (!$row) return ['ok' => false, 'pesan' => 'Kode tidak ditemukan. Kirim ulang kode.', 'data' => null];
    if ((int)$row['lewat'] === 1) return ['ok' => false, 'pesan' => 'Kode sudah kedaluwarsa. Kirim ulang kode.', 'data' => null];

    $pdo->prepare("UPDATE verifikasi_email SET percobaan = percobaan + 1 WHERE email = ?")->execute([$email]);
    if ((int)$row['percobaan'] + 1 > OTP_MAKS_SALAH) {
        $pdo->prepare("DELETE FROM verifikasi_email WHERE email = ?")->execute([$email]);
        return ['ok' => false, 'pesan' => 'Terlalu banyak salah input. Kirim ulang kode baru.', 'data' => null];
    }

    if (!password_verify($kode, $row['kode_hash'])) {
        return ['ok' => false, 'pesan' => 'Kode salah.', 'data' => null];
    }

    $pdo->prepare("DELETE FROM verifikasi_email WHERE email = ?")->execute([$email]);
    return ['ok' => true, 'pesan' => '', 'data' => json_decode((string)$row['data'], true) ?: []];
}
