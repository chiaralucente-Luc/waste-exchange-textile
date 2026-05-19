<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ContactRequestRepository;
use App\Repositories\MaterialRepository;

final class DashboardController extends BaseController
{
    public function index(Request $req, array $params): Response
    {
        $sentRepo = new ContactRequestRepository();
        $sent = Database::tryPdo() ? $sentRepo->listSent((int) Auth::id(), 50) : [];

        $myMaterials = [];
        if (Database::tryPdo() && Auth::companyId()) {
            $myMaterials = (new MaterialRepository())->listByCompany((int) Auth::companyId());
        }

        return $this->view('user/dashboard', [
            'title'        => 'Dashboard',
            'sent'         => $sent,
            'my_materials' => $myMaterials,
            'is_manager'   => Auth::hasLevel(2),
        ]);
    }
}
