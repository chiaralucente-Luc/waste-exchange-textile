<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AuditLogRepository
{
    public function log(?int $actorId, string $action, ?string $targetType, ?int $targetId, ?array $diff, ?string $ipHash, ?string $uaHash): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, target_type, target_id, diff_json, ip_hash, ua_hash)
             VALUES (:a, :ac, :tt, :ti, :d, :ip, :ua)'
        );
        $stmt->bindValue(':a',  $actorId, $actorId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':ac', $action, PDO::PARAM_STR);
        $stmt->bindValue(':tt', $targetType, $targetType === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':ti', $targetId,   $targetId === null   ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':d',  $diff === null ? null : json_encode($diff, JSON_UNESCAPED_UNICODE), $diff === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ipHash, $ipHash === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':ua', $uaHash, $uaHash === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();
    }

    public function listRecent(int $limit = 100, int $offset = 0): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, actor_user_id, actor_label, action, target_type, target_id, ip_hash, created_at
             FROM audit_logs
             ORDER BY created_at DESC LIMIT :off, :lim'
        );
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
