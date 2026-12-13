<?php
// Integrasi Midtrans Snap (Sandbox/Production)
// Aktif jika Server Key sudah diisi (bukan kosong / placeholder). Kosong = mode simulasi.
function midtrans_aktif(): bool
{
    $k = trim((string)MIDTRANS_SERVER_KEY);
    return $k !== '' && stripos($k, 'ISI_') === false;
}
// Metode pembayaran yang dipilih pelanggan di halaman payment.php (kunci => tampilan + channel Snap)
function metode_tersedia(): array
{
    return [
        'qris'       => ['label' => 'QRIS / GoPay',           'desc' => 'Scan kode QR lewat e-wallet atau mobile banking', 'enabled' => ['gopay']],
        'bca_va'     => ['label' => 'Virtual Account BCA',    'desc' => 'Bayar lewat ATM, m-banking, atau internet banking BCA', 'enabled' => ['bca_va']],
        'bni_va'     => ['label' => 'Virtual Account BNI',    'desc' => 'Bayar lewat ATM, m-banking, atau internet banking BNI', 'enabled' => ['bni_va']],
        'bri_va'     => ['label' => 'Virtual Account BRI',    'desc' => 'Bayar lewat ATM, BRImo, atau internet banking BRI', 'enabled' => ['bri_va']],
        'permata_va' => ['label' => 'Virtual Account Permata', 'desc' => 'Bayar lewat ATM atau m-banking Permata', 'enabled' => ['permata_va']],
        'echannel'   => ['label' => 'Mandiri Bill Payment',   'desc' => 'Bayar lewat ATM atau Livin by Mandiri', 'enabled' => ['echannel']],
    ];
}
function midtrans_api(): string { return MIDTRANS_PRODUCTION ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com'; }
function midtrans_snap(): string { return MIDTRANS_PRODUCTION ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com'; }

function midtrans_request(string $method, string $url, ?array $body = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 20,
        // Sandbox/localhost: lewati cek sertifikat (XAMPP tanpa CA bundle). Production tetap diverifikasi.
        CURLOPT_SSL_VERIFYPEER => MIDTRANS_PRODUCTION,
        CURLOPT_SSL_VERIFYHOST => MIDTRANS_PRODUCTION ? 2 : 0,
        CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':')],
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($res === false) { error_log('Midtrans: ' . curl_error($ch)); $GLOBALS['midtrans_curl'] = curl_error($ch); }
    curl_close($ch);
    return [$code, json_decode((string)$res, true) ?: []];
}

