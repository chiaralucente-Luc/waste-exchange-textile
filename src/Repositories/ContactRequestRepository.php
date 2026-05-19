<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ContactRequestRepository
{
    public function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO contact_requests
                (material_id, publication_id, requester_user_id, requester_company_id,
                 target_company_id, message_enc, status)
             VALUES (:m, :p, :ru, :rc, :tc, :msg, "inviata")'
        );
        $stmt->bindValue(':m',   $data['material_id'],          PDO::PARAM_INT);
        $stmt->bindValue(':p',   $data['publication_id'],       PDO::PARAM_INT);
        $stmt->bindValue(':ru',  $data['requester_user_id'],    PDO::PARAM_INT);
        $stmt->bindValue(':rc',  $data['requester_company_id'], PDO::PARAM_INT);
        $stmt->bindValue(':tc',  $data['target_company_id'],    PDO::PARAM_INT);
        $stmt->bindValue(':msg', $data['message_enc'],
            $data['message_enc'] === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
        $stmt->execute();

        $id = (int) Database::pdo()->lastInsertId();
        Database::pdo()->prepare('UPDATE publications SET contacts_count = contacts_count + 1 WHERE id = :p')
            ->execute([':p' => $data['publication_id']]);

        return $id;
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM contact_requests WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function listForCompanyInbox(int $companyId, int $limit = 100): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT cr.id, cr.material_id, cr.requester_company_id, cr.status, cr.created_at, cr.viewed_at, cr.responded_at,
                    m.titolo AS material_titolo, rc.ragione_sociale AS requester_ragione_sociale
             FROM contact_requests cr
             INNER JOIN materials m ON m.id = cr.material_id
             INNER JOIN companies rc ON rc.id = cr.requester_company_id
             WHERE cr.target_company_id = :c
             ORDER BY cr.created_at DESC LIMIT :lim'
        );
        $stmt->bindValue(':c', $companyId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listSent(int $userId, int $limit = 100): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT cr.id, cr.material_id, cr.status, cr.created_at,
                    m.titolo AS material_titolo, tc.ragione_sociale AS target_ragione_sociale
             FROM contact_requests cr
             INNER JOIN materials m ON m.id = cr.material_id
             INNER JOIN companies tc ON tc.id = cr.target_company_id
             WHERE cr.requester_user_id = :u
             ORDER BY cr.created_at DESC LIMIT :lim'
        );
        $stmt->bindValue(':u', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markViewed(int $id): void
    {
        Database::pdo()->prepare(
            'UPDATE contact_requests SET status = IF(status = "inviata", "visualizzata", status), viewed_at = COALESCE(viewed_at, NOW()) WHERE id = :id'
        )->execute([':id' => $id]);
    }

    public function reply(int $id, string $responseEnc): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE contact_requests SET status = "risposta_ricevuta", response_message_enc = :r, responded_at = NOW() WHERE id = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':r',  $responseEnc, PDO::PARAM_LOB);
        $stmt->execute();
    }

    public function countByRequesterTodayToTarget(int $userId, int $targetCompanyId): int
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM contact_requests
             WHERE requester_user_id = :u AND target_company_id = :tc AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)'
        );
        $stmt->bindValue(':u', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':tc', $targetCompanyId, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
}
