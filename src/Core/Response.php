<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    private int $status = 200;
    private array $headers = [];
    private string $body = '';

    public function status(int $code): self    { $this->status = $code; return $this; }
    public function header(string $k, string $v): self { $this->headers[$k] = $v; return $this; }
    public function body(string $b): self      { $this->body = $b; return $this; }

    public static function make(string $body = '', int $status = 200, array $headers = []): self
    {
        $r = new self();
        $r->body = $body;
        $r->status = $status;
        $r->headers = $headers;
        return $r;
    }

    public static function json(mixed $data, int $status = 200): self
    {
        $r = new self();
        $r->status  = $status;
        $r->headers['Content-Type'] = 'application/json; charset=utf-8';
        $r->body = json_encode($data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_THROW_ON_ERROR
        );
        return $r;
    }

    public static function redirect(string $url, int $status = 302): self
    {
        $r = new self();
        $r->status  = $status;
        $r->headers['Location'] = $url;
        return $r;
    }

    public static function view(string $template, array $data = [], int $status = 200): self
    {
        return self::make(View::render($template, $data), $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function abort(int $code, string $message = ''): self
    {
        $tpl = match(true) {
            $code === 403 => 'errors/403',
            $code === 404 => 'errors/404',
            $code === 419 => 'errors/419',
            $code === 429 => 'errors/429',
            $code === 503 => 'errors/503',
            default       => 'errors/500',
        };
        if (View::exists($tpl)) {
            return self::view($tpl, ['code' => $code, 'message' => $message], $code);
        }
        return self::make("Error $code", $code);
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $k => $v) {
                header("$k: $v", true);
            }
        }
        echo $this->body;
    }
}