// Buat transaksi Snap (atau pakai lagi yang masih pending). Mengembalikan baris payment, null jika gagal.
function buat_pembayaran(PDO $pdo, array $booking, array $user, ?string $metode = null): ?array
{
    $st = $pdo->prepare("SELECT * FROM payment WHERE id_booking=? AND status_transaksi='pending' AND gross_amount=?
        AND tgl_payment > NOW() - INTERVAL '23 hours' ORDER BY tgl_payment DESC LIMIT 1");
    $st->execute([$booking['id_booking'], $booking['total_harga']]);
    $lama = $st->fetch();
    // Transaksi sisa simulator (tanpa redirect_url) tidak dipakai setelah Midtrans aktif
    if ($lama && (!midtrans_aktif() || ($lama['redirect_url'] && ($metode === null || ($lama['method'] ?? '') === $metode)))) return $lama;

    $id = make_id('P');
    $order = 'ORDER-' . $id;
    $redirect = null;
    if (midtrans_aktif()) {
        $body = [
            'transaction_details' => ['order_id' => $order, 'gross_amount' => (int)$booking['total_harga']],
            'customer_details' => ['first_name' => $user['nama_user'], 'email' => $user['email']],
            'callbacks' => ['finish' => app_base() . '/payment_result.php?id=' . $id],
        ];
        $daftar = metode_tersedia();
        if ($metode !== null && isset($daftar[$metode])) $body['enabled_payments'] = $daftar[$metode]['enabled'];
        [$code, $res] = midtrans_request('POST', midtrans_snap() . '/snap/v1/transactions', $body);
        if ($code !== 201 || empty($res['redirect_url'])) {
            error_log('Midtrans gagal: HTTP ' . $code . ' ' . json_encode($res));
            $GLOBALS['midtrans_err'] = 'HTTP ' . $code . ' ' . json_encode($res) . ' ' . ($GLOBALS['midtrans_curl'] ?? '');
            return null;
        }
        $redirect = $res['redirect_url'];
    }
    $pdo->prepare("INSERT INTO payment(id_payment,id_booking,id_order,method,redirect_url,status_transaksi,tgl_payment,gross_amount)
        VALUES(?,?,?,?,?,'pending',NOW(),?)")
        ->execute([$id, $booking['id_booking'], $order, midtrans_aktif() ? $metode : 'simulasi', $redirect, $booking['total_harga']]);
    $st = $pdo->prepare("SELECT * FROM payment WHERE id_payment=?");
    $st->execute([$id]);
    return $st->fetch();
}

// Satu-satunya tempat status pembayaran diubah dari sisi sistem
function terapkan_status(PDO $pdo, string $idPayment, string $baru, ?string $metode = null, ?string $idTransaksi = null): void
{
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT * FROM payment WHERE id_payment=? FOR UPDATE");
    $st->execute([$idPayment]);
    $p = $st->fetch();
    if (!$p) { $pdo->rollBack(); return; }
    $st = $pdo->prepare("SELECT * FROM booking WHERE id_booking=? FOR UPDATE");
    $st->execute([$p['id_booking']]);
    $b = $st->fetch();

    $lunas = ['settlement', 'capture'];
    // Pembayaran yang sudah lunas tidak boleh mundur
    if (in_array($p['status_transaksi'], $lunas, true) && !in_array($baru, ['refund'], true)) { $pdo->commit(); return; }

    $refund = (int)$p['perlu_refund'];
    if (in_array($baru, $lunas, true)) {
        $lain = $pdo->prepare("SELECT COUNT(*) FROM payment WHERE id_booking=? AND id_payment<>? AND status_transaksi IN ('settlement','capture')");
        $lain->execute([$p['id_booking'], $idPayment]);
        // Booking sudah batal, nominal beda, atau bayar dobel -> uang harus dikembalikan
        if ($b['status'] === 'batal' || (int)$p['gross_amount'] !== (int)$b['total_harga'] || $lain->fetchColumn() > 0) {
            $refund = 1;
        } elseif ($b['status'] === 'menunggu') {
            $pdo->prepare("UPDATE booking SET status='dikonfirmasi' WHERE id_booking=?")->execute([$p['id_booking']]);
        }
    }
    if ($baru === 'refund') $refund = 0;
    $pdo->prepare("UPDATE payment SET status_transaksi=?, method=COALESCE(?,method), id_transaksi=COALESCE(?,id_transaksi), perlu_refund=? WHERE id_payment=?")
        ->execute([$baru, $metode, $idTransaksi, $refund, $idPayment]);
    $pdo->commit();
}

function status_dari_midtrans(array $r): ?string
{
    $s = $r['transaction_status'] ?? '';
    if ($s === 'capture' && ($r['fraud_status'] ?? 'accept') !== 'accept') return 'pending';
    if ($s === 'failure') return 'deny';
    return in_array($s, ['pending', 'settlement', 'capture', 'deny', 'cancel', 'expire', 'refund'], true) ? $s : null;
}

// Tanya status langsung ke Midtrans (penting di localhost karena webhook tidak bisa masuk)
function sinkron_pembayaran(PDO $pdo, array $p): void
{
    if (!midtrans_aktif() || $p['status_transaksi'] !== 'pending') return;
    [$code, $r] = midtrans_request('GET', midtrans_api() . '/v2/' . rawurlencode($p['id_order']) . '/status');
    if ($code !== 200 || ($r['order_id'] ?? '') !== $p['id_order']) return;
    if ((int)round((float)($r['gross_amount'] ?? 0)) !== (int)$p['gross_amount']) return;
    if ($baru = status_dari_midtrans($r)) {
        terapkan_status($pdo, $p['id_payment'], $baru, $p['method'] ? null : ($r['payment_type'] ?? null), $r['transaction_id'] ?? null);
    }
}

function sinkron_user(PDO $pdo, string $idUser): void
{
    if (!midtrans_aktif()) return;
    $st = $pdo->prepare("SELECT p.* FROM payment p JOIN booking b ON b.id_booking=p.id_booking
        WHERE b.id_user=? AND p.status_transaksi='pending'");
    $st->execute([$idUser]);
    foreach ($st->fetchAll() as $p) sinkron_pembayaran($pdo, $p);
}