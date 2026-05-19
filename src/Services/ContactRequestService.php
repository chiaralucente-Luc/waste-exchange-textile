<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Encryption;
use App\Core\Env;
use App\Core\Logger;
use App\Repositories\ContactRequestRepository;
use App\Repositories\MaterialRepository;
use PDO;
use RuntimeException;

final class ContactRequestService
{
    public function __construct(
        private ContactRequestRepository $repo      = new ContactRequestRepository(),
        private MaterialRepository       $materials = new MaterialRepository()
    ) {}

    public function create(int $materialId, int $requesterUserId, int $requesterCompanyId, ?string $message): int
    {
        $mat = $this->materials->findById($materialId);
        if (!$mat || $mat['publication_status'] !== 'attiva') {
            throw new RuntimeException('material_not_available');
        }
        if ((int) $mat['company_id'] === $requesterCompanyId) {
            throw new RuntimeException('cannot_self_contact');
        }
        $perDay = $this->repo->countByRequesterTodayToTarget($requesterUserId, (int) $mat['company_id']);
        if ($perDay >= 3) {
            throw new RuntimeException('rate_limit_target_company');
        }

        $enc = new Encryption((string) Env::required('APP_KEY'), (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'));
        $msgEnc = $message !== null && $message !== '' ? $enc->encrypt(substr($message, 0, 500)) : null;

        $id = $this->repo->create([
            'material_id'          => $materialId,
            'publication_id'       => (int) $mat['publication_id'],
            'requester_user_id'    => $requesterUserId,
            'requester_company_id' => $requesterCompanyId,
            'target_company_id'    => (int) $mat['company_id'],
            'message_enc'          => $msgEnc,
        ]);

        Logger::audit('contact_request.create', [
            'request_id' => $id, 'material_id' => $materialId,
            'requester_user_id' => $requesterUserId, 'target_company_id' => (int) $mat['company_id'],
        ]);
        return $id;
    }

    public function reply(int $requestId, int $companyId, string $response): void
    {
        $r = $this->repo->findById($requestId);
        if (!$r) throw new RuntimeException('not_found');
        if ((int) $r['target_company_id'] !== $companyId) throw new RuntimeException('not_owned');

        $enc = new Encryption((string) Env::required('APP_KEY'), (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'));
        $this->repo->reply($requestId, $enc->encrypt(substr($response, 0, 1500)));

        Logger::audit('contact_request.reply', ['request_id' => $requestId, 'company_id' => $companyId]);
    }
}
