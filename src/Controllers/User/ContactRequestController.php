<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\ContactRequestService;

final class ContactRequestController extends BaseController
{
    public function store(Request $req, array $params): Response
    {
        $materialId = (int) ($params['id'] ?? 0);
        if ($materialId <= 0) return $this->abort(404);
        if (Auth::companyId() === null) {
            $this->flashError('Account non collegato a un\'azienda.');
            return $this->redirect('/materiali/' . $materialId);
        }

        $v = Validator::make($req->all(), [
            'messaggio' => ['string','max:500','strip_tags:'],
        ]);
        $v->passes();
        $clean = $v->clean();

        try {
            $svc = new ContactRequestService();
            $svc->create($materialId, (int) Auth::id(), (int) Auth::companyId(), $clean['messaggio'] ?? null);
            $this->flashSuccess('Richiesta di contatto inviata.');
        } catch (\Throwable $e) {
            $msg = match($e->getMessage()) {
                'material_not_available'    => 'Materiale non più disponibile.',
                'cannot_self_contact'       => 'Non puoi contattare la tua stessa azienda.',
                'rate_limit_target_company' => 'Hai già contattato questa azienda 3 volte oggi.',
                default                     => 'Errore nell\'invio richiesta.',
            };
            Logger::warning('contact_request.fail', ['err' => $e->getMessage(), 'user_id' => Auth::id(), 'material_id' => $materialId]);
            $this->flashError($msg);
        }

        return $this->redirect('/materiali/' . $materialId);
    }
}
