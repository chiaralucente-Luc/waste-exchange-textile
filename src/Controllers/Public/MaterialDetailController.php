<?php
declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Encryption;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\MaterialRepository;

final class MaterialDetailController extends BaseController
{
    public function show(Request $req, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) return $this->abort(404);

        $repo = new MaterialRepository();
        $mat = $repo->findById($id);
        if (!$mat || $mat['publication_status'] !== 'attiva') return $this->abort(404);

        $photos = $repo->photosByMaterial($id);

        $enc = new Encryption((string) Env::required('APP_KEY'), (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'));
        $repo->recordView($id, Auth::id(), $enc->anonHash($req->ip()));

        return $this->view('public/material_detail', [
            'title'    => $mat['titolo'] . ' — Waste Exchange Textile',
            'material' => $mat,
            'photos'   => $photos,
            'can_contact' => Auth::hasLevel(1) && Auth::companyId() !== (int) $mat['company_id'],
        ]);
    }
}
