<?php
require 'config.php';
require 'includes/functions.php';

$nama  = 'Admin Baru';
$email = 'enggiesofia@gmail.com';   
$pass  = 'enggie123';
$hp    = '081234567890';


$cek = $pdo->prepare('SELECT id_user FROM users WHERE email = ?');
$cek->execute([$email]);
$ada = $cek->fetch();

if ($ada) {
    $pdo->prepare("UPDATE users SET role = 'admin', password = ? WHERE email = ?")
        ->execute([password_hash($pass, PASSWORD_DEFAULT), $email]);
} else {
    $pdo->prepare("INSERT INTO users (id_user,nama_user,email,password,no_hp_user,role) VALUES (?,?,?,?,?,'admin')")
        ->execute([make_id('U'), $nama, $email, password_hash($pass, PASSWORD_DEFAULT), $hp]);
}

echo 'Admin dibuat. Hapus file ini sekarang, lalu login dengan email dan password di atas.';