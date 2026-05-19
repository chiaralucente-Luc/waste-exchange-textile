<?php
declare(strict_types=1);

use App\Core\Env;

return [
    'name'      => Env::get('APP_NAME', 'Waste Exchange Textile'),
    'env'       => Env::get('APP_ENV', 'production'),
    'debug'     => Env::get('APP_DEBUG', false),
    'url'       => rtrim((string) Env::get('APP_URL', 'http://localhost'), '/'),
    'timezone'  => Env::get('APP_TIMEZONE', 'Europe/Rome'),
    'key'       => Env::required('APP_KEY'),
    'cipher'    => Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'),
    'locale'    => 'it',
    'asset_version' => substr(hash('sha256', (string) Env::get('APP_KEY')), 0, 8),
];
