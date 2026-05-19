<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class CompanyRepository
{
    public function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM companies WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function listByStatus(string $status, int $limit = 50): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, ragione_sociale, partita_iva, area, status, created_at
             FROM companies
             WHERE status = :s AND deleted_at IS NULL
             ORDER BY created_at DESC LIMIT :lim'
        );
        $stmt->bindValue(':s', $status, PDO::PARAM_STR);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function verify(int $companyId, int $adminId): void
    {
        Database::pdo()->beginTransaction();
        try {
            $stmt = Database::pdo()->prepare(
                'UPDATE companies SET status = "verified", verified_at = NOW(), verified_by = :a WHERE id = :id'
            );
            $stmt->bindValue(':a', $adminId, PDO::PARAM_INT);
            $stmt->bindValue(':id', $companyId, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = Database::pdo()->prepare(
                'UPDATE users SET status = "active" WHERE company_id = :id AND status = "pending"'
            );
            $stmt->bindValue(':id', $companyId, PDO::PARAM_INT);
            $stmt->execute();
            Database::pdo()->commit();
        } catch (\Throwable $e) {
            Database::pdo()->rollBack();
            throw $e;
        }
    }

    public function suspend(int $companyId, int $adminId): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE companies SET status = "suspended" WHERE id = :id'
        );
        $stmt->bindValue(':id', $companyId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function updateProfile(int $companyId, array $data): void
    {
        $allowed = ['ragione_sociale','area','indirizzo','citta','cap','sito_web','settore','descrizione'];
        $set = [];
        $params = [':id' => $companyId];
        foreach ($data as $k => $v) {
            if (!in_array($k, $allowed, true)) continue;
            $set[] = "$k = :$k";
            $params[":$k"] = $v;
        }
        if (empty($set)) return;
        $stmt = Database::pdo()->prepare('UPDATE companies SET ' . implode(', ', $set) . ' WHERE id = :id');
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
    }
}
