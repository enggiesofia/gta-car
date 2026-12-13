
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fungsi untuk mengamankan output
if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

// Format mata uang Rupiah
if (!function_exists('rupiah')) {
    function rupiah($value): string
    {
        return 'Rp ' . number_format((float)$value, 0, ',', '.');
    }
}

// Redirect halaman
if (!function_exists('redirect')) {
    function redirect(string $url): never
    {
        header("Location: $url");
        exit;
    }
}

// Mengecek status login
if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return isset($_SESSION['user']);
    }
}

// Memastikan pengguna sudah login
if (!function_exists('require_login')) {
    function require_login(): void
    {
        if (!is_logged_in()) {
            redirect('login.php');
        }
    }
}

// Memastikan pengguna adalah admin
if (!function_exists('require_admin')) {
    function require_admin(): void
    {
        require_login();

        if (($_SESSION['user']['role'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('Akses khusus admin.');
        }
    }
}

// Menyimpan notifikasi
if (!function_exists('flash')) {
    function flash(string $message, string $type = 'success'): void
    {
        $_SESSION['flash'] = [
            'message' => $message,
            'type' => $type
        ];
    }
}

// Menampilkan notifikasi
if (!function_exists('show_flash')) {
    function show_flash(): void
    {
        if (!empty($_SESSION['flash'])) {
            $f = $_SESSION['flash'];

            unset($_SESSION['flash']);

            echo '<div class="alert alert-' . e($f['type']) .
                 ' alert-dismissible fade show">' .
                 e($f['message']) .
                 '<button class="btn-close" data-bs-dismiss="alert"></button>' .
                 '</div>';
        }
    }
}

// Membuat ID otomatis
if (!function_exists('make_id')) {
    function make_id(string $prefix): string
    {
        return $prefix . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
    }
}

// Membuat token CSRF
if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

// Memverifikasi token CSRF
if (!function_exists('verify_csrf')) {
    function verify_csrf(): void
    {
        if (
            $_SERVER['REQUEST_METHOD'] === 'POST' &&
            !hash_equals(
                $_SESSION['csrf_token'] ?? '',
                $_POST['csrf_token'] ?? ''
            )
        ) {
            http_response_code(419);
            exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }
}

// Membuat input CSRF
if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' .
               e(csrf_token()) . '">';
    }
}

// Alamat dasar website (tanpa slash di akhir), dipakai untuk redirect Google dan Midtrans
if (!function_exists('app_base')) {
    function app_base(): string
    {
        if (defined('APP_URL') && APP_URL !== '') {
            return rtrim(APP_URL, '/');
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        return ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $dir;
    }
}

?>
