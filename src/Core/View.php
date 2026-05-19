<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    private static string $viewsPath = '';
    private static array $sharedData = [];

    public static function init(string $path): void
    {
        self::$viewsPath = rtrim($path, '/\\');
    }

    public static function share(string $key, mixed $value): void
    {
        self::$sharedData[$key] = $value;
    }

    public static function exists(string $template): bool
    {
        return is_file(self::$viewsPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $template) . '.php');
    }

    public static function render(string $template, array $data = []): string
    {
        $file = self::$viewsPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $template) . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Template non trovato: $template");
        }
        $data = array_merge(self::$sharedData, $data);
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
