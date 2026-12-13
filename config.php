<?php

date_default_timezone_set('Asia/Jakarta');

define('MAKS_HARI', 30);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$DB_HOST = getenv('DB_HOST') ?: 'aws-1-ap-southeast-1.pooler.supabase.com';
$DB_PORT = getenv('DB_PORT') ?: '5432';
$DB_NAME = getenv('DB_NAME') ?: 'postgres';
$DB_USER = getenv('DB_USER') ?: 'postgres.wyvkjbtsprpeyyzgxmvo';
$DB_PASS = getenv('DB_PASS') ?: 'Enggieaja15.';
$DB_SSL  = getenv('DB_SSLMODE') ?: 'require';

try {
    $pdo = new PDO(
        "pgsql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};sslmode={$DB_SSL}",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");

} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Error asli: ' . $e->getMessage());
}

define('MIDTRANS_SERVER_KEY', getenv('MIDTRANS_SERVER_KEY') ?: 'SB-Mid-server-~57Hfx6sNvJN3vMcfMmRqhvG');
define('MIDTRANS_PRODUCTION', false);

define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '517842862814-c7g6b1nfhjia9o2t0ogmdf7vqof47ehd.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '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');
define('GOOGLE_REDIRECT_URI', 'http://localhost/gta_car/google_callback.php');
// Alamat dasar website. Kosongkan di localhost (terdeteksi otomatis), isi kalau sudah hosting,
// contoh: https://domainmu.com
define('APP_URL', getenv('APP_URL') ?: '');
