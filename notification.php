<?php
// Webhook Midtrans. Isi di dashboard: Settings > Payment > Notification URL (hanya setelah di-hosting)
require 'config.php';
require 'includes/functions.php';
require 'includes/midtrans.php';

$n = json_decode(file_get_contents('php://input'), true);
$s = fn($k) => is_array($n) && is_string($n[$k] ?? null) ? $n[$k] : '';
$sig = hash('sha512', $s('order_id') . $s('status_code') . $s('gross_amount') . MIDTRANS_SERVER_KEY);
if (!midtrans_aktif() || !hash_equals($sig, $s('signature_key'))) { http_response_code(403); exit('invalid signature'); }

$st = $pdo->prepare("SELECT * FROM payment WHERE id_order=?");
$st->execute([$s('order_id')]);
$p = $st->fetch();
if ($p && (int)round((float)$s('gross_amount')) === (int)$p['gross_amount'] && ($baru = status_dari_midtrans($n))) {
    terapkan_status($pdo, $p['id_payment'], $baru, $s('payment_type') ?: null, $s('transaction_id') ?: null);
}
echo 'OK';
