<?php
declare(strict_types=1);

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\AuditLogRepository;

final class AuditLogController extends BaseController
{
    public function index(Request $req, array $params): Response
    {
        $page = max(1, (int) ($req->query('page') ?? 1));
        $items = (new AuditLogRepository())->listRecent(100, ($page - 1) * 100);
        return $this->view('superadmin/audit', [
            'title' => 'Audit log',
            'items' => $items,
            'page'  => $page,
        ]);
    }
}
