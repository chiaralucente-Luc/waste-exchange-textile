<?php
declare(strict_types=1);

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\UserRepository;

final class RoleManagementController extends BaseController
{
    public function assign(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $v = Validator::make($req->all(), [
            'level' => ['required','integer','min:0','max:3'],
        ]);
        if (!$v->passes()) {
            $this->flashError('Livello deve essere 0..3. SuperAdmin (L4) solo via CLI bootstrap.');
            return $this->redirect('/superadmin/utenti');
        }
        $newLevel = (int) $v->clean()['level'];
        if ($id === (int) Auth::id()) {
            $this->flashError('Non puoi modificare il tuo ruolo.');
            return $this->redirect('/superadmin/utenti');
        }
        try {
            (new UserRepository())->setRoleLevel($id, $newLevel);
            Logger::audit('role.assign', ['target_user_id' => $id, 'new_level' => $newLevel, 'actor_id' => Auth::id()]);
            $this->flashSuccess('Ruolo aggiornato.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        return $this->redirect('/superadmin/utenti');
    }
}
