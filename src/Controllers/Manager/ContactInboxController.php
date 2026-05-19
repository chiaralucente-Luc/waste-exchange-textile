<?php
declare(strict_types=1);

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Encryption;
use App\Core\Env;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\ContactRequestRepository;
use App\Services\ContactRequestService;

final class ContactInboxController extends BaseController
{
    public function index(Request $req, array $params): Response
    {
        $repo = new ContactRequestRepository();
        $rows = $repo->listForCompanyInbox((int) Auth::companyId());

        $enc = new Encryption((string) Env::required('APP_KEY'), (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'));

        // Marca come "visualizzata" tutte quelle ancora "inviata"
        foreach ($rows as $r) {
            if ($r['status'] === 'inviata') $repo->markViewed((int) $r['id']);
        }

        return $this->view('manager/contact_inbox', [
            'title' => 'Richieste ricevute',
            'rows'  => $rows,
        ]);
    }

    public function reply(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $v = Validator::make($req->all(), [
            'risposta' => ['required','string','min:1','max:1500','strip_tags:<p><br>'],
        ]);
        if (!$v->passes()) {
            $this->flashError('Risposta non valida.');
            return $this->redirect('/gestore/richieste');
        }
        try {
            (new ContactRequestService())->reply($id, (int) Auth::companyId(), (string) $v->clean()['risposta']);
            $this->flashSuccess('Risposta inviata.');
        } catch (\Throwable $e) {
            Logger::warning('reply.fail', ['msg' => $e->getMessage(), 'request_id' => $id]);
            $this->flashError('Impossibile rispondere a questa richiesta.');
        }
        return $this->redirect('/gestore/richieste');
    }
}
