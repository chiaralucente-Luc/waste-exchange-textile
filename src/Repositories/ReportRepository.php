<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ReportRepository
{
    public function create(int $materialId, ?int $userId, string $motivo, string $note): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO reports (material_id, reporter_user_id, motivo, note, status)
             VALUES (:m, :u, :mo, :n, "aperta")'
        );
        $stmt->bindValue(':m',  $materialId, PDO::PARAM_INT);
        $stmt->bindValue(':u',  $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':mo', $motivo, PDO::PARAM_STR);
        $stmt->bindValue(':n',  $note, PDO::PARAM_STR);
        $stmt->execute();
        return (int) Database::pdo()->lastInsertId();
    }

    public function listOpen(int $limit = 100): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT r.*, m.titolo AS material_titolo
             FROM reports r
             INNER JOIN materials m ON m.id = r.material_id
             WHERE r.status IN ('aperta','in_lavorazione')
             ORDER BY r.created_at ASC LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function close(int $reportId, int $adminId, bool $confirmed): void
    {
        $status = $confirmed ? 'chiusa_confermata' : 'chiusa_respinta';
        $stmt = Database::pdo()->prepare(
            'UPDATE reports SET status = :s, handled_by = :a, handled_at = NOW() WHERE id = :id'
        );
        $stmt->bindValue(':s', $status, PDO::PARAM_STR);
        $stmt->bindValue(':a', $adminId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $reportId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
