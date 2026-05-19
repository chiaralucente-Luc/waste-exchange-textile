<?php
declare(strict_types=1);

use App\Core\Env;

return [
    'name'              => Env::get('SESSION_COOKIE_NAME', 'WET_SID'),
    'lifetime'          => (int) Env::get('SESSION_LIFETIME', 7200),
    'absolute_lifetime' => 28800,
    'save_path'         => dirname(__DIR__) . '/storage/sessions',
    'cookie' => [
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => filter_var(Env::get('SESSION_COOKIE_SECURE', true),  FILTER_VALIDATE_BOOLEAN),
        'httponly' => filter_var(Env::get('SESSION_COOKIE_HTTPONLY', true), FILTER_VALIDATE_BOOLEAN),
        'samesite' => Env::get('SESSION_COOKIE_SAMESITE', 'Strict'),
    ],
    'ini' => [
        'use_strict_mode'      => '1',
        'use_only_cookies'     => '1',
        'use_trans_sid'        => '0',
        'sid_length'           => '48',
        'sid_bits_per_character' => '6',
        'gc_maxlifetime'       => (string) ((int) Env::get('SESSION_LIFETIME', 7200)),
    ],
];
