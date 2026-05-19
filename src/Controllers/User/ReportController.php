<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\ReportRepository;
use PDO;

final class ReportController extends BaseController
{
    public function store(Request $req, array $params): Response
    {
        $materialId = (int) ($params['id'] ?? 0);
        if ($materialId <= 0) return $this->abort(404);

        $v = Validator::make($req->all(), [
            'motivo' => ['required','enum:pericoloso,spam,frode,informazioni_errate,altro'],
            'note'   => ['string','max:1000','strip_tags:'],
        ]);
        if (!$v->passes()) {
            $this->flashError('Motivo segnalazione mancante.');
            return $this->redirect('/materiali/' . $materialId);
        }
        $clean = $v->clean();

        $repo = new ReportRepository();
        $reportId = $repo->create($materialId, (int) Auth::id(), (string) $clean['motivo'], (string) ($clean['note'] ?? ''));

        // Sospensione cautelare automatica se motivo "pericoloso"
        if ($clean['motivo'] === 'pericoloso') {
            $stmt = Database::pdo()->prepare(
                'UPDATE publications SET status = "sospesa", moderation_note = "Sospensione automatica: segnalazione materiale pericoloso"
                 WHERE material_id = :m AND status = "attiva"'
            );
            $stmt->bindValue(':m', $materialId, PDO::PARAM_INT);
            $stmt->execute();
            Logger::security('publication.auto_suspend', ['material_id' => $materialId, 'report_id' => $reportId]);
        }

        Logger::audit('report.create', ['report_id' => $reportId, 'material_id' => $materialId, 'motivo' => $clean['motivo']]);
        $this->flashInfo('Segnalazione inviata. Verrà revisionata dai moderatori.');
        return $this->redirect('/materiali/' . $materialId);
    }
}
