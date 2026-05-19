<?php
declare(strict_types=1);

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;

final class ImportExcelController extends BaseController
{
    public function showForm(Request $req, array $params): Response
    {
        return $this->view('manager/import_excel', [
            'title' => 'Import materiali da Excel',
            'note'  => 'Funzionalità in arrivo. Richiede PhpSpreadsheet via Composer.',
        ]);
    }

    public function upload(Request $req, array $params): Response
    {
        // Placeholder: implementazione completa richiede phpoffice/phpspreadsheet
        // Schema atteso colonne: A=titolo B=categoria C=quantita_kg D=descrizione E=area
        $this->flashInfo('Funzione import Excel non ancora attiva in MVP. Caricamento manuale via /gestore/materiali/nuovo.');
        return $this->redirect('/gestore/materiali');
    }
}
