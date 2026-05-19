<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Repositories\PublicationRepository;

final class ModerationService
{
    public function __construct(
        private PublicationRepository $pubs = new PublicationRepository()
    ) {}

    public function approve(int $pubId, int $adminId): void
    {
        $this->pubs->approve($pubId, $adminId);
        Logger::audit('publication.approve', ['publication_id' => $pubId, 'admin_id' => $adminId]);
    }

    public function suspend(int $pubId, int $adminId, string $note): void
    {
        $this->pubs->suspend($pubId, $adminId, $note);
        Logger::audit('publication.suspend', ['publication_id' => $pubId, 'admin_id' => $adminId]);
    }

    public function remove(int $pubId, int $adminId, string $note): void
    {
        $this->pubs->remove($pubId, $adminId, $note);
        Logger::audit('publication.remove', ['publication_id' => $pubId, 'admin_id' => $adminId]);
    }
}
