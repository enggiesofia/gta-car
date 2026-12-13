<?php
// Login dengan Google (OAuth 2.0 Authorization Code), tanpa library tambahan
function google_aktif(): bool { return GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== ''; }

// Harus SAMA PERSIS dengan "Authorized redirect URIs" di Google Cloud Console
function google_redirect_uri(): string { return app_base() . '/google_callback.php'; }

function google_http(string $method, string $url, array $form = [], string $bearer = ''): array
{
    $ch = curl_init($url);
    $opt = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Accept: application/json']];
    if ($bearer !== '') $opt[CURLOPT_HTTPHEADER][] = 'Authorization: Bearer ' . $bearer;
    if ($method === 'POST') { $opt[CURLOPT_POST] = true; $opt[CURLOPT_POSTFIELDS] = http_build_query($form); }
    curl_setopt_array($ch, $opt);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($res === false) error_log('Google OAuth: ' . curl_error($ch));
    curl_close($ch);
    return [$code, json_decode((string)$res, true) ?: []];
}

function tombol_google(string $label = 'Lanjutkan dengan Google'): string
{
    if (!google_aktif()) return '';
    $g = '<svg class="g-logo" viewBox="0 0 48 48" width="20" height="20" aria-hidden="true">'
       . '<path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/>'
       . '<path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.5-4.1 7-10.2 7-17.6z"/>'
       . '<path fill="#FBBC05" d="M10.5 28.7c-.5-1.4-.8-3-.8-4.7s.3-3.2.8-4.7l-7.9-6.1C.9 16.6 0 20.2 0 24s.9 7.4 2.6 10.8l7.9-6.1z"/>'
       . '<path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/>'
       . '</svg>';
    return '<div class="auth-divider"><span>atau</span></div>'
         . '<a href="google_login.php" class="btn btn-google w-100">' . $g . '<span>' . e($label) . '</span></a>';
}
