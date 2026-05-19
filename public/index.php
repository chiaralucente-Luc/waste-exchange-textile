<?php
declare(strict_types=1);

/**
 * Waste Exchange Textile — Front Controller.
 * Tutto il traffico HTTP entra qui via .htaccess rewrite.
 */

define('APP_ROOT',  dirname(__DIR__));
define('APP_START', microtime(true));

// 1) Prova Composer autoload, fallback su autoloader interno
$composer = APP_ROOT . '/vendor/autoload.php';
if (is_file($composer)) {
    require $composer;
} else {
    require APP_ROOT . '/src/Core/Autoloader.php';
    \App\Core\Autoloader::register();
    \App\Core\Autoloader::addNamespace('App', APP_ROOT . '/src');
    require APP_ROOT . '/src/Helpers/functions.php';
}

// 2) Avvia applicazione
(new \App\Core\Application(APP_ROOT))->run();
