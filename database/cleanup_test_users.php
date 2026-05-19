<?php
declare(strict_types=1);

/**
 * Cancella user/company test creati durante smoke test.
 * Match: ragione_sociale LIKE 'Smoke Test%' OR 'Real Test%' OR 'Test Srl'
 *        email_hash matching test@example.com OR smoke*@example.com OR real*@example.com
 */

$root = dirname(__DIR__);
require $root . '/src/Core/Autoloader.php';
\App\Core\Autoloader::register();
\App\Core\Autoloader::addNamespace('App', $root . '/src');
\App\Core\Env::load($root . '/.env');

$cfg = require $root . '/config/database.php';
$db  = $cfg['connections'][$cfg['default']];
$pdo = \App\Core\Database::connect($db);

echo "[INFO] DB connesso\n";

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

$companies = $pdo->query("SELECT id, ragione_sociale FROM companies
                          WHERE ragione_sociale LIKE 'Smoke Test%'
                             OR ragione_sociale LIKE 'Real Test%'
                             OR ragione_sociale LIKE 'Local Smoke%'
                             OR ragione_sociale = 'Test Srl'")->fetchAll(PDO::FETCH_ASSOC);

echo "[INFO] Companies test trovate: " . count($companies) . "\n";
foreach ($companies as $c) echo "  - id={$c['id']} {$c['ragione_sociale']}\n";

if (!empty($companies)) {
    $ids = array_column($companies, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("DELETE FROM users WHERE company_id IN ($in)");
    $stmt->execute($ids);
    echo "[OK] Users cancellati: " . $stmt->rowCount() . "\n";

    $stmt = $pdo->prepare("DELETE FROM companies WHERE id IN ($in)");
    $stmt->execute($ids);
    echo "[OK] Companies cancellate: " . $stmt->rowCount() . "\n";
}

$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

// Stats finali
$u = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$c = $pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn();
echo "[OK] Totale users=$u companies=$c\n";
