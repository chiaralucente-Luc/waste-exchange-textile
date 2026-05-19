<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;

final class LogoutController extends BaseController
{
    public function logout(Request $req, array $params): Response
    {
        $uid = Auth::id();
        Auth::logout();
        if ($uid !== null) {
            Logger::audit('user.logout', ['user_id' => $uid]);
        }
        return $this->redirect('/login');
    }
}
