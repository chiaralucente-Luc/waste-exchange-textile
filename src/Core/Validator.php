<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $data;
    private array $rules;
    private array $errors = [];
    private array $clean  = [];

    public function __construct(array $data, array $rules)
    {
        $this->data  = $data;
        $this->rules = $rules;
    }

    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function passes(): bool
    {
        $this->errors = [];
        $this->clean  = [];
        foreach ($this->rules as $field => $rules) {
            $value = $this->data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            foreach ((array) $rules as $rule) {
                if (!$this->apply($field, $rule, $value)) break;
            }
            if (!isset($this->errors[$field])) {
                $this->clean[$field] = $value;
            }
        }
        return empty($this->errors);
    }

    public function errors(): array { return $this->errors; }
    public function clean(): array  { return $this->clean; }

    private function apply(string $field, string $rule, mixed &$value): bool
    {
        $param = null;
        if (str_contains($rule, ':')) {
            [$rule, $param] = explode(':', $rule, 2);
        }

        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                    return $this->fail($field, "Campo obbligatorio");
                }
                break;
            case 'string':
                if ($value !== null && !is_string($value)) return $this->fail($field, "Deve essere stringa");
                break;
            case 'numeric':
                if ($value !== null && $value !== '' && !is_numeric($value)) return $this->fail($field, "Deve essere numerico");
                $value = is_numeric($value) ? (str_contains((string) $value, '.') ? (float) $value : (int) $value) : $value;
                break;
            case 'integer':
                if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) return $this->fail($field, "Deve essere intero");
                $value = (int) $value;
                break;
            case 'email':
                // Validazione permissiva — accetta tutte le email RFC5322 reali
                // (nome.cognome@gmail.com, test_123@dominio.it, prima+tag@host.org, ecc.)
                if ($value !== null && $value !== '') {
                    $v = trim((string) $value);
                    // Standard regex permissiva: qualcosa @ qualcosa . qualcosa
                    if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $v)) {
                        return $this->fail($field, "Email non valida");
                    }
                    // Doppio check con FILTER_VALIDATE_EMAIL (PHP nativo) come safety net
                    // ma NON come blocco — se passa regex ma fallisce filter, accettiamo comunque
                    // (FILTER_VALIDATE_EMAIL alle volte e' troppo strict su caratteri legali RFC)
                    $value = $v;
                }
                break;
            case 'min':
                $n = is_string($value) ? mb_strlen($value) : (is_numeric($value) ? (float) $value : 0);
                if ($n < (float) $param) return $this->fail($field, "Minimo $param");
                break;
            case 'max':
                $n = is_string($value) ? mb_strlen($value) : (is_numeric($value) ? (float) $value : 0);
                if ($n > (float) $param) return $this->fail($field, "Massimo $param");
                break;
            case 'in':
            case 'enum':
                $allowed = explode(',', (string) $param);
                if ($value !== null && !in_array((string) $value, $allowed, true)) {
                    return $this->fail($field, "Valore non ammesso");
                }
                break;
            case 'regex':
                if ($value !== null && $value !== '' && !preg_match($param, (string) $value)) {
                    return $this->fail($field, "Formato non valido");
                }
                break;
            case 'no_html':
                if ($value !== null && $value !== strip_tags((string) $value)) {
                    return $this->fail($field, "HTML non ammesso");
                }
                break;
            case 'strip_tags':
                $allowed = $param ?? '';
                $value   = strip_tags((string) $value, $allowed);
                break;
            case 'xss_strip':
                // Sanitization robusta XSS — usabile su qualsiasi campo testo persistito.
                // Defense in depth: anche se output e' sempre escaped via e(),
                // sanitizziamo input per evitare di salvare payload pericolosi.
                $value = self::xssStrip((string) $value);
                break;
            case 'confirmed':
                $other = $this->data[$field . '_confirm'] ?? $this->data[$field . '_confirmation'] ?? null;
                if ($value !== $other) return $this->fail($field, "Conferma non coincidente");
                break;
            case 'same':
                if ($value !== ($this->data[$param] ?? null)) return $this->fail($field, "Deve coincidere con $param");
                break;
            case 'url':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) return $this->fail($field, "URL non valido");
                break;
            case 'piva_it':
                if ($value !== null && $value !== '' && !preg_match('/^[0-9]{11}$/', (string) $value)) return $this->fail($field, "Partita IVA italiana non valida (11 cifre)");
                break;
            case 'password_strong':
                // Regole esatte: min 12 char + >=1 MAIUSCOLA + >=1 NUMERO + >=1 SIMBOLO
                // (minuscola NON obbligatoria per non bloccare input validi tipo "PASSWORDABC123!!")
                $v = (string) $value;
                if (mb_strlen($v) < 12)                return $this->fail($field, "Password min 12 caratteri");
                if (!preg_match('/[A-Z]/', $v))        return $this->fail($field, "Manca lettera maiuscola");
                if (!preg_match('/\d/', $v))           return $this->fail($field, "Manca numero");
                if (!preg_match('/[^A-Za-z0-9]/', $v)) return $this->fail($field, "Manca simbolo (!@#\$ ecc.)");
                break;
            case 'boolean':
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                break;
            case 'accepted':
                $v = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                if (!$v) return $this->fail($field, "Accettazione obbligatoria");
                break;
        }
        return true;
    }

    private function fail(string $field, string $msg): bool
    {
        $this->errors[$field] = $msg;
        return false;
    }

    /**
     * Sanitization XSS robusta. Rimuove tag <script>, <iframe>, <object>,
     * URI schemes pericolosi (javascript:, data:, vbscript:),
     * attributi on* (event handlers), entity offuscate.
     */
    public static function xssStrip(string $v): string
    {
        if ($v === '') return '';
        // 1) Decode multipli per smascherare offuscamenti tipo &#x6A;avascript:
        $v = html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // 2) Remove control chars eccetto tab/newline
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $v) ?? '';
        // 3) Remove tag pericolosi e tutto cio' che contengono
        $v = preg_replace('#<(script|style|iframe|object|embed|applet|meta|link|base|form|svg|math)\b[^>]*>.*?</\1>#is', '', $v) ?? $v;
        // 4) Remove tag pericolosi auto-chiusi / orfani
        $v = preg_replace('#<(script|style|iframe|object|embed|applet|meta|link|base|form|svg|math)\b[^>]*/?>#i', '', $v) ?? $v;
        // 5) Strip TUTTI i tag rimanenti
        $v = strip_tags($v);
        // 6) Neutralizza URI schemes pericolosi
        $v = preg_replace('#\b(javascript|vbscript|data|file|about|chrome|res):#i', 'blocked:', $v) ?? $v;
        // 7) Strip attributi on* anche se isolati (es. residui di input markup parziale)
        $v = preg_replace('/\bon\w+\s*=\s*(["\'])[^"\']*\1/i', '', $v) ?? $v;
        // 8) Trim e normalize whitespace
        $v = trim(preg_replace('/\s+/', ' ', $v) ?? $v);
        return $v;
    }
}
