<?php
declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class HomeController extends BaseController
{
    public function index(Request $req, array $params): Response
    {
        $count = 0;
        $dbDown = false;
        $pdo = Database::tryPdo();
        if ($pdo !== null) {
            try {
                $count = (int) ($pdo->query('SELECT COUNT(*) FROM publications WHERE status = "attiva"')->fetchColumn() ?: 0);
            } catch (\Throwable) {
                $dbDown = true;
            }
        } else {
            $dbDown = true;
        }

        return $this->view('public/home', [
            'title'         => 'Waste Exchange Textile',
            'active_count'  => $count,
            'db_down'       => $dbDown,
        ]);
    }
}
