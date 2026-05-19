<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\PublicationRepository;
use App\Services\ModerationService;

final class ModerationController extends BaseController
{
    public function queue(Request $req, array $params): Response
    {
        $items = (new PublicationRepository())->listPending(100);
        return $this->view('admin/moderation', [
            'title' => 'Coda moderazione',
            'items' => $items,
        ]);
    }

    public function approve(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        (new ModerationService())->approve($id, (int) Auth::id());
        $this->flashSuccess('Pubblicazione approvata.');
        return $this->redirect('/admin/moderazione');
    }

    public function suspend(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $v = Validator::make($req->all(), ['motivo' => ['required','string','min:3','max:500','strip_tags:']]);
        if (!$v->passes()) {
            $this->flashError('Motivo obbligatorio.');
            return $this->redirect('/admin/moderazione');
        }
        (new ModerationService())->suspend($id, (int) Auth::id(), (string) $v->clean()['motivo']);
        $this->flashInfo('Pubblicazione sospesa.');
        return $this->redirect('/admin/moderazione');
    }

    public function remove(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $v = Validator::make($req->all(), ['motivo' => ['required','string','min:3','max:500','strip_tags:']]);
        if (!$v->passes()) {
            $this->flashError('Motivo obbligatorio.');
            return $this->redirect('/admin/moderazione');
        }
        (new ModerationService())->remove($id, (int) Auth::id(), (string) $v->clean()['motivo']);
        $this->flashInfo('Pubblicazione rimossa.');
        return $this->redirect('/admin/moderazione');
    }
}
