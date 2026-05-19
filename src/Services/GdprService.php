<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Encryption;
use App\Core\Env;
use App\Core\Logger;
use PDO;

final class GdprService
{
    private Encryption $enc;
    public function __construct()
    {
        $this->enc = new Encryption((string) Env::required('APP_KEY'),
            (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'));
    }

    /**
     * Diritto all'oblio (GDPR art. 17). Anonimizza, mantiene aggregati non personali.
     */
    public function erase(int $userId): void
    {
        Database::transaction(function (PDO $pdo) use ($userId) {
            // 1) Anonimizza users
            $stmt = $pdo->prepare(
                'UPDATE users
                    SET email_enc = NULL,
                        email_hash = :h,
                        phone_enc = NULL,
                        password_hash = "",
                        status = "deleted",
                        deleted_at = NOW(),
                        totp_secret_enc = NULL,
                        remember_token_hash = NULL
                  WHERE id = :id'
            );
            $stmt->bindValue(':h', hash('sha256', 'erased:' . $userId . ':' . bin2hex(random_bytes(8))), PDO::PARAM_STR);
            $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            // 2) Anonimizza contact_requests
            $stmt = $pdo->prepare(
                'UPDATE contact_requests SET message_enc = NULL WHERE requester_user_id = :u'
            );
            $stmt->bindValue(':u', $userId, PDO::PARAM_INT);
            $stmt->execute();

            // 3) Soft delete materials del proprio company (mantiene aggregati)
            $stmt = $pdo->prepare(
                'UPDATE materials SET deleted_at = NOW(), descrizione = "[Rimosso GDPR]"
                  WHERE created_by = :u AND deleted_at IS NULL'
            );
            $stmt->bindValue(':u', $userId, PDO::PARAM_INT);
            $stmt->execute();

            // 4) Audit logs: marca actor come ERASED, non cancella (art. 17 §3 obblighi legali)
            $stmt = $pdo->prepare('UPDATE audit_logs SET actor_label = "ERASED" WHERE actor_user_id = :u');
            $stmt->bindValue(':u', $userId, PDO::PARAM_INT);
            $stmt->execute();

            // 5) Cancella password resets pendenti
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = :u')
                ->execute([':u' => $userId]);

            Logger::audit('gdpr.erase', ['target_user_id' => $userId]);
        });
    }

    /**
     * Diritto accesso/portabilità (art. 15/20). Restituisce array exportabile in JSON.
     */
    public function export(int $userId): array
    {
        $pdo = Database::pdo();

        $userStmt = $pdo->prepare('SELECT id, company_id, email_enc, phone_enc, role_level, status, created_at, last_login_at FROM users WHERE id = :u');
        $userStmt->execute([':u' => $userId]);
        $u = $userStmt->fetch(PDO::FETCH_ASSOC);
        if ($u) {
            $u['email']    = $u['email_enc'] ? $this->safeDecrypt($u['email_enc']) : null;
            $u['phone']    = $u['phone_enc'] ? $this->safeDecrypt($u['phone_enc']) : null;
            unset($u['email_enc'], $u['phone_enc']);
        }

        $companyStmt = $pdo->prepare('SELECT * FROM companies WHERE id = :c');
        $companyStmt->execute([':c' => $u['company_id'] ?? 0]);
        $company = $companyStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $matStmt = $pdo->prepare('SELECT * FROM materials WHERE created_by = :u');
        $matStmt->execute([':u' => $userId]);
        $materials = $matStmt->fetchAll(PDO::FETCH_ASSOC);

        $sentStmt = $pdo->prepare('SELECT id, material_id, target_company_id, status, created_at FROM contact_requests WHERE requester_user_id = :u');
        $sentStmt->execute([':u' => $userId]);
        $sent = $sentStmt->fetchAll(PDO::FETCH_ASSOC);

        Logger::audit('gdpr.export', ['user_id' => $userId]);

        return [
            'export_version' => '1.0',
            'exported_at'    => date('c'),
            'user'           => $u,
            'company'        => $company,
            'materials'      => $materials,
            'contact_requests_sent' => $sent,
        ];
    }

    private function safeDecrypt(string $blob): ?string
    {
        try { return $this->enc->decrypt($blob); }
        catch (\Throwable) { return null; }
    }
}
