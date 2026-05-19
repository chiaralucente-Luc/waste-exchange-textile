<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use PDO;

/**
 * Drena coda PendingRegistration dentro al DB quando raggiungibile.
 * Idempotente: skip se email_hash gia' presente.
 */
final class PendingRegistrationSync
{
    public function __construct(
        private PendingRegistrationStore $store = new PendingRegistrationStore()
    ) {}

    /**
     * Best-effort flush. Ritorna numero registrati.
     * Silenzioso su errori DB (ritorna 0).
     */
    public function flush(int $maxItems = 50): int
    {
        $pdo = Database::tryPdo();
        if ($pdo === null) return 0;

        $items = $this->store->all();
        if (empty($items)) return 0;

        $count = 0;
        foreach (array_slice($items, 0, $maxItems, true) as $token => $env) {
            $p = $env['payload'] ?? [];

            try {
                // Skip se gia' presente
                $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email_hash = :h LIMIT 1');
                $stmt->execute([':h' => $p['email_hash']]);
                if ($stmt->fetchColumn()) {
                    $this->store->delete($token);
                    Logger::info('pending_registration.dup_skip', ['token' => substr($token, 0, 8)]);
                    continue;
                }

                $emailEnc = base64_decode((string) $p['email_enc_b64'], true);
                $phoneEnc = !empty($p['phone_enc_b64']) ? base64_decode((string) $p['phone_enc_b64'], true) : null;
                if ($emailEnc === false) {
                    Logger::warning('pending_registration.bad_b64', ['token' => substr($token, 0, 8)]);
                    continue;
                }

                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO companies (ragione_sociale, partita_iva, partita_iva_hash, area, citta, descrizione, status)
                         VALUES (:rs, :pi, :ph, :ar, :ci, :de, "pending")'
                    );
                    $stmt->execute([
                        ':rs' => $p['ragione_sociale'],
                        ':pi' => $p['partita_iva'],
                        ':ph' => $p['partita_iva_hash'],
                        ':ar' => $p['area'],
                        ':ci' => (string) ($p['comune']    ?? ''),
                        ':de' => 'Provincia: ' . (string) ($p['provincia'] ?? ''),
                    ]);
                    $companyId = (int) $pdo->lastInsertId();

                    $stmt = $pdo->prepare(
                        'INSERT INTO users
                            (company_id, email_enc, email_hash, phone_enc, password_hash, role_level, status)
                         VALUES (:cid, :ee, :eh, :pe, :pw, 2, "pending")'
                    );
                    $stmt->bindValue(':cid', $companyId, PDO::PARAM_INT);
                    $stmt->bindValue(':ee', $emailEnc, PDO::PARAM_LOB);
                    $stmt->bindValue(':eh', $p['email_hash'], PDO::PARAM_STR);
                    $stmt->bindValue(':pe', $phoneEnc, $phoneEnc === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
                    $stmt->bindValue(':pw', $p['password_hash'], PDO::PARAM_STR);
                    $stmt->execute();
                    $pdo->commit();

                    $this->store->delete($token);
                    Logger::audit('pending_registration.synced', [
                        'token' => substr($token, 0, 8),
                        'company_id' => $companyId,
                    ]);
                    $count++;
                } catch (\Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    Logger::warning('pending_registration.sync_fail', [
                        'token' => substr($token, 0, 8),
                        'msg'   => $e->getMessage(),
                    ]);
                }
            } catch (\Throwable $e) {
                Logger::warning('pending_registration.sync_outer_fail', [
                    'msg' => $e->getMessage(),
                ]);
            }
        }
        return $count;
    }
}
