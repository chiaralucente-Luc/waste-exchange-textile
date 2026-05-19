<?php
declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;

final class LegalController extends BaseController
{
    private const POLICY_VERSION = '1.0';
    private const LAST_UPDATED   = '2026-05-18';

    public function terms(Request $req, array $params): Response
    {
        return $this->view('legal/terms', [
            'title'         => 'Termini di Servizio',
            'version'       => self::POLICY_VERSION,
            'last_updated'  => self::LAST_UPDATED,
            'app_url'       => (string) Env::get('APP_URL', ''),
        ]);
    }

    public function privacy(Request $req, array $params): Response
    {
        return $this->view('legal/privacy', [
            'title'         => 'Privacy Policy',
            'version'       => self::POLICY_VERSION,
            'last_updated'  => self::LAST_UPDATED,
            'app_url'       => (string) Env::get('APP_URL', ''),
        ]);
    }

    public function cookie(Request $req, array $params): Response
    {
        return $this->view('legal/cookie', [
            'title'         => 'Cookie Policy',
            'version'       => self::POLICY_VERSION,
            'last_updated'  => self::LAST_UPDATED,
        ]);
    }
}
