<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    public function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByEmailHash(string $hash): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email_hash = :h AND deleted_at IS NULL LIMIT 1');
        $stmt->bindValue(':h', $hash, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function listAll(int $limit = 100, int $offset = 0): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, company_id, email_hash, role_level, status, created_at, last_login_at
             FROM users WHERE deleted_at IS NULL
             ORDER BY id DESC LIMIT :off, :lim'
        );
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function setRoleLevel(int $userId, int $level): void
    {
        if ($level < 0 || $level > 3) {
            throw new \InvalidArgumentException('SuperAdmin (level 4) only via CLI bootstrap');
        }
        $stmt = Database::pdo()->prepare('UPDATE users SET role_level = :l WHERE id = :id');
        $stmt->bindValue(':l', $level, PDO::PARAM_INT);
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function setStatus(int $userId, string $status): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET status = :s WHERE id = :id');
        $stmt->bindValue(':s', $status, PDO::PARAM_STR);
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
