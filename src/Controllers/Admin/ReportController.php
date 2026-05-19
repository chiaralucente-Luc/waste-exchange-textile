<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ReportRepository;

final class ReportController extends BaseController
{
    public function index(Request $req, array $params): Response
    {
        $items = (new ReportRepository())->listOpen(100);
        return $this->view('admin/reports', [
            'title' => 'Segnalazioni aperte',
            'items' => $items,
        ]);
    }

    public function handle(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $decision = (string) $req->post('decisione');
        $confirmed = $decision === 'confermata';
        (new ReportRepository())->close($id, (int) Auth::id(), $confirmed);
        Logger::audit('report.handle', ['report_id' => $id, 'admin_id' => Auth::id(), 'decision' => $decision]);
        $this->flashSuccess('Segnalazione chiusa (' . ($confirmed ? 'confermata' : 'respinta') . ').');
        return $this->redirect('/admin/segnalazioni');
    }
}
