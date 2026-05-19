<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PublicationRepository
{
    public function create(int $materialId): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO publications (material_id, status) VALUES (:m, "in_revisione")'
        );
        $stmt->bindValue(':m', $materialId, PDO::PARAM_INT);
        $stmt->execute();
        return (int) Database::pdo()->lastInsertId();
    }

    public function listPending(int $limit = 100): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT p.*, m.titolo, m.categoria, m.quantita_kg, m.area, m.created_by,
                    c.id AS company_id, c.ragione_sociale
             FROM publications p
             INNER JOIN materials m ON m.id = p.material_id
             INNER JOIN companies c ON c.id = m.company_id
             WHERE p.status = 'in_revisione' AND m.deleted_at IS NULL
             ORDER BY p.submitted_at ASC LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function approve(int $pubId, int $adminId): void
    {
        Database::pdo()->beginTransaction();
        try {
            $stmt = Database::pdo()->prepare(
                'UPDATE publications SET status = "attiva", approved_at = NOW(), approved_by = :a WHERE id = :id'
            );
            $stmt->bindValue(':a', $adminId, PDO::PARAM_INT);
            $stmt->bindValue(':id', $pubId, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = Database::pdo()->prepare(
                'INSERT INTO moderation_logs (publication_id, admin_id, action) VALUES (:p, :a, "approve")'
            );
            $stmt->bindValue(':p', $pubId, PDO::PARAM_INT);
            $stmt->bindValue(':a', $adminId, PDO::PARAM_INT);
            $stmt->execute();
            Database::pdo()->commit();
        } catch (\Throwable $e) {
            Database::pdo()->rollBack();
            throw $e;
        }
    }

    public function suspend(int $pubId, int $adminId, string $note): void
    {
        Database::pdo()->beginTransaction();
        try {
            $stmt = Database::pdo()->prepare(
                'UPDATE publications SET status = "sospesa", moderated_at = NOW(), moderated_by = :a, moderation_note = :n WHERE id = :id'
            );
            $stmt->bindValue(':a', $adminId, PDO::PARAM_INT);
            $stmt->bindValue(':n', $note, PDO::PARAM_STR);
            $stmt->bindValue(':id', $pubId, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = Database::pdo()->prepare(
                'INSERT INTO moderation_logs (publication_id, admin_id, action, note) VALUES (:p, :a, "suspend", :n)'
            );
            $stmt->bindValue(':p', $pubId, PDO::PARAM_INT);
            $stmt->bindValue(':a', $adminId, PDO::PARAM_INT);
            $stmt->bindValue(':n', $note, PDO::PARAM_STR);
            $stmt->execute();
            Database::pdo()->commit();
        } catch (\Throwable $e) {
            Database::pdo()->rollBack();
            throw $e;
        }
    }

    public function remove(int $pubId, int $adminId, string $note): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE publications SET status = "rimossa", moderated_at = NOW(), moderated_by = :a, moderation_note = :n WHERE id = :id'
        );
        $stmt->bindValue(':a', $adminId, PDO::PARAM_INT);
        $stmt->bindValue(':n', $note, PDO::PARAM_STR);
        $stmt->bindValue(':id', $pubId, PDO::PARAM_INT);
        $stmt->execute();

        $stmt = Database::pdo()->prepare(
            'INSERT INTO moderation_logs (publication_id, admin_id, action, note) VALUES (:p, :a, "remove", :n)'
        );
        $stmt->bindValue(':p', $pubId, PDO::PARAM_INT);
        $stmt->bindValue(':a', $adminId, PDO::PARAM_INT);
        $stmt->bindValue(':n', $note, PDO::PARAM_STR);
        $stmt->execute();
    }
}
