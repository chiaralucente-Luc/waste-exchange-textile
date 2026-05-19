<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use RuntimeException;

/**
 * Persist materiale pubblicato quando DB e' irraggiungibile o autore anonimo.
 * Sync poi via CLI o opportunistico.
 */
final class PendingMaterialStore
{
    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? (dirname(__DIR__, 2) . '/storage/pending_materials');
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0770, true);
        }
    }

    public function save(array $payload): string
    {
        foreach (['titolo','categoria','quantita_kg','area'] as $k) {
            if (!array_key_exists($k, $payload) || $payload[$k] === '' || $payload[$k] === null) {
                throw new RuntimeException("PendingMaterial: campo richiesto: $k");
            }
        }
        $token = bin2hex(random_bytes(16));
        $env = [
            'token'      => $token,
            'created_at' => date('c'),
            'version'    => 1,
            'payload'    => [
                'titolo'         => (string) $payload['titolo'],
                'categoria'      => (string) $payload['categoria'],
                'quantita_kg'    => (float)  $payload['quantita_kg'],
                'unita'          => (string) ($payload['unita']        ?? 'kg'),
                'area'           => (string) $payload['area'],
                'composizione'   => (string) ($payload['composizione'] ?? ''),
                'colore'         => (string) ($payload['colore']       ?? ''),
                'descrizione'    => (string) ($payload['descrizione']  ?? ''),
                'ragione_sociale'=> (string) ($payload['ragione_sociale'] ?? 'Anonimo'),
                'ip_hash'        => (string) ($payload['ip_hash'] ?? ''),
            ],
        ];
        $file = $this->dir . DIRECTORY_SEPARATOR . $token . '.json';
        if (file_put_contents($file, json_encode($env, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            throw new RuntimeException('PendingMaterial: write fail');
        }
        @chmod($file, 0640);
        Logger::info('pending_material.saved', ['token' => substr($token, 0, 8)]);
        return $token;
    }

    /**
     * Lista tutti i pending materials, formato compatibile con view material_list.
     * @return array<int, array<string, mixed>>
     */
    public function listForView(): array
    {
        if (!is_dir($this->dir)) return [];
        $out = [];
        foreach (scandir($this->dir) ?: [] as $f) {
            if (!str_ends_with($f, '.json')) continue;
            $raw = @file_get_contents($this->dir . DIRECTORY_SEPARATOR . $f);
            if ($raw === false) continue;
            try {
                $env = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
                if (!is_array($env)) continue;
                $p = $env['payload'] ?? [];
                $out[] = [
                    'id'             => 'pending-' . (string) ($env['token'] ?? ''),
                    'titolo'         => (string) ($p['titolo'] ?? ''),
                    'categoria'      => (string) ($p['categoria'] ?? 'altro'),
                    'quantita_kg'    => (string) ($p['quantita_kg'] ?? '0'),
                    'unita'          => (string) ($p['unita'] ?? 'kg'),
                    'area'           => (string) ($p['area'] ?? 'altro'),
                    'composizione'   => (string) ($p['composizione'] ?? ''),
                    'colore'         => (string) ($p['colore'] ?? ''),
                    'descrizione'    => (string) ($p['descrizione'] ?? ''),
                    'ragione_sociale'=> (string) ($p['ragione_sociale'] ?? 'Anonimo'),
                    'thumb'          => null,
                    'approved_at'    => (string) ($env['created_at'] ?? ''),
                    'is_pending'     => true,
                ];
            } catch (\Throwable) { /* skip */ }
        }
        // Sort by created_at desc
        usort($out, static fn($a, $b) => strcmp((string) $b['approved_at'], (string) $a['approved_at']));
        return $out;
    }

    public function count(): int
    {
        if (!is_dir($this->dir)) return 0;
        return count(glob($this->dir . DIRECTORY_SEPARATOR . '*.json') ?: []);
    }

    public function delete(string $token): bool
    {
        $token = preg_replace('/[^a-f0-9]/', '', $token);
        if ($token === '' || strlen($token) !== 32) return false;
        $file = $this->dir . DIRECTORY_SEPARATOR . $token . '.json';
        return is_file($file) ? @unlink($file) : false;
    }
}
