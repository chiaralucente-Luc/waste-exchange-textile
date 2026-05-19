<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Env
{
    private static bool $loaded = false;
    private static array $cache = [];

    public static function load(string $envFile): void
    {
        if (self::$loaded) return;
        if (!is_file($envFile)) {
            throw new RuntimeException("File .env non trovato: $envFile");
        }
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $t = trim($line);
            if ($t === '' || str_starts_with($t, '#') || !str_contains($t, '=')) continue;
            [$k, $v] = explode('=', $t, 2);
            $k = trim($k);
            $v = trim($v);
            if ((str_starts_with($v, '"') && str_ends_with($v, '"'))
             || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                $v = substr($v, 1, -1);
            }
            self::$cache[$k] = $v;
            if (getenv($k) === false) {
                putenv("$k=$v");
            }
            $_ENV[$k]    = $v;
            $_SERVER[$k] = $v;
        }
        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $v = self::$cache[$key] ?? getenv($key);
        if ($v === false || $v === null) return $default;
        $low = strtolower((string) $v);
        return match($low) {
            'true','(true)'   => true,
            'false','(false)' => false,
            'null','(null)'   => null,
            'empty','(empty)' => '',
            default           => $v,
        };
    }

    public static function required(string $key): mixed
    {
        $v = self::get($key);
        if ($v === null || $v === '') {
            throw new RuntimeException("Variabile env obbligatoria mancante: $key");
        }
        return $v;
    }
}
