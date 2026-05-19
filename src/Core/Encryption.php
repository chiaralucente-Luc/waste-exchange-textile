<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Encryption
{
    private string $key;
    private string $cipher;

    public function __construct(string $appKey, string $cipher = 'aes-256-gcm')
    {
        $raw = $appKey;
        if (str_starts_with($raw, 'base64:')) {
            $raw = base64_decode(substr($raw, 7), true);
            if ($raw === false) throw new RuntimeException('APP_KEY base64 non valida');
        }
        if (strlen($raw) !== 32) {
            throw new RuntimeException('APP_KEY deve essere 32 byte (256 bit). Genera con: base64_encode(random_bytes(32))');
        }
        $this->key    = $raw;
        $this->cipher = $cipher;
        if (!in_array($cipher, openssl_get_cipher_methods(), true)) {
            throw new RuntimeException("Cipher non disponibile: $cipher");
        }
    }

    public function encrypt(string $plain): string
    {
        $iv  = random_bytes(12);
        $tag = '';
        $ct  = openssl_encrypt($plain, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ct === false) throw new RuntimeException('encrypt fallita');
        return $iv . $tag . $ct;
    }

    public function decrypt(string $blob): string
    {
        if (strlen($blob) < 28) throw new RuntimeException('ciphertext troppo corto');
        $iv  = substr($blob, 0, 12);
        $tag = substr($blob, 12, 16);
        $ct  = substr($blob, 28);
        $pt  = openssl_decrypt($ct, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($pt === false) throw new RuntimeException('decrypt fallita (tag mismatch)');
        return $pt;
    }

    /**
     * Hash deterministico per lookup (es. email_hash).
     */
    public function deterministicHash(string $value): string
    {
        return hash('sha256', strtolower(trim($value)) . '|' . $this->key);
    }

    /**
     * Hash anonimizzato di un valore (es. IP, UA) per logging GDPR.
     */
    public function anonHash(string $value): string
    {
        return hash_hmac('sha256', $value, $this->key);
    }
}
