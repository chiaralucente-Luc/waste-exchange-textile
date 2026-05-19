<?php
declare(strict_types=1);

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\UserRepository;
use App\Services\GdprService;

final class UserManagementController extends BaseController
{
    public function index(Request $req, array $params): Response
    {
        $page = max(1, (int) ($req->query('page') ?? 1));
        $items = (new UserRepository())->listAll(100, ($page - 1) * 100);
        return $this->view('superadmin/users', [
            'title' => 'Utenti',
            'items' => $items,
            'page'  => $page,
        ]);
    }

    public function suspend(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id === (int) Auth::id()) {
            $this->flashError('Non puoi sospendere te stesso.');
            return $this->redirect('/superadmin/utenti');
        }
        (new UserRepository())->setStatus($id, 'suspended');
        Logger::audit('user.suspend', ['target_user_id' => $id, 'actor_id' => Auth::id()]);
        $this->flashInfo('Utente sospeso.');
        return $this->redirect('/superadmin/utenti');
    }

    public function gdprErase(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id === (int) Auth::id()) {
            $this->flashError('Non puoi cancellare te stesso da qui. Usa /account/oblio.');
            return $this->redirect('/superadmin/utenti');
        }
        (new GdprService())->erase($id);
        Logger::audit('gdpr.erase.by_admin', ['target_user_id' => $id, 'actor_id' => Auth::id()]);
        $this->flashSuccess('Utente cancellato (GDPR).');
        return $this->redirect('/superadmin/utenti');
    }
}
