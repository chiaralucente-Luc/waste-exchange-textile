<?php
declare(strict_types=1);

/**
 * Bootstrap Super Admin (L4).
 * Esecuzione: php database/bootstrap_superadmin.php email@dominio.it 'Password!Strong#2026'
 * Crea utente role_level=4, status=active, senza company. Idempotente: re-run aggiorna password.
 * Da eseguire UNA SOLA VOLTA dopo install schema. Poi cancellare/disabilitare per sicurezza.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "[FAIL] Solo CLI.\n"); exit(1);
}

$root = dirname(__DIR__);
require $root . '/src/Core/Autoloader.php';
\App\Core\Autoloader::register();
\App\Core\Autoloader::addNamespace('App', $root . '/src');
require $root . '/src/Helpers/functions.php';

\App\Core\Env::load($root . '/.env');
\App\Core\Logger::init($root . '/storage/logs');

$argvIn = $argv ?? [];
$email = $argvIn[1] ?? null;
$pass  = $argvIn[2] ?? null;

if (!$email || !$pass) {
    fwrite(STDERR, "Uso: php database/bootstrap_superadmin.php <email> <password>\n");
    fwrite(STDERR, "Password requisiti: ≥12 char, A-Z, a-z, 0-9, simbolo.\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "[FAIL] Email non valida.\n"); exit(2);
}
if (strlen($pass) < 12 || !preg_match('/[A-Z]/',$pass) || !preg_match('/[a-z]/',$pass)
    || !preg_match('/[0-9]/',$pass) || !preg_match('/[^A-Za-z0-9]/',$pass)) {
    fwrite(STDERR, "[FAIL] Password debole. Min 12, A-Z, a-z, 0-9, simbolo.\n"); exit(3);
}

$cfg = require $root . '/config/database.php';
$db  = $cfg['connections'][$cfg['default']];
$pdo = \App\Core\Database::connect($db);

$enc = new \App\Core\Encryption((string) \App\Core\Env::required('APP_KEY'),
    (string) \App\Core\Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'));

$emailHash = $enc->deterministicHash($email);
$emailEnc  = $enc->encrypt($email);
$passHash  = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);

$stmt = $pdo->prepare('SELECT id FROM users WHERE email_hash = :h LIMIT 1');
$stmt->execute([':h' => $emailHash]);
$existing = $stmt->fetchColumn();

if ($existing) {
    $stmt = $pdo->prepare(
        'UPDATE users SET password_hash = :pw, role_level = 4, status = "active",
            email_verified_at = NOW(), email_enc = :ee, failed_logins = 0, locked_until = NULL
         WHERE id = :id'
    );
    $stmt->bindValue(':pw', $passHash, PDO::PARAM_STR);
    $stmt->bindValue(':ee', $emailEnc, PDO::PARAM_LOB);
    $stmt->bindValue(':id', (int) $existing, PDO::PARAM_INT);
    $stmt->execute();
    echo "[OK] Super Admin aggiornato (id=$existing) email=$email role=4 status=active\n";
} else {
    $stmt = $pdo->prepare(
        'INSERT INTO users (email_enc, email_hash, password_hash, role_level, status, email_verified_at)
         VALUES (:ee, :eh, :pw, 4, "active", NOW())'
    );
    $stmt->bindValue(':ee', $emailEnc, PDO::PARAM_LOB);
    $stmt->bindValue(':eh', $emailHash, PDO::PARAM_STR);
    $stmt->bindValue(':pw', $passHash, PDO::PARAM_STR);
    $stmt->execute();
    $id = (int) $pdo->lastInsertId();
    echo "[OK] Super Admin creato (id=$id) email=$email role=4 status=active\n";
}

\App\Core\Logger::audit('superadmin.bootstrap', ['email_hash' => substr($emailHash, 0, 12)]);
exit(0);
