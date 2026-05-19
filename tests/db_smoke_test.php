<?php
declare(strict_types=1);

// Smoke test PDO usando .env (NO credenziali hardcoded).
// Esecuzione: php tests/db_smoke_test.php
// Da rimuovere prima del deploy o spostare in CLI tools.

$root = dirname(__DIR__);
$envFile = $root . '/.env';

if (!is_file($envFile)) {
    fwrite(STDERR, "[FAIL] .env non trovato in $envFile\n");
    exit(1);
}

// Mini parser .env (no dipendenze)
$env = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if (str_starts_with(trim($line), '#')) continue;
    if (!str_contains($line, '=')) continue;
    [$k, $v] = explode('=', $line, 2);
    $k = trim($k);
    $v = trim($v);
    if ((str_starts_with($v, '"') && str_ends_with($v, '"'))
     || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
        $v = substr($v, 1, -1);
    }
    $env[$k] = $v;
}

$req = ['DB_HOST','DB_PORT','DB_NAME','DB_USER','DB_PASS'];
foreach ($req as $k) {
    if (!isset($env[$k]) || $env[$k] === '') {
        fwrite(STDERR, "[FAIL] Chiave mancante in .env: $k\n");
        exit(1);
    }
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $env['DB_HOST'], $env['DB_PORT'], $env['DB_NAME']
);

try {
    $pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], [
        PDO::ATTR_ERRMODE          => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT          => 10,
    ]);

    $ver = $pdo->query('SELECT VERSION() AS v')->fetchColumn();
    $now = $pdo->query('SELECT NOW() AS n')->fetchColumn();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    echo "[OK] Connessione riuscita\n";
    echo "MySQL version  : $ver\n";
    echo "Server time    : $now\n";
    echo "Tables present : " . count($tables) . "\n";
    foreach ($tables as $t) echo "  - $t\n";

    // Privilegi
    try {
        $grants = $pdo->query("SHOW GRANTS FOR CURRENT_USER()")->fetchAll(PDO::FETCH_COLUMN);
        echo "Grants:\n";
        foreach ($grants as $g) echo "  $g\n";
    } catch (Throwable $e) {
        echo "[warn] Impossibile leggere grants (normale su hosting condiviso)\n";
    }
    exit(0);
} catch (PDOException $e) {
    fwrite(STDERR, "[FAIL] " . $e->getMessage() . "\n");
    exit(2);
}
