<?php
declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class HealthController extends BaseController
{
    public function check(Request $req, array $params): Response
    {
        try {
            Database::pdo()->query('SELECT 1');
            return $this->json(['status' => 'ok', 'ts' => date('c')]);
        } catch (\Throwable $e) {
            return $this->json(['status' => 'fail', 'reason' => 'db'], 503);
        }
    }
}
