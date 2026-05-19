<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class MaterialRepository
{
    public function search(array $filters, int $page = 1, int $perPage = 20): array
    {
        $where  = ['m.deleted_at IS NULL', 'p.status = "attiva"', 'c.status = "verified"'];
        $params = [];

        if (!empty($filters['categoria'])) {
            $where[] = 'm.categoria = :cat';
            $params[':cat'] = $filters['categoria'];
        }
        if (!empty($filters['area'])) {
            $where[] = 'm.area = :area';
            $params[':area'] = $filters['area'];
        }
        if (!empty($filters['q'])) {
            $q = preg_replace('/[^\p{L}\p{N}\s\-]/u', '', (string) $filters['q']);
            if ($q !== '' && mb_strlen($q) >= 2) {
                $where[] = 'MATCH(m.titolo, m.descrizione) AGAINST(:q IN BOOLEAN MODE)';
                $params[':q'] = $q . '*';
            }
        }

        $whereSql = implode(' AND ', $where);
        $offset   = max(0, ($page - 1) * $perPage);

        $sql = "
            SELECT m.id, m.titolo, m.categoria, m.quantita_kg, m.unita, m.area,
                   m.created_at, c.id AS company_id, c.ragione_sociale,
                   p.approved_at, p.views_count,
                   (SELECT mp.path FROM material_photos mp WHERE mp.material_id = m.id ORDER BY mp.is_primary DESC, mp.id ASC LIMIT 1) AS thumb
            FROM materials m
            INNER JOIN publications p ON p.material_id = m.id
            INNER JOIN companies c ON c.id = m.company_id
            WHERE $whereSql
            ORDER BY p.approved_at DESC
            LIMIT :off, :lim
        ";
        $pdo  = Database::pdo();
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v, PDO::PARAM_STR);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(array $filters): int
    {
        $where  = ['m.deleted_at IS NULL', 'p.status = "attiva"', 'c.status = "verified"'];
        $params = [];
        if (!empty($filters['categoria'])) { $where[] = 'm.categoria = :cat'; $params[':cat'] = $filters['categoria']; }
        if (!empty($filters['area']))      { $where[] = 'm.area = :area';     $params[':area'] = $filters['area']; }
        if (!empty($filters['q'])) {
            $q = preg_replace('/[^\p{L}\p{N}\s\-]/u', '', (string) $filters['q']);
            if ($q !== '' && mb_strlen($q) >= 2) {
                $where[] = 'MATCH(m.titolo, m.descrizione) AGAINST(:q IN BOOLEAN MODE)';
                $params[':q'] = $q . '*';
            }
        }
        $sql = "SELECT COUNT(*) FROM materials m
                INNER JOIN publications p ON p.material_id = m.id
                INNER JOIN companies c ON c.id = m.company_id
                WHERE " . implode(' AND ', $where);
        $stmt = Database::pdo()->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT m.*, c.ragione_sociale, c.area AS company_area, c.status AS company_status,
                    p.id AS publication_id, p.status AS publication_status, p.approved_at, p.views_count, p.contacts_count
             FROM materials m
             INNER JOIN companies c ON c.id = m.company_id
             LEFT JOIN publications p ON p.material_id = m.id
             WHERE m.id = :id AND m.deleted_at IS NULL"
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function photosByMaterial(int $materialId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, path, mime, width, height, is_primary FROM material_photos WHERE material_id = :id ORDER BY is_primary DESC, id ASC'
        );
        $stmt->bindValue(':id', $materialId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listByCompany(int $companyId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT m.id, m.titolo, m.categoria, m.quantita_kg, m.unita, m.created_at,
                    p.status AS publication_status, p.views_count, p.contacts_count
             FROM materials m
             LEFT JOIN publications p ON p.material_id = m.id
             WHERE m.company_id = :cid AND m.deleted_at IS NULL
             ORDER BY m.created_at DESC'
        );
        $stmt->bindValue(':cid', $companyId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recordView(int $materialId, ?int $userId, string $ipHash): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO material_views (material_id, viewer_user_id, ip_hash) VALUES (:m, :u, :ip)'
        );
        $stmt->bindValue(':m', $materialId, PDO::PARAM_INT);
        $stmt->bindValue(':u', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':ip', $ipHash, PDO::PARAM_STR);
        $stmt->execute();

        $upd = Database::pdo()->prepare('UPDATE publications SET views_count = views_count + 1 WHERE material_id = :m');
        $upd->bindValue(':m', $materialId, PDO::PARAM_INT);
        $upd->execute();
    }

    public function softDelete(int $materialId): void
    {
        $stmt = Database::pdo()->prepare('UPDATE materials SET deleted_at = NOW() WHERE id = :id');
        $stmt->bindValue(':id', $materialId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
