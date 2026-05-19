<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\CompanyRepository;

final class CompanyVerifyController extends BaseController
{
    public function index(Request $req, array $params): Response
    {
        $status = (string) ($req->query('status') ?? 'pending');
        $status = in_array($status, ['pending','verified','suspended'], true) ? $status : 'pending';
        $items = (new CompanyRepository())->listByStatus($status);
        return $this->view('admin/companies', [
            'title'  => 'Aziende — ' . ucfirst($status),
            'status' => $status,
            'items'  => $items,
        ]);
    }

    public function verify(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        try {
            (new CompanyRepository())->verify($id, (int) Auth::id());
            Logger::audit('company.verify', ['company_id' => $id, 'admin_id' => Auth::id()]);
            $this->flashSuccess('Azienda verificata + utenti collegati attivati.');
        } catch (\Throwable $e) {
            $this->flashError('Errore verifica.');
        }
        return $this->redirect('/admin/aziende?status=pending');
    }

    public function suspend(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        (new CompanyRepository())->suspend($id, (int) Auth::id());
        Logger::audit('company.suspend', ['company_id' => $id, 'admin_id' => Auth::id()]);
        $this->flashInfo('Azienda sospesa.');
        return $this->redirect('/admin/aziende?status=verified');
    }
}
