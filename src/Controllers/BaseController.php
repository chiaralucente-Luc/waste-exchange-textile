<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

abstract class BaseController
{
    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        return Response::view($template, $data, $status);
    }

    protected function redirect(string $url, int $status = 302): Response
    {
        return Response::redirect($url, $status);
    }

    protected function back(string $fallback = '/'): Response
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $path = parse_url($ref, PHP_URL_PATH) ?: $fallback;
        return $this->redirect(safe_redirect($path, $fallback));
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function abort(int $code, string $message = ''): Response
    {
        return Response::abort($code, $message);
    }

    protected function requireLevel(int $min): void
    {
        if (!Auth::hasLevel($min)) {
            Logger::security('controller.level_deny', [
                'user_id'  => Auth::id(),
                'required' => $min,
                'actual'   => Auth::level(),
            ]);
            Response::abort(403)->send();
            exit;
        }
    }

    protected function flashSuccess(string $msg): void { Session::flash('success', $msg); }
    protected function flashError(string $msg): void   { Session::flash('error', $msg); }
    protected function flashInfo(string $msg): void    { Session::flash('info', $msg); }
}
