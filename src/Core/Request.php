<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private array $query;
    private array $post;
    private array $server;
    private array $cookies;
    private array $files;
    private string $method;
    private string $path;

    public function __construct()
    {
        $this->query   = $_GET    ?? [];
        $this->post    = $_POST   ?? [];
        $this->server  = $_SERVER ?? [];
        $this->cookies = $_COOKIE ?? [];
        $this->files   = $_FILES  ?? [];
        $this->method  = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');

        // Support method override via _method (POST con campo hidden _method=PUT/PATCH/DELETE)
        if ($this->method === 'POST' && isset($this->post['_method'])) {
            $override = strtoupper((string) $this->post['_method']);
            if (in_array($override, ['PUT','PATCH','DELETE'], true)) {
                $this->method = $override;
            }
        }

        $uri = $this->server['REQUEST_URI'] ?? '/';
        $this->path = parse_url($uri, PHP_URL_PATH) ?: '/';
        // Normalizza: rimuove trailing slash (eccetto root)
        if ($this->path !== '/' && str_ends_with($this->path, '/')) {
            $this->path = rtrim($this->path, '/');
        }
    }

    public function method(): string { return $this->method; }
    public function path(): string   { return $this->path; }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }
    public function query(string $key, mixed $default = null): mixed { return $this->query[$key] ?? $default; }
    public function post(string $key, mixed $default = null): mixed  { return $this->post[$key]  ?? $default; }
    public function all(): array  { return $this->query + $this->post; }
    public function only(array $keys): array
    {
        $out = []; $all = $this->all();
        foreach ($keys as $k) if (array_key_exists($k, $all)) $out[$k] = $all[$k];
        return $out;
    }

    public function file(string $key): ?array { return $this->files[$key] ?? null; }
    public function cookie(string $key, mixed $default = null): mixed { return $this->cookies[$key] ?? $default; }
    public function header(string $name): ?string
    {
        $k = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$k] ?? null;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return (string) ($this->server['HTTP_USER_AGENT'] ?? '');
    }

    public function isHttps(): bool
    {
        $proto = $this->server['HTTPS'] ?? '';
        $fwd   = $this->header('X-Forwarded-Proto') ?? '';
        return ($proto !== '' && strtolower($proto) !== 'off') || strtolower($fwd) === 'https';
    }

    public function expectsJson(): bool
    {
        $accept = $this->header('Accept') ?? '';
        return str_contains($accept, 'application/json');
    }
}
