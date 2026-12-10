<?php
require_once __DIR__ . '/config.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

$host_actual = $_SERVER['HTTP_HOST'] ?? '';
$es_entorno_local = (bool) preg_match('/^(localhost|127\.0\.0\.1|\[?::1\]?)(:\d+)?$/i', $host_actual);

// Con APP_URL definido (producción), cualquier otro host (www, *.herokuapp.com)
// se manda con 301 al dominio principal, para que el sitio tenga una sola URL.
if (getenv('APP_URL') && !$es_entorno_local && isset($_SERVER['REQUEST_URI'])) {
    $host_sin_puerto = strtolower(preg_replace('/:\d+$/', '', $host_actual));
    $app_usa_https = str_starts_with(APP_URL, 'https://');

    if ($host_sin_puerto !== strtolower(APP_HOST) || ($app_usa_https && !$https)) {
        header('Location: ' . APP_URL . $_SERVER['REQUEST_URI'], true, 301);
        exit;
    }
}

if (!$https && !$es_entorno_local && isset($_SERVER['REQUEST_URI'])) {
    header('Location: https://' . $host_actual . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}
