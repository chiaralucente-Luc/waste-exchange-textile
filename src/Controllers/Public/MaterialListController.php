<?php
declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Data\SampleMaterials;
use App\Repositories\MaterialRepository;
use App\Services\PendingMaterialStore;

final class MaterialListController extends BaseController
{
    public function index(Request $req, array $params): Response
    {
        $v = Validator::make($req->all(), [
            'categoria' => ['enum:,ritagli,filati,tessuti,denim,surplus,altro'],
            'area'      => ['enum:,prato,empoli,altro'],
            'q'         => ['string','max:100'],
            'page'      => ['integer'],
        ]);
        $v->passes();
        $clean = $v->clean();

        $page    = max(1, min(999, (int) ($clean['page'] ?? 1)));
        $perPage = 20;
        $filters = array_filter([
            'categoria' => $clean['categoria'] ?? null,
            'area'      => $clean['area'] ?? null,
            'q'         => $clean['q'] ?? null,
        ]);

        $dbMaterials = [];
        $pdo = Database::tryPdo();
        if ($pdo !== null) {
            try {
                $repo        = new MaterialRepository();
                $dbMaterials = $repo->search($filters, $page, $perPage);
            } catch (\Throwable) {
                $dbMaterials = [];
            }
        }

        $pendingMaterials = $this->applyFilter(
            (new PendingMaterialStore())->listForView(),
            $filters
        );

        // SEMPRE includi sample data — sono il catalogo demo del distretto.
        $sampleMaterials = SampleMaterials::filter($filters);

        // Ordine: pending (utenti) → DB (verificate) → sample (demo)
        $materials = array_merge($pendingMaterials, $dbMaterials, $sampleMaterials);
        $total     = count($materials);

        return $this->view('public/material_list', [
            'title'      => 'Materiali tessili disponibili',
            'materials'  => $materials,
            'filters'    => $filters,
            'total'      => $total,
            'page'       => $page,
            'per_page'   => $perPage,
            'auth_level' => Auth::level(),
            'using_mock' => empty($dbMaterials),
        ]);
    }

    private function applyFilter(array $items, array $filters): array
    {
        $cat  = strtolower((string) ($filters['categoria'] ?? ''));
        $area = strtolower((string) ($filters['area'] ?? ''));
        $q    = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        return array_values(array_filter($items, static function (array $m) use ($cat, $area, $q): bool {
            if ($cat !== '' && (string) $m['categoria'] !== $cat) return false;
            if ($area !== '' && (string) $m['area'] !== $area) return false;
            if ($q !== '') {
                $blob = mb_strtolower(implode(' ', [
                    (string) ($m['titolo'] ?? ''),
                    (string) ($m['descrizione'] ?? ''),
                    (string) ($m['composizione'] ?? ''),
                    (string) ($m['colore'] ?? ''),
                ]));
                if (!str_contains($blob, $q)) return false;
            }
            return true;
        }));
    }
}
