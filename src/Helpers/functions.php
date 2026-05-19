<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): string
    {
        // App\Core\Application drena _old in OLD_INPUT all'avvio di ogni request.
        // Cosi vive un solo round-trip (POST→redirect→GET) e si pulisce.
        $old = (defined('OLD_INPUT') && is_array(OLD_INPUT)) ? OLD_INPUT : [];
        $v = $old[$key] ?? $default;
        return is_string($v) ? e($v) : e((string) $v);
    }
}

if (!function_exists('flash')) {
    function flash(string $key, mixed $default = null): mixed
    {
        return Session::flash($key) ?? $default;
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        $base = rtrim((string) (App\Core\Env::get('APP_URL', '') ?? ''), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        // Cache-bust per ogni deploy: usa mtime del file fisico
        $clean = ltrim($path, '/');
        $abs = (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2)) . '/public/' . $clean;
        $mtime = is_file($abs) ? (int) filemtime($abs) : 0;
        $ver = $mtime > 0
            ? (string) $mtime
            : substr(hash('sha256', (string) App\Core\Env::get('APP_KEY', 'x')), 0, 8);
        $sep = str_contains($path, '?') ? '&' : '?';
        return '/' . $clean . $sep . 'v=' . $ver;
    }
}

if (!function_exists('safe_redirect')) {
    function safe_redirect(?string $url, string $fallback = '/'): string
    {
        if ($url === null || $url === '') return $fallback;
        if (!preg_match('#^/[a-zA-Z0-9/_\-?=&%]*$#', $url)) return $fallback;
        return $url;
    }
}

if (!function_exists('flash_old')) {
    function flash_old(array $data): void
    {
        unset($data['_csrf'], $data['password'], $data['password_confirm']);
        $_SESSION['_old'] = $data;
    }
}
