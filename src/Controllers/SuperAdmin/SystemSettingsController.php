<?php
declare(strict_types=1);

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;

final class SystemSettingsController extends BaseController
{
    public function show(Request $req, array $params): Response
    {
        $dbInfo = ['status' => 'down', 'version' => null, 'tables' => 0];
        $pdo = Database::tryPdo();
        if ($pdo !== null) {
            try {
                $dbInfo['status']  = 'up';
                $dbInfo['version'] = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
                $dbInfo['tables']  = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();
            } catch (\Throwable) { /* keep down */ }
        }

        return $this->view('superadmin/settings', [
            'title'   => 'Impostazioni sistema',
            'db'      => $dbInfo,
            'app_env' => (string) Env::get('APP_ENV', 'production'),
            'php'     => PHP_VERSION,
            'logs_path' => realpath(dirname(__DIR__, 3) . '/storage/logs') ?: '?',
        ]);
    }
}
