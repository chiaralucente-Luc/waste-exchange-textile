<?php
declare(strict_types=1);

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\MaterialRepository;
use App\Services\MaterialService;

final class MaterialController extends BaseController
{
    public function index(Request $req, array $params): Response
    {
        $repo = new MaterialRepository();
        $items = $repo->listByCompany((int) Auth::companyId());
        return $this->view('manager/material_index', [
            'title' => 'I miei materiali',
            'items' => $items,
        ]);
    }

    public function create(Request $req, array $params): Response
    {
        return $this->view('manager/material_form', [
            'title'  => 'Nuovo materiale',
            'action' => '/gestore/materiali',
            'item'   => [],
        ]);
    }

    public function store(Request $req, array $params): Response
    {
        $v = $this->validateForm($req);
        if (!$v->passes()) {
            flash_old($req->all());
            $this->flashError('Verifica i campi: ' . implode(', ', array_keys($v->errors())));
            return $this->redirect('/gestore/materiali/nuovo');
        }
        $clean = $v->clean();

        try {
            $svc = new MaterialService();
            $id = $svc->create((int) Auth::companyId(), (int) Auth::id(), $clean);
            $this->flashSuccess('Materiale inviato in revisione. Visibile dopo approvazione (entro 24h).');
            return $this->redirect('/gestore/materiali');
        } catch (\Throwable $e) {
            Logger::error('material.store_fail', ['msg' => $e->getMessage(), 'user_id' => Auth::id()]);
            $this->flashError($e->getMessage() === 'Azienda non verificata'
                ? 'La tua azienda non è ancora stata verificata.'
                : 'Errore creazione materiale.');
            return $this->redirect('/gestore/materiali/nuovo');
        }
    }

    public function edit(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $repo = new MaterialRepository();
        $item = $repo->findById($id);
        if (!$item || (int) $item['company_id'] !== (int) Auth::companyId()) return $this->abort(404);
        return $this->view('manager/material_form', [
            'title'  => 'Modifica materiale',
            'action' => '/gestore/materiali/' . $id,
            'item'   => $item,
        ]);
    }

    public function update(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $v = $this->validateForm($req);
        if (!$v->passes()) {
            $this->flashError('Verifica i campi.');
            return $this->redirect('/gestore/materiali/' . $id . '/modifica');
        }
        try {
            (new MaterialService())->update($id, (int) Auth::companyId(), $v->clean());
            $this->flashSuccess('Materiale aggiornato.');
        } catch (\Throwable $e) {
            $this->flashError('Errore aggiornamento.');
        }
        return $this->redirect('/gestore/materiali');
    }

    public function destroy(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        try {
            (new MaterialService())->delete($id, (int) Auth::companyId());
            $this->flashSuccess('Materiale rimosso.');
        } catch (\Throwable $e) {
            $this->flashError('Errore rimozione.');
        }
        return $this->redirect('/gestore/materiali');
    }

    private function validateForm(Request $req): \App\Core\Validator
    {
        return Validator::make($req->all(), [
            'titolo'       => ['required','string','min:3','max:200','no_html'],
            'categoria'    => ['required','enum:ritagli,filati,tessuti,denim,surplus,altro'],
            'quantita_kg' => ['required','numeric','min:0.01','max:100000'],
            'unita'        => ['enum:kg,tonnellate,metri,pezzi,bobine'],
            'descrizione' => ['string','max:2000','strip_tags:<p><br>'],
            'area'         => ['required','enum:prato,empoli,altro'],
            'colore'       => ['string','max:50','no_html'],
            'composizione' => ['string','max:200','no_html'],
        ]);
    }
}
