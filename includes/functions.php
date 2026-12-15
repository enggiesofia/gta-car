<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('rupiah')) {
    function rupiah(mixed $value): string
    {
        return 'Rp ' . number_format((float) $value, 0, ',', '.');
    }
}
if (!function_exists('img_opt')) {
    function img_opt(string $rel): string
    {
        $webp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $rel);
        if ($webp !== null && $webp !== $rel && is_file(__DIR__ . '/../' . $webp)) {
            return $webp;
        }
        return $rel;
    }
}
if (!function_exists('redirect')) {
    function redirect(string $url): never
    {
        header("Location: $url");
        exit;
    }
}
if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return isset($_SESSION['user']);
    }
}
if (!function_exists('require_login')) {
    function require_login(): void
    {
        if (!is_logged_in()) redirect('login.php');
    }
}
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
if (!function_exists('flash')) {
    function flash(string $message, string $type = 'success'): void
    {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }
}
if (!function_exists('show_flash')) {
    function show_flash(): void
    {
        if (empty($_SESSION['flash'])) return;
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show">'
            . e($f['message'])
            . '<button class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}
if (!function_exists('make_id')) {
    function make_id(string $prefix): string
    {
        return $prefix . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
    }
}
if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }
}
if (!function_exists('verify_csrf')) {
    function verify_csrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST'
            && !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
            http_response_code(419);
            exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}
if (!function_exists('app_base')) {
    function app_base(): string
    {
        if (defined('APP_URL') && APP_URL !== '') return rtrim(APP_URL, '/');
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $dir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        return ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $dir;
    }
}

if (!function_exists('normalisasi_hp')) {
    function normalisasi_hp(string $hp): ?string
    {
        $hp = (string) preg_replace('/[\s\-().]/', '', $hp);
        if (str_starts_with($hp, '+62')) $hp = '0' . substr($hp, 3);
        elseif (str_starts_with($hp, '62')) $hp = '0' . substr($hp, 2);
        return preg_match('/^08\d{8,11}$/', $hp) ? $hp : null;
    }
}
if (!function_exists('data_diri_lengkap')) {
    function data_diri_lengkap(): bool
    {
        if (!is_logged_in()) return true;
        $id = $_SESSION['user']['id_user'];
        if (($_SESSION['user']['role'] ?? '') === 'admin') return true;
        if (($_SESSION['hp_ok'] ?? null) === $id) return true;
        global $pdo;
        $q = $pdo->prepare("SELECT no_hp_user FROM users WHERE id_user = ?");
        $q->execute([$id]);
        $ok = normalisasi_hp((string) $q->fetchColumn()) !== null;
        if ($ok) $_SESSION['hp_ok'] = $id;
        return $ok;
    }
}
if (!function_exists('wajib_data_lengkap')) {
    function wajib_data_lengkap(): void
    {
        if (!data_diri_lengkap()) redirect('lengkapi_data.php');
    }
}