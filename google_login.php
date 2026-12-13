<?php
require 'config.php';
require 'includes/functions.php';
require 'includes/google.php';

if (!google_aktif()) {
    flash('Login Google belum dikonfigurasi.', 'warning');
    redirect('login.php');
}
// state mencegah serangan CSRF pada proses login
$_SESSION['oauth_state'] = bin2hex(random_bytes(16));
redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id'     => GOOGLE_CLIENT_ID,
    'redirect_uri'  => google_redirect_uri(),
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $_SESSION['oauth_state'],
    'prompt'        => 'select_account',
]));
