<?php
declare(strict_types=1);

/**
 * Drain coda pending_registrations dentro al DB.
 * Uso: php database/sync_pending.php
 */
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo CLI.\n"); exit(1); }

$root = dirname(__DIR__);
require $root . '/src/Core/Autoloader.php';
\App\Core\Autoloader::register();
\App\Core\Autoloader::addNamespace('App', $root . '/src');
require $root . '/src/Helpers/functions.php';
\App\Core\Env::load($root . '/.env');
\App\Core\Logger::init($root . '/storage/logs');

$cfg = require $root . '/config/database.php';
$db  = $cfg['connections'][$cfg['default']];
\App\Core\Database::configure($db);

$store = new \App\Services\PendingRegistrationStore();
$sync  = new \App\Services\PendingRegistrationSync($store);

$pending = $store->count();
echo "[INFO] Pending in coda: $pending\n";
if ($pending === 0) { echo "[OK] Nothing to do.\n"; exit(0); }

$done = $sync->flush(500);
echo "[OK] Sincronizzate: $done\n";
echo "[INFO] Rimanenti: " . $store->count() . "\n";
exit(0);
