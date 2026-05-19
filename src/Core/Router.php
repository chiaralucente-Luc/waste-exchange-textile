<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, params:string[], handler:string, level:int|string}> */
    private array $routes = [];

    public function load(array $definitions): void
    {
        foreach ($definitions as $def) {
            [$method, $uri, $handler, $level] = $def;
            $this->add($method, $uri, $handler, $level);
        }
    }

    private function add(string $method, string $uri, string $handler, int|string $level): void
    {
        $params = [];
        $regex = preg_replace_callback('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', function ($m) use (&$params) {
            $params[] = $m[1];
            return '([^/]+)';
        }, $uri);
        $regex = '#^' . $regex . '$#';
        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => $uri,
            'regex'   => $regex,
            'params'  => $params,
            'handler' => $handler,
            'level'   => $level,
        ];
    }

    /**
     * @return array{handler:string, level:int|string, params:array<string,string>}|null
     */
    public function match(string $method, string $path): ?array
    {
        $method = strtoupper($method);
        foreach ($this->routes as $r) {
            if ($r['method'] !== $method) continue;
            if (!preg_match($r['regex'], $path, $m)) continue;
            array_shift($m);
            $params = [];
            foreach ($r['params'] as $i => $name) {
                $params[$name] = $m[$i] ?? '';
            }
            return [
                'handler' => $r['handler'],
                'level'   => $r['level'],
                'params'  => $params,
            ];
        }
        return null;
    }
}
