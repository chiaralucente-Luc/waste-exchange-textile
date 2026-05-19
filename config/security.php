<?php
declare(strict_types=1);

return [
    'password' => [
        'min_length' => 12,
        'bcrypt_cost' => 12,
        'require_mixed_case' => true,
        'require_digit'      => true,
        'require_symbol'     => true,
    ],

    'login' => [
        'max_attempts'  => 5,
        'lock_minutes'  => 30,
        'window_minutes'=> 15,
    ],

    'csrf' => [
        'cookie_name' => '_csrf',
        'token_bytes' => 32,
    ],

    'upload' => [
        'max_files_per_material' => 5,
        'max_file_size_bytes'    => 5 * 1024 * 1024,
        'allowed_mimes'          => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ],
        'min_dimensions' => ['w' => 200, 'h' => 200],
        'max_dimensions' => ['w' => 4000, 'h' => 4000],
    ],

    'rate_limits' => [
        'login'              => ['attempts' => 5,  'minutes' => 15],
        'register'           => ['attempts' => 3,  'minutes' => 60],
        'password_reset'     => ['attempts' => 3,  'minutes' => 60],
        'contact_request'    => ['attempts' => 10, 'minutes' => 60],
        'material_create'    => ['attempts' => 30, 'minutes' => 60],
    ],

    'allowed_redirect_pattern' => '#^/[a-zA-Z0-9/_\-?=&%]*$#',

    'trusted_proxies' => [],
];
