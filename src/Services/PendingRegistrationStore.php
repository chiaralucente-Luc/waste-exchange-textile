<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use RuntimeException;

/**
 * Persist registration payloads su filesystem quando DB non raggiungibile.
 * Sync poi via CLI o opportunistico (vedi GdprService::flushPending).
 *
 * Sicurezza:
 *  - Payload contiene email_enc (AES-256-GCM) + password_hash (bcrypt) + email_hash
 *  - File chmod 0600 (solo owner)
 *  - Directory denied via .htaccess (fuori da public/, sotto storage/)
 */
final class PendingRegistrationStore
{
    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? (dirname(__DIR__, 2) . '/storage/pending_registrations');
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0770, true);
        }
    }

    /**
     * Salva richiesta di registrazione pending. Ritorna token.
     */
    public function save(array $payload): string
    {
        // Defense: requisiti
        foreach (['email_hash','email_enc','password_hash','ragione_sociale','partita_iva','partita_iva_hash','area'] as $k) {
            if (!array_key_exists($k, $payload)) {
                throw new RuntimeException("PendingRegistration: chiave mancante $k");
            }
        }

        // Dedup per email_hash: se gia' pending, ritorna token esistente senza riscrivere
        foreach ($this->all() as $token => $existing) {
            if (hash_equals((string) ($existing['email_hash'] ?? ''), (string) $payload['email_hash'])) {
                return $token;
            }
        }

        $token = bin2hex(random_bytes(16));
        $envelope = [
            'token'      => $token,
            'created_at' => date('c'),
            'version'    => 2,
            'payload'    => [
                'ragione_sociale'   => (string) $payload['ragione_sociale'],
                'partita_iva'       => (string) $payload['partita_iva'],
                'partita_iva_hash'  => (string) $payload['partita_iva_hash'],
                'area'              => (string) $payload['area'],
                'provincia'         => (string) ($payload['provincia'] ?? ''),
                'comune'            => (string) ($payload['comune'] ?? ''),
                'email_hash'        => (string) $payload['email_hash'],
                'email_enc_b64'     => base64_encode((string) $payload['email_enc']),
                'phone_enc_b64'     => isset($payload['phone_enc']) && $payload['phone_enc'] !== null
                    ? base64_encode((string) $payload['phone_enc']) : null,
                'password_hash'     => (string) $payload['password_hash'],
            ],
        ];

        // top-level email_hash per dedup quick scan (non personal data)
        $envelope['email_hash'] = $envelope['payload']['email_hash'];

        $file = $this->dir . DIRECTORY_SEPARATOR . $token . '.json';
        $bytes = file_put_contents($file,
            json_encode($envelope, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            LOCK_EX
        );
        if ($bytes === false) {
            throw new RuntimeException('PendingRegistration: scrittura fallita');
        }
        @chmod($file, 0600);

        Logger::info('pending_registration.saved', ['token' => substr($token, 0, 8), 'bytes' => $bytes]);
        return $token;
    }

    /**
     * Lista tutti i pending. [token => envelope]
     */
    public function all(): array
    {
        $out = [];
        if (!is_dir($this->dir)) return $out;
        $entries = scandir($this->dir);
        if ($entries === false) return $out;
        foreach ($entries as $f) {
            if (!str_ends_with($f, '.json')) continue;
            $path = $this->dir . DIRECTORY_SEPARATOR . $f;
            $raw  = @file_get_contents($path);
            if ($raw === false) continue;
            try {
                $env = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
                if (is_array($env) && isset($env['token'])) {
                    $out[(string) $env['token']] = $env;
                }
            } catch (\Throwable) { /* skip corrotti */ }
        }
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

    public function dir(): string { return $this->dir; }

    /**
     * Lookup per email_hash (deterministico). Ritorna payload o null.
     */
    public function findByEmailHash(string $emailHash): ?array
    {
        foreach ($this->all() as $env) {
            $p = $env['payload'] ?? [];
            if (hash_equals((string) ($p['email_hash'] ?? ''), $emailHash)) {
                return $p;
            }
        }
        return null;
    }
}
