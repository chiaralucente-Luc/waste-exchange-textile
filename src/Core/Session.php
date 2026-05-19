<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(array $cfg, bool $forceSecure = true): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        // Save path
        $savePath = $cfg['save_path'] ?? sys_get_temp_dir();
        if (!is_dir($savePath)) {
            @mkdir($savePath, 0770, true);
        }
        session_save_path($savePath);

        // Name
        session_name($cfg['name'] ?? 'WET_SID');

        // Cookie params
        $cookie = $cfg['cookie'] ?? [];
        session_set_cookie_params([
            'lifetime' => $cookie['lifetime'] ?? 0,
            'path'     => $cookie['path']     ?? '/',
            'domain'   => $cookie['domain']   ?? '',
            'secure'   => $forceSecure && ($cookie['secure'] ?? true),
            'httponly' => $cookie['httponly'] ?? true,
            'samesite' => $cookie['samesite'] ?? 'Strict',
        ]);

        // INI hardening
        foreach (($cfg['ini'] ?? []) as $k => $v) {
            @ini_set('session.' . $k, (string) $v);
        }

        session_start();

        // Fingerprint anti-hijack
        $fp = self::fingerprint();
        if (isset($_SESSION['_fp']) && !hash_equals($_SESSION['_fp'], $fp)) {
            // sospetto hijack: distruggi
            self::destroy();
            session_start();
        }
        $_SESSION['_fp'] = $fp;

        // Absolute lifetime
        $abs = (int) ($cfg['absolute_lifetime'] ?? 28800);
        if (!isset($_SESSION['_started_at'])) {
            $_SESSION['_started_at'] = time();
        } elseif (time() - (int) $_SESSION['_started_at'] > $abs) {
            self::destroy();
            session_start();
            $_SESSION['_fp'] = self::fingerprint();
            $_SESSION['_started_at'] = time();
        }
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['_started_at'] = time();
        }
    }

    public static function destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires'  => time() - 42000,
                    'path'     => $p['path'],
                    'domain'   => $p['domain'],
                    'secure'   => $p['secure'],
                    'httponly' => $p['httponly'],
                    'samesite' => $p['samesite'],
                ]);
            }
            session_destroy();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }
    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }
    public static function flash(string $key, mixed $value = null): mixed
    {
        if ($value !== null) {
            $_SESSION['_flash'][$key] = $value;
            return null;
        }
        $v = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $v;
    }

    private static function fingerprint(): string
    {
        $ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '';
        $key = (string) (\App\Core\Env::get('APP_KEY') ?? '');
        return hash_hmac('sha256', $ua . '|' . $ip, $key);
    }
}
