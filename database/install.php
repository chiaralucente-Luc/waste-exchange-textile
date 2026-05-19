<?php
declare(strict_types=1);

/**
 * Install schema su MySQL/MariaDB usando .env.
 * Uso: php database/install.php
 * Legge credenziali da .env (mai hardcoded).
 */

$root = dirname(__DIR__);
$envFile = $root . '/.env';
$schemaFile = $root . '/database/schema.sql';

if (!is_file($envFile))    { fwrite(STDERR, "[FAIL] .env mancante\n"); exit(1); }
if (!is_file($schemaFile)) { fwrite(STDERR, "[FAIL] schema.sql mancante\n"); exit(1); }

// Mini parser .env
$env = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
    [$k,$v] = explode('=', $line, 2);
    $k = trim($k); $v = trim($v);
    if ((str_starts_with($v,'"') && str_ends_with($v,'"')) || (str_starts_with($v,"'") && str_ends_with($v,"'"))) {
        $v = substr($v,1,-1);
    }
    $env[$k] = $v;
}

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $env['DB_HOST'], $env['DB_PORT'], $env['DB_NAME']);

try {
    $pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], [
        PDO::ATTR_ERRMODE          => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    echo "[OK] Connesso a {$env['DB_HOST']}:{$env['DB_PORT']} db={$env['DB_NAME']}\n";

    $sql = file_get_contents($schemaFile);

    // Eseguo l'intero script come multi-statement. PDO mysql supporta exec con multi-statement.
    echo "[INFO] Eseguo schema...\n";
    $pdo->exec($sql);

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "[OK] Tabelle create: " . count($tables) . "\n";
    foreach ($tables as $t) echo "  - $t\n";

    $roles = $pdo->query('SELECT level, slug, name FROM roles ORDER BY level')->fetchAll(PDO::FETCH_ASSOC);
    echo "[OK] Ruoli inseriti: " . count($roles) . "\n";
    foreach ($roles as $r) echo "  L{$r['level']} {$r['slug']} → {$r['name']}\n";

    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "[FAIL] " . $e->getMessage() . "\n");
    exit(2);
}
