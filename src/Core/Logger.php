<?php
declare(strict_types=1);

namespace App\Core;

final class Logger
{
    private const SENSITIVE_KEYS = [
        'password','password_hash','password_confirm','token','secret','api_key',
        'authorization','cookie','set-cookie','db_pass','app_key','email_enc',
        'phone_enc','message_enc','totp_secret_enc','remember_token_hash','ftp_pass',
    ];

    private static string $logDir = '';

    public static function init(string $dir): void
    {
        self::$logDir = rtrim($dir, '/\\');
        if (!is_dir(self::$logDir)) {
            @mkdir(self::$logDir, 0770, true);
        }
    }

    public static function debug(string $msg, array $ctx = []): void   { self::write('debug',    $msg, $ctx, 'app.log'); }
    public static function info(string $msg, array $ctx = []): void    { self::write('info',     $msg, $ctx, 'app.log'); }
    public static function notice(string $msg, array $ctx = []): void  { self::write('notice',   $msg, $ctx, 'app.log'); }
    public static function warning(string $msg, array $ctx = []): void { self::write('warning',  $msg, $ctx, 'app.log'); }
    public static function error(string $msg, array $ctx = []): void   { self::write('error',    $msg, $ctx, 'error.log'); }
    public static function critical(string $msg, array $ctx = []): void{ self::write('critical', $msg, $ctx, 'error.log'); }
    public static function security(string $msg, array $ctx = []): void{ self::write('security', $msg, $ctx, 'security.log'); }
    public static function audit(string $msg, array $ctx = []): void   { self::write('audit',    $msg, $ctx, 'audit.log'); }

    private static function write(string $level, string $msg, array $ctx, string $file): void
    {
        if (self::$logDir === '') return;
        $entry = [
            'ts'  => date('c'),
            'lvl' => $level,
            'msg' => $msg,
            'ctx' => self::redact($ctx),
        ];
        $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        $path = self::$logDir . DIRECTORY_SEPARATOR . $file;
        @file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
        @chmod($path, 0640);
    }

    private static function redact(array $ctx): array
    {
        foreach ($ctx as $k => $v) {
            if (in_array(strtolower((string) $k), self::SENSITIVE_KEYS, true)) {
                $ctx[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $ctx[$k] = self::redact($v);
            }
        }
        return $ctx;
    }
}
