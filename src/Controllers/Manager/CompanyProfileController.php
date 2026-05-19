<?php
declare(strict_types=1);

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\CompanyRepository;

final class CompanyProfileController extends BaseController
{
    public function edit(Request $req, array $params): Response
    {
        $repo = new CompanyRepository();
        $company = $repo->findById((int) Auth::companyId());
        if (!$company) return $this->abort(404);
        return $this->view('manager/company_profile', [
            'title'   => 'Profilo azienda',
            'company' => $company,
        ]);
    }

    public function update(Request $req, array $params): Response
    {
        $v = Validator::make($req->all(), [
            'ragione_sociale' => ['required','string','min:3','max:200','no_html'],
            'area'            => ['required','enum:prato,empoli,altro'],
            'indirizzo'       => ['string','max:255','no_html'],
            'citta'           => ['string','max:100','no_html'],
            'cap'             => ['regex:/^[0-9]{0,10}$/'],
            'sito_web'        => ['url','max:255'],
            'settore'         => ['string','max:100','no_html'],
            'descrizione'     => ['string','max:2000','strip_tags:<p><br>'],
        ]);
        if (!$v->passes()) {
            flash_old($req->all());
            $this->flashError('Verifica i campi.');
            return $this->redirect('/gestore/azienda');
        }
        try {
            (new CompanyRepository())->updateProfile((int) Auth::companyId(), $v->clean());
            Logger::audit('company.update', ['company_id' => Auth::companyId(), 'user_id' => Auth::id()]);
            $this->flashSuccess('Profilo aggiornato.');
        } catch (\Throwable $e) {
            $this->flashError('Errore salvataggio.');
        }
        return $this->redirect('/gestore/azienda');
    }
}
