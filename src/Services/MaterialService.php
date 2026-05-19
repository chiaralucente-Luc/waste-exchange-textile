<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Repositories\MaterialRepository;
use App\Repositories\PublicationRepository;
use PDO;
use RuntimeException;

final class MaterialService
{
    public function __construct(
        private MaterialRepository $materials = new MaterialRepository(),
        private PublicationRepository $pubs   = new PublicationRepository()
    ) {}

    public function create(int $companyId, int $userId, array $data, array $photos = []): int
    {
        return Database::transaction(function (PDO $pdo) use ($companyId, $userId, $data, $photos) {
            // Verify company active
            $stmt = $pdo->prepare('SELECT status FROM companies WHERE id = :id');
            $stmt->bindValue(':id', $companyId, PDO::PARAM_INT);
            $stmt->execute();
            $companyStatus = $stmt->fetchColumn();
            if ($companyStatus !== 'verified') {
                throw new RuntimeException('Azienda non verificata');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO materials (company_id, created_by, titolo, categoria, quantita_kg, unita, descrizione, area, colore, composizione)
                 VALUES (:c, :u, :t, :cat, :q, :un, :d, :a, :col, :comp)'
            );
            $stmt->bindValue(':c',    $companyId,                PDO::PARAM_INT);
            $stmt->bindValue(':u',    $userId,                   PDO::PARAM_INT);
            $stmt->bindValue(':t',    $data['titolo'],           PDO::PARAM_STR);
            $stmt->bindValue(':cat',  $data['categoria'],        PDO::PARAM_STR);
            $stmt->bindValue(':q',    $data['quantita_kg'],      PDO::PARAM_STR);
            $stmt->bindValue(':un',   $data['unita'] ?? 'kg',    PDO::PARAM_STR);
            $stmt->bindValue(':d',    $data['descrizione'] ?? '', PDO::PARAM_STR);
            $stmt->bindValue(':a',    $data['area'],             PDO::PARAM_STR);
            $stmt->bindValue(':col',  $data['colore'] ?? null,   PDO::PARAM_STR);
            $stmt->bindValue(':comp', $data['composizione'] ?? null, PDO::PARAM_STR);
            $stmt->execute();
            $materialId = (int) $pdo->lastInsertId();

            $this->pubs->create($materialId);

            // Photo handling deferred (FileService) — record DB entries only if pre-saved
            foreach ($photos as $p) {
                $stmt = $pdo->prepare(
                    'INSERT INTO material_photos (material_id, path, mime, size_bytes, width, height, sha256, is_primary)
                     VALUES (:m, :p, :mi, :s, :w, :h, :sh, :pr)'
                );
                $stmt->execute([
                    ':m' => $materialId, ':p' => $p['path'], ':mi' => $p['mime'],
                    ':s' => $p['size'], ':w' => $p['width'] ?? null, ':h' => $p['height'] ?? null,
                    ':sh' => $p['sha256'], ':pr' => $p['is_primary'] ?? 0,
                ]);
            }

            Logger::audit('material.create', ['material_id' => $materialId, 'user_id' => $userId, 'company_id' => $companyId]);
            return $materialId;
        });
    }

    public function update(int $materialId, int $companyId, array $data): void
    {
        $stmt = Database::pdo()->prepare('SELECT company_id FROM materials WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue(':id', $materialId, PDO::PARAM_INT);
        $stmt->execute();
        $owned = (int) $stmt->fetchColumn();
        if ($owned !== $companyId) throw new RuntimeException('not_owned');

        $allowed = ['titolo','categoria','quantita_kg','unita','descrizione','area','colore','composizione'];
        $set = []; $params = [':id' => $materialId];
        foreach ($data as $k => $v) {
            if (!in_array($k, $allowed, true)) continue;
            $set[] = "$k = :$k"; $params[":$k"] = $v;
        }
        if (empty($set)) return;
        $stmt = Database::pdo()->prepare('UPDATE materials SET ' . implode(', ', $set) . ' WHERE id = :id');
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();

        Logger::audit('material.update', ['material_id' => $materialId, 'company_id' => $companyId]);
    }

    public function delete(int $materialId, int $companyId): void
    {
        $stmt = Database::pdo()->prepare('SELECT company_id FROM materials WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue(':id', $materialId, PDO::PARAM_INT);
        $stmt->execute();
        $owned = (int) $stmt->fetchColumn();
        if ($owned !== $companyId) throw new RuntimeException('not_owned');

        $this->materials->softDelete($materialId);
        Logger::audit('material.delete', ['material_id' => $materialId, 'company_id' => $companyId]);
    }
}
