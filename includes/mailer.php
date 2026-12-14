<?php
// Pengirim email SMTP sederhana (tanpa library tambahan). Port 465 = SSL, port lain = STARTTLS.

function smtp_aktif(): bool { return SMTP_USER !== '' && SMTP_PASS !== ''; }

function smtp_baca($fp): array
{
    $res = '';
    while (($line = fgets($fp, 515)) !== false) {
        $res .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') break;
    }
    return [(int)substr($res, 0, 3), $res];
}

function smtp_cmd($fp, string $cmd, array $ok, string $label): bool
{
    fwrite($fp, $cmd . "\r\n");
    [$c, $r] = smtp_baca($fp);
    if (!in_array($c, $ok, true)) {
        error_log("SMTP gagal di tahap {$label}: " . trim($r));
        return false;
    }
    return true;
}

function kirim_email(string $to, string $subjek, string $html, string $teks = ''): bool
{
    if (!smtp_aktif()) { error_log('SMTP belum dikonfigurasi (SMTP_USER / SMTP_PASS).'); return false; }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $to)) return false;

    $port = (int)SMTP_PORT;
    $implicit = $port === 465;
    $fp = @stream_socket_client(($implicit ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . $port, $en, $es, 15);
    if (!$fp) { error_log("SMTP tidak bisa konek: $es"); return false; }
    stream_set_timeout($fp, 15);

    try {
        [$c, $r] = smtp_baca($fp);
        if ($c !== 220) { error_log('SMTP greeting: ' . trim($r)); return false; }

        $ehlo = parse_url(app_base(), PHP_URL_HOST) ?: 'localhost';
        if (!smtp_cmd($fp, "EHLO $ehlo", [250], 'EHLO')) return false;

        if (!$implicit) {
            if (!smtp_cmd($fp, 'STARTTLS', [220], 'STARTTLS')) return false;
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                error_log('SMTP: gagal mengaktifkan TLS'); return false;
            }
            if (!smtp_cmd($fp, "EHLO $ehlo", [250], 'EHLO-TLS')) return false;
        }

        if (!smtp_cmd($fp, 'AUTH LOGIN', [334], 'AUTH')) return false;
        if (!smtp_cmd($fp, base64_encode(SMTP_USER), [334], 'AUTH-USER')) return false;
        if (!smtp_cmd($fp, base64_encode(SMTP_PASS), [235], 'AUTH-PASS (cek App Password)')) return false;

        if (!smtp_cmd($fp, 'MAIL FROM:<' . SMTP_USER . '>', [250], 'MAIL FROM')) return false;
        if (!smtp_cmd($fp, "RCPT TO:<$to>", [250, 251], 'RCPT TO')) return false;
        if (!smtp_cmd($fp, 'DATA', [354], 'DATA')) return false;

        $batas = 'b' . bin2hex(random_bytes(8));
        $dari = '=?UTF-8?B?' . base64_encode(SMTP_FROM_NAME) . '?= <' . SMTP_USER . '>';
        $teks = $teks !== '' ? $teks : trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));

        $pesan  = "From: $dari\r\n";
        $pesan .= "To: <$to>\r\n";
        $pesan .= 'Subject: =?UTF-8?B?' . base64_encode($subjek) . "?=\r\n";
        $pesan .= 'Date: ' . date('r') . "\r\n";
        $pesan .= 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $ehlo . ">\r\n";
        $pesan .= "MIME-Version: 1.0\r\n";
        $pesan .= "Content-Type: multipart/alternative; boundary=\"$batas\"\r\n\r\n";
        $pesan .= "--$batas\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $pesan .= chunk_split(base64_encode($teks)) . "\r\n";
        $pesan .= "--$batas\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $pesan .= chunk_split(base64_encode($html)) . "\r\n";
        $pesan .= "--$batas--\r\n";

        // dot-stuffing lalu akhiri DATA
        $pesan = preg_replace('/^\./m', '..', $pesan);
        fwrite($fp, $pesan . "\r\n.\r\n");
        [$c, $r] = smtp_baca($fp);
        if ($c !== 250) { error_log('SMTP DATA ditolak: ' . trim($r)); return false; }

        fwrite($fp, "QUIT\r\n");
        return true;
    } finally {
        fclose($fp);
    }
}
