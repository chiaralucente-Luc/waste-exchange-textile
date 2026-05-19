# CODEBASE_STANDARDS.md — Waste Exchange Textile

> **Protocollo di Sicurezza "Fortezza"**
> Regole ferree, non negoziabili. Ogni riga di codice deve superare questi standard prima del merge.
> Ambiente target: **PHP 8.2 · MySQL 8 · StackCP · Git**.
> Data: aggiornato al **2026-05-12**.

---

## INDICE

0. [Stato dell'arte vulnerabilità 2026](#0-stato-dellarte-vulnerabilità-2026)
1. [Sicurezza](#1-sicurezza)
2. [Database & Input](#2-database--input)
3. [Autenticazione & Sessioni](#3-autenticazione--sessioni)
4. [Gestione Segreti — "Parete Tagliafuoco"](#4-gestione-segreti)
5. [GDPR & Crittografia](#5-gdpr--crittografia)
6. [Performance](#6-performance)
7. [Accessibilità (WCAG 2.1 AA)](#7-accessibilità)
8. [Stabilità & Logging](#8-stabilità--logging)
9. [Code Style & Quality Gate](#9-code-style--quality-gate)
10. [Checklist Pre-Merge](#10-checklist-pre-merge)

---

## 0. Stato dell'arte vulnerabilità 2026

Riferimenti **obbligatori** da consultare prima di scrivere ogni feature:

- **OWASP Top 10 (versione corrente 2025/2026):** A01 Broken Access Control · A02 Cryptographic Failures · A03 Injection · A04 Insecure Design · A05 Security Misconfiguration · A06 Vulnerable Components · A07 Identification & Auth Failures · A08 Software & Data Integrity Failures · A09 Logging & Monitoring Failures · A10 SSRF.
- **OWASP API Security Top 10 (2023+):** BOLA (Broken Object Level Authorization) → applicato a `/gestore/materiali/{id}` (verificare ownership), `/admin/*` (verificare livello), `/account/*` (verificare auth + identità).
- **OWASP ASVS v4.0.3+** come baseline (livello 2 minimo).
- **CVE database (NVD):** verificare CVE recenti per `php`, `mysql`, `phpmailer`, `phpspreadsheet`, libreria GD, librerie Composer in `composer.lock` **prima di ogni release** via `composer audit`.
- **CWE Top 25 2024+:** in particolare CWE-79 (XSS), CWE-89 (SQLi), CWE-352 (CSRF), CWE-22 (Path Traversal), CWE-434 (Unrestricted File Upload), CWE-918 (SSRF), CWE-1321 (Prototype Pollution → frontend JS).

**Vulnerabilità note 2025–2026 da neutralizzare proattivamente:**

| Classe                                  | Mitigazione obbligatoria nel codice                                  |
|-----------------------------------------|----------------------------------------------------------------------|
| HTTP Request Smuggling                  | Header `Connection: close` su risposte sensibili; non fidarsi di `X-Forwarded-*` se non da reverse proxy autorizzato in `config/security.php` |
| Cache poisoning / web cache deception   | `Vary: Cookie, Authorization`; mai cache su path autenticate         |
| Prototype pollution (JS lato client)    | `Object.freeze(Object.prototype)` nei file `assets/js/app.js`; no `lodash.merge` non patchato |
| Server-Side Request Forgery (SSRF)      | Allowlist domini nelle uniche funzioni che fanno fetch (es. webhook). Default: nessun `curl_exec` con URL da input utente |
| ReDoS                                   | Niente regex backtracking-pesanti su input utente (es. `(a+)+`); usare timeout `preg.backtrack_limit` |
| Race condition su upload/contact request| `SELECT ... FOR UPDATE` o `INSERT ... ON DUPLICATE KEY UPDATE` con UNIQUE constraint |
| Open Redirect                           | Validazione redirect: solo path relativi `/^\/[a-z0-9/_-]*$/i`       |
| Insecure Deserialization                | `unserialize()` **vietato** su dati esterni. Usare `json_decode` con `JSON_THROW_ON_ERROR` |
| Mass Assignment                         | Whitelist esplicita campi in ogni model `protected array $fillable=[...]`; mai `Model::create($_POST)` |
| Timing attack su login/reset            | Confronti via `hash_equals()`; sempre eseguire `password_verify` anche se utente non esiste (dummy hash) |
| Supply chain (Composer)                 | `composer.lock` committato; `composer audit` in CI; pinning versioni esatte |
| Subdomain takeover / DNS hijack         | HSTS preload, CAA record per certificato, controllo periodico DNS    |

---

## 1. Sicurezza

### 1.1 Principio generale
**Defense in depth.** Ogni layer ha la sua validazione: middleware → controller → service → DB constraint. Mai assumere che un layer precedente abbia già pulito.

### 1.2 Output escape (XSS)

- **Mai** echo diretto di dati. Sempre via helper `e()`:
  ```php
  function e(?string $value): string {
      return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8');
  }
  ```
- In template PHP: `<?= e($material->titolo) ?>` — **vietato** `<?= $material->titolo ?>`.
- Per contenuti HTML utente (descrizione): `strip_tags($desc, '<p><br><strong><em><ul><li>')` + `htmlspecialchars` su attributi.
- JSON in template: `json_encode($data, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)`.
- URL utente in attributi: `urlencode()` + validazione path relativo.

### 1.3 Content Security Policy (CSP)

Header in `public/.htaccess` (vedi STRUCTURE.md §2.3). Nessun `unsafe-inline` su `script-src`. Eventuali inline necessari → nonce per request:
```php
$nonce = base64_encode(random_bytes(16));
$_SESSION['csp_nonce'] = $nonce;
// <script nonce="<?= e($nonce) ?>">…</script>
```

### 1.4 Headers di sicurezza (Middleware `SecurityHeadersMiddleware`)

Ogni response 2xx applica:
```
Strict-Transport-Security: max-age=31536000; includeSubDomains; preload
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()
Cross-Origin-Opener-Policy: same-origin
Cross-Origin-Resource-Policy: same-origin
Content-Security-Policy: default-src 'self'; ...
```

### 1.5 CSRF protection

- **Obbligatorio** su tutte le richieste `POST/PUT/PATCH/DELETE`.
- Token generato in sessione: `bin2hex(random_bytes(32))` (64 char hex, 256 bit entropia).
- Verifica via `hash_equals()`:
  ```php
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['_csrf'] ?? '')) {
      Response::abort(419);
  }
  ```
- Token **per sessione**, rigenerato dopo login/logout/password reset.
- In ogni form: helper `<?= csrf_field() ?>` → genera `<input type="hidden" name="_csrf" value="…">`.
- Per richieste fetch/AJAX: header `X-CSRF-Token` letto da `<meta name="csrf-token" content="…">`.
- **SameSite=Strict** sul cookie di sessione → CSRF cross-site quasi impossibile, ma il token resta layer 2.

### 1.6 Rate limiting

- Implementato in `RateLimitMiddleware` con backend `storage/cache/ratelimit/` (file lock) o tabella `rate_limits`.
- Default route sensibili:
  - `/login` → 5 / 15min / (ip+email_hash)
  - `/registrazione` → 3 / ora / ip
  - `/password-reset/richiedi` → 3 / ora / ip
  - `/materiali/*/contatto` → 10 / ora / user, 3 / giorno / (user→target_company)
  - `/gestore/materiali` POST → 30 / ora / user
- Risposta `429 Too Many Requests` con header `Retry-After`.

### 1.7 File upload sicuro

```php
// Whitelist
$allowed_mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($_FILES['foto']['tmp_name']);
if (!isset($allowed_mimes[$mime])) { throw new ValidationException(); }

// Verifica reale immagine
$imageInfo = getimagesize($_FILES['foto']['tmp_name']);
if ($imageInfo === false) { throw new ValidationException(); }

// Re-encode per stripare EXIF + payload nascosti
$gd = imagecreatefromjpeg($_FILES['foto']['tmp_name']);
$safePath = sprintf('%s/%s.%s', UPLOAD_DIR, bin2hex(random_bytes(16)), $allowed_mimes[$mime]);
imagejpeg($gd, $safePath, 85);
imagedestroy($gd);
chmod($safePath, 0640);
```
- Path: `public/uploads/materials/{material_id}/{random_uuid}.{ext}` — **mai** nome originale.
- `public/uploads/.htaccess` blocca esecuzione (vedi STRUCTURE.md §2.4).
- Limiti: 5 MB/file, 5 file/material, totale ≤25 MB/material.

### 1.8 Path traversal

- **Mai** concatenare input utente in path filesystem.
- Per servire file: `realpath()` + verifica `str_starts_with($real, ALLOWED_BASE)`.
  ```php
  $base = realpath(UPLOAD_DIR);
  $req  = realpath($base . '/' . $userInput);
  if ($req === false || !str_starts_with($req, $base)) { abort(403); }
  ```

### 1.9 SSRF

- Nessuna funzione del codice base **deve** fare `curl`/`file_get_contents` su URL proveniente da input utente.
- Eventuali integrazioni esterne (mail, webhook futuri) → URL hardcodato o letto da `.env`, mai da DB scrivibile dall'utente.

### 1.10 Open Redirect

```php
function safeRedirect(?string $url, string $fallback = '/'): string {
    if ($url === null || $url === '') return $fallback;
    if (!preg_match('#^/[a-z0-9/_\-?=&%]*$#i', $url)) return $fallback;
    return $url;
}
```

---

## 2. Database & Input

### 2.1 Prepared Statements PDO — OBBLIGATORI

**Vietato in tutto il codebase:**
- Concatenazione stringa nelle query: `"SELECT * FROM users WHERE id=$id"` → 🔴 SQLi.
- `PDO::query()` con input dinamico.
- `mysqli_real_escape_string` come unica difesa.

**Forma canonica:**
```php
$stmt = $pdo->prepare(
    'SELECT id, titolo FROM materials WHERE company_id = :cid AND categoria = :cat LIMIT :lim OFFSET :off'
);
$stmt->bindValue(':cid', $companyId, PDO::PARAM_INT);
$stmt->bindValue(':cat', $cat,       PDO::PARAM_STR);
$stmt->bindValue(':lim', $limit,     PDO::PARAM_INT);
$stmt->bindValue(':off', $offset,    PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
```

**Configurazione PDO obbligatoria** (`src/Core/Database.php`):
```php
$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,           // ✅ vere prepared statements server-side
    PDO::ATTR_STRINGIFY_FETCHES  => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, sql_mode='STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION', time_zone='+00:00'",
    PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
    PDO::ATTR_PERSISTENT         => false,
]);
```

**LIKE con input utente:** escape wildcard:
```php
$q = str_replace(['\\','%','_'], ['\\\\','\\%','\\_'], $q);
$stmt->bindValue(':q', '%' . $q . '%');
```

**Whitelist `ORDER BY` / `LIMIT`:**
```php
$allowedSort = ['created_at','titolo','quantita_kg'];
$sort = in_array($req->get('sort'), $allowedSort, true) ? $req->get('sort') : 'created_at';
$dir  = $req->get('dir')==='asc' ? 'ASC' : 'DESC';
$sql = "SELECT … ORDER BY {$sort} {$dir}";   // ✅ valori non bindabili ma whitelistati
```

### 2.2 Sanitizzazione input

**Pipeline standard `Validator`:**

1. **Trim** whitespace.
2. **Type coercion** esplicito: `(int)`, `(float)`, `filter_var(..., FILTER_VALIDATE_EMAIL)`.
3. **Length check**: stringhe min/max.
4. **Charset check**: `mb_check_encoding($v, 'UTF-8')`.
5. **Regex**: pattern restrittivi (p.iva, telefono, codice, ecc.).
6. **Sanitize HTML**: `htmlspecialchars` per output; per testi rich `strip_tags` con whitelist tag.
7. **Enum check**: `in_array($v, ALLOWED, true)` (strict!).

Esempio:
```php
$rules = [
    'titolo'       => ['required','string','min:3','max:200','no_html'],
    'categoria'    => ['required','enum:ritagli,filati,tessuti,denim,surplus,altro'],
    'quantita_kg' => ['required','numeric','min:0.01','max:100000'],
    'descrizione' => ['required','string','max:2000','strip_tags:<br><p>'],
    'email'        => ['required','email','max:255'],
];
$clean = Validator::validate($_POST, $rules); // throws ValidationException → 422
```

### 2.3 Mass assignment

- Ogni model dichiara `protected array $fillable = [...]` esplicito.
- Nessun `Model::fill($_POST)`.
- I campi `id`, `role_level`, `status`, `company_id`, `created_at`, `email_hash` **mai** in `$fillable`.

### 2.4 Schema MySQL — vincoli obbligatori

- **InnoDB**, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Tutte le foreign key con `ON DELETE` esplicito (`SET NULL` / `CASCADE` documentato).
- Colonne email: `VARBINARY(255)` (cifrato) + `email_hash CHAR(64)` UNIQUE (SHA-256).
- Indici: ogni colonna usata in WHERE/JOIN/ORDER deve avere indice. Verificare con `EXPLAIN`.
- `created_at`, `updated_at` su ogni tabella, `deleted_at` per soft delete dove necessario.

---

## 3. Autenticazione & Sessioni

### 3.1 Password hashing — Bcrypt

```php
// Hash
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
// Verify
if (!password_verify($password, $user->password_hash)) { /* fail */ }
// Rehash al login se cost cambiato
if (password_needs_rehash($user->password_hash, PASSWORD_BCRYPT, ['cost' => 12])) {
    $repo->updatePasswordHash($user->id, password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]));
}
```

**Policy password:**
- Min 12 caratteri.
- Non in lista top 10k common passwords (file `config/common_passwords.txt`, controllo via hash set).
- No identica a email / ragione_sociale.
- Cambio obbligatorio se rilevato compromesso (futuro: HIBP API opzionale).

### 3.2 Sessioni hardened (`config/session.php`)

```php
return [
    'name'            => 'WET_SID',
    'cookie_lifetime' => 0,                     // chiusura browser
    'cookie_path'     => '/',
    'cookie_domain'   => '',
    'cookie_secure'   => true,                  // SOLO HTTPS
    'cookie_httponly' => true,                  // no JS access
    'cookie_samesite' => 'Strict',
    'use_strict_mode' => 1,
    'use_only_cookies'=> 1,
    'use_trans_sid'   => 0,
    'sid_length'      => 48,
    'sid_bits_per_character' => 6,
    'gc_maxlifetime'  => 7200,                  // 2h idle
    'absolute_lifetime' => 28800,               // 8h forzato (custom check)
    'save_path'       => APP_ROOT . '/storage/sessions',
];
```

**`session_regenerate_id(true)`** dopo: login, logout, password change, escalation privilegi.

**Session fingerprint** (custom):
```php
$_SESSION['fp'] = hash_hmac('sha256',
    ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($_SERVER['REMOTE_ADDR'] ?? ''),
    getenv('APP_KEY')
);
// All'inizio di ogni request: verifica fp; se mismatch → distruggi sessione
```

### 3.3 Brute force

- 5 tentativi falliti → lock 30 min (`locked_until` su `users`).
- Counter `failed_logins` resettato su login riuscito.
- Tempi di risposta costanti su login (eseguire `password_verify` con dummy hash anche se user non trovato).

### 3.4 2FA (roadmap — non MVP)

Predisporre colonna `users.totp_secret_enc VARBINARY(255) NULL` per TOTP futuro (RFC 6238). MVP: solo password + email verification.

---

## 4. Gestione Segreti

### 4.1 Regola Zero — Divieto Hardcoding

🚫 **VIETATO** in `.php`, `.js`, `.html`, `.sql`, `.md` committati su Git:
- Password DB
- API key (SMTP, servizi terzi)
- `APP_KEY` (chiave master)
- Token, JWT secret, chiavi cifratura
- Credenziali admin di default

🚫 **VIETATO** in output / log:
```php
// ❌ MAI
var_dump($user);        // contiene password_hash, email_enc
print_r($_ENV);         // contiene DB_PASS, APP_KEY
error_log($exception);  // potrebbe contenere bind values con segreti

// ✅ Corretto
Logger::error('login.fail', ['user_id' => $user->id, 'ip_hash' => hash('sha256', $ip)]);
```

Logger custom **filtra** chiavi sensibili da array contesto:
```php
private const SENSITIVE_KEYS = ['password','password_hash','token','secret','api_key',
                                'authorization','cookie','db_pass','app_key','email_enc'];
private function redact(array $ctx): array {
    foreach ($ctx as $k => $v) {
        if (in_array(strtolower($k), self::SENSITIVE_KEYS, true)) $ctx[$k] = '[REDACTED]';
        elseif (is_array($v)) $ctx[$k] = $this->redact($v);
    }
    return $ctx;
}
```

`php.ini` produzione:
```ini
display_errors = Off
display_startup_errors = Off
log_errors = On
error_log = /var/www/.../storage/logs/php-error.log
expose_php = Off
```

### 4.2 File `.env` (root, fuori da `public/`)

```env
# .env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GeneraConRandomBytes32Encodato         # 256-bit master key
APP_URL=https://wasteexchange.it
APP_TIMEZONE=Europe/Rome

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=wet_prod
DB_USER=wet_app
DB_PASS=                                                # MAI committare valore reale
DB_CHARSET=utf8mb4

SESSION_DRIVER=file
SESSION_LIFETIME=7200

MAIL_DRIVER=smtp
MAIL_HOST=smtp.stackmail.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@wasteexchange.it
MAIL_FROM_NAME="Waste Exchange Textile"

ENCRYPTION_CIPHER=aes-256-gcm
GDPR_LOG_RETENTION_DAYS=730                             # 24 mesi audit
RATE_LIMIT_DRIVER=file
```

**`.env.example`** (committato) ha le stesse chiavi con valori vuoti / placeholder.

### 4.3 `.gitignore` (obbligatorio)

```gitignore
.env
.env.*
!.env.example
/vendor/
/storage/logs/*
/storage/cache/*
/storage/sessions/*
/public/uploads/*
!.gitkeep
```

### 4.4 Accesso a env (`src/Core/Env.php`)

```php
final class Env {
    public static function get(string $key, mixed $default = null): mixed {
        $v = getenv($key);
        if ($v === false) { $v = $_ENV[$key] ?? $default; }
        // cast booleani comuni
        return match(strtolower((string)$v)) {
            'true','(true)'   => true,
            'false','(false)' => false,
            'null','(null)'   => null,
            'empty','(empty)' => '',
            default           => $v,
        };
    }
    public static function required(string $key): mixed {
        $v = self::get($key);
        if ($v === null || $v === '') throw new RuntimeException("Missing env: $key");
        return $v;
    }
}
// uso: Env::required('DB_PASS')
```

### 4.5 Permessi filesystem produzione

```
.env                    chmod 600  owner: web-user
storage/                chmod 770
storage/logs/*.log      chmod 640
public/uploads/         chmod 770
config/                 chmod 750
src/                    chmod 750
```

---

## 5. GDPR & Crittografia

### 5.1 Cifratura dati sensibili — AES-256-GCM

Dati cifrati at-rest:
- `users.email` → `email_enc` (`VARBINARY`)
- `users.phone` → `phone_enc`
- `contact_requests.messaggio`, `response_message` → `*_enc`
- (futuro) `companies.partita_iva` se richiesto

Lookup tramite hash deterministico (`SHA-256(lowercase(value) || pepper)`).

```php
// src/Core/Encryption.php
final class Encryption {
    private string $key;       // 32 bytes raw, da APP_KEY base64-decoded
    public function encrypt(string $plain): string {
        $iv  = random_bytes(12);                   // 96-bit IV per GCM
        $tag = '';
        $ct  = openssl_encrypt($plain, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ct === false) throw new RuntimeException('encrypt fail');
        return $iv . $tag . $ct;                   // 12+16+N bytes
    }
    public function decrypt(string $blob): string {
        $iv  = substr($blob, 0, 12);
        $tag = substr($blob, 12, 16);
        $ct  = substr($blob, 28);
        $pt  = openssl_decrypt($ct, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($pt === false) throw new RuntimeException('decrypt fail (tag mismatch)');
        return $pt;
    }
}
```

**Rotazione chiavi:** documentare procedura `APP_KEY_PREVIOUS` per re-encrypt graduale (futuro). MVP: chiave singola.

### 5.2 Hash deterministico per lookup

```php
function emailHash(string $email): string {
    $pepper = Env::required('APP_KEY');
    return hash('sha256', strtolower(trim($email)) . '|' . $pepper);
}
```

### 5.3 Log anonimizzati

- IP → `hash('sha256', $ip . APP_KEY)` (32 hex). Mai IP in chiaro nei log.
- User-Agent → `substr(hash('sha256',$ua),0,12)` (label, non identificativo).
- User in log → solo `user_id` numerico; **mai** email in chiaro.
- Audit log GDPR: trattenuto 730 giorni, poi job cron lo cancella.

### 5.4 Diritto all'oblio (art. 17 GDPR)

Vedi USERFLOW.md §14. Implementazione `GdprService::eraseUser()`:
- Anonimizza dati personali (email, phone, name → NULL/hashed pseudonym)
- Mantiene aggregati per legge fiscale/amministrativa (totali pubblicazioni, conteggi)
- Cancella file fisici upload
- Audit log dell'azione (con hash pseudonimo, non identificativo)

### 5.5 Diritto di accesso (art. 15) / portabilità (art. 20)

Export JSON+ZIP via `GdprService::exportUser()` — vedi USERFLOW.md §15.

### 5.6 Cookie banner & consent

- Cookie banner conforme **GDPR + ePrivacy**: 3 categorie (Necessari, Funzionali, Analitici).
- Solo cookie "Necessari" pre-impostato (sessione PHP). Tutti gli altri richiedono **opt-in esplicito**.
- Consent registrato in tabella `consents` (user_id, category, granted, timestamp, ip_hash, consent_version).
- Privacy Policy versionata: ogni modifica → `consent_version++` e richiesta nuovo consenso.

### 5.7 Data Processing Addendum (DPA)

- Identificare ogni sub-processor: hosting StackCP, provider SMTP, eventuali servizi futuri.
- Registro trattamenti (art. 30) → documento esterno, riferimento in `/privacy`.

---

## 6. Performance

### 6.1 MySQL — Ottimizzazione query

- **Ogni query in produzione** deve essere analizzata con `EXPLAIN ANALYZE`. Niente `ALL` su tabelle >10k righe.
- Indici minimi obbligatori:
  - `users(email_hash)` UNIQUE
  - `users(role_level, status)`
  - `materials(company_id, deleted_at)`
  - `publications(status, approved_at DESC)`
  - `materials(categoria, area)` (composito)
  - `materials` FULLTEXT (titolo, descrizione)
  - `contact_requests(target_company_id, status, created_at)`
- **No `SELECT *`**: lista esplicita colonne.
- **LIMIT obbligatorio** su query che ritornano collezioni.
- Paginazione **keyset** preferita a `OFFSET` grande (`WHERE id < :cursor LIMIT 20`).
- `JOIN` solo necessari; preferire **2 query separate** se elimina join cartesiani.
- **N+1**: vietato. Repository carica relazioni con `WHERE IN (:ids)` batch.

### 6.2 Caching applicativo

- **Page cache** per `/materiali` (lista pubblica anonima): file in `storage/cache/pages/`, TTL 60s, key `md5(filters)`.
- **Query cache** per liste hot: stessa logica.
- Invalidazione cache su `material.create|update|delete|approve|suspend` (event-based).

### 6.3 Caching browser (`.htaccess`)

```apache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css              "access plus 1 year"
    ExpiresByType application/javascript "access plus 1 year"
    ExpiresByType image/jpeg            "access plus 6 months"
    ExpiresByType image/png             "access plus 6 months"
    ExpiresByType image/webp            "access plus 6 months"
    ExpiresByType font/woff2            "access plus 1 year"
    ExpiresByType image/svg+xml         "access plus 1 month"
</IfModule>

<IfModule mod_headers.c>
    <FilesMatch "\.(css|js|jpg|jpeg|png|webp|woff2)$">
        Header set Cache-Control "public, max-age=31536000, immutable"
    </FilesMatch>
    # HTML mai cacheato (route dinamiche)
    <FilesMatch "\.html$">
        Header set Cache-Control "no-cache, no-store, must-revalidate"
    </FilesMatch>
</IfModule>
```

**Cache busting**: asset versioned `app.min.css?v={git_sha}` letto da `Env::get('ASSET_VERSION')`.

### 6.4 Compressione

```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css
    AddOutputFilterByType DEFLATE application/javascript application/json application/xml
    AddOutputFilterByType DEFLATE image/svg+xml
</IfModule>
```
Brotli se `mod_brotli` disponibile su StackCP.

### 6.5 Caricamento asset asincrono

```html
<!-- CSS critico inline (max 14KB), resto deferred -->
<style><?= $criticalCss ?></style>
<link rel="preload" href="/assets/css/app.min.css" as="style" onload="this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="/assets/css/app.min.css"></noscript>

<!-- JS sempre defer / async -->
<script src="/assets/js/app.min.js" defer></script>

<!-- Immagini lazy + responsive -->
<img src="/uploads/materials/42/thumb.webp"
     srcset="/uploads/materials/42/thumb.webp 400w, /uploads/materials/42/full.webp 1200w"
     sizes="(max-width: 600px) 100vw, 50vw"
     loading="lazy" decoding="async"
     width="400" height="300"
     alt="<?= e($material->titolo) ?>">

<!-- Preconnect a SMTP/font esterni se usati -->
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
```

### 6.6 PHP OPcache (produzione)

```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.validate_timestamps=0           ; in prod: invalidare via deploy script
opcache.revalidate_freq=0
opcache.save_comments=1
opcache.enable_file_override=0
```

### 6.7 Budget performance (obiettivi)

- **TTFB** ≤ 300 ms (pagina cacheata) / ≤ 600 ms (autenticata)
- **LCP** ≤ 2.5 s
- **CLS** ≤ 0.1
- **INP** ≤ 200 ms
- Peso pagina ≤ 200 KB (HTML+CSS+JS) escluse immagini

---

## 7. Accessibilità

### 7.1 Standard target

**WCAG 2.1 livello AA** (con tensione verso 2.2 dove applicabile). Conformità verificata con axe-core + screen reader manual test (NVDA / VoiceOver).

### 7.2 HTML5 semantico

- Struttura: `<header> <nav> <main> <article> <section> <aside> <footer>` — niente div generici per layout principali.
- **Un solo `<h1>` per pagina**, gerarchia heading senza salti.
- `<button>` per azioni, `<a>` per navigazione. Mai `<div onclick>`.
- `<form>` con `<label for="…">` esplicita ad ogni `<input>`.

### 7.3 ARIA — usare solo dove HTML semantico non basta

- Landmark: `<nav aria-label="Principale">`, `<aside aria-label="Filtri">`.
- Stati dinamici: `aria-expanded`, `aria-controls`, `aria-busy`, `aria-live="polite"` per messaggi flash.
- Modal: `role="dialog" aria-modal="true" aria-labelledby="modalTitle"` + focus trap JS.
- Form errori: `aria-invalid="true" aria-describedby="error-email"` con `<span id="error-email" role="alert">`.

### 7.4 Tastiera

- **Tutta la UI navigabile da tastiera**, tab order logico (`tabindex` solo `0` o `-1`).
- Focus visibile: outline custom min 2px contrast ≥3:1.
- Skip link: `<a href="#main" class="skip-link">Vai al contenuto</a>` come primo focusable.
- Esc chiude modal.

### 7.5 Contrasto colori

- Testo normale ≥ **4.5:1** vs sfondo.
- Testo large (≥18pt o ≥14pt bold) ≥ **3:1**.
- UI components / icone interattive ≥ **3:1**.
- **Mai veicolare info solo con colore** (es. errori: icona ✕ + testo + colore).

### 7.6 Form accessibili

```html
<div class="field">
    <label for="email">Email aziendale <span aria-hidden="true">*</span></label>
    <input type="email" id="email" name="email" required
           autocomplete="email"
           aria-required="true"
           aria-describedby="email-help <?= $hasError ? 'email-error' : '' ?>"
           <?= $hasError ? 'aria-invalid="true"' : '' ?>>
    <small id="email-help">Usa l'email del dominio aziendale.</small>
    <?php if ($hasError): ?>
        <span id="email-error" role="alert" class="error"><?= e($error) ?></span>
    <?php endif; ?>
</div>
```

### 7.7 Immagini

- `alt` descrittivo per immagini informative.
- `alt=""` per immagini decorative.
- `<figure>` + `<figcaption>` quando rilevante.
- `width` e `height` sempre specificati (no layout shift).

### 7.8 Lingua

- `<html lang="it">` obbligatorio.
- Cambi di lingua locali: `<span lang="en">…</span>`.

### 7.9 Tabelle dati

```html
<table>
    <caption>Materiali pubblicati</caption>
    <thead>
        <tr><th scope="col">Titolo</th><th scope="col">Categoria</th><th scope="col">Quantità</th></tr>
    </thead>
    <tbody>
        <tr><th scope="row">Ritagli denim</th><td>denim</td><td>200 kg</td></tr>
    </tbody>
</table>
```

### 7.10 Verifica

- Lighthouse Accessibility ≥ **95**.
- axe-core 0 errori critici in CI.
- Test manuale screen reader su flussi: login, pubblicazione, richiesta contatto.

---

## 8. Stabilità & Logging

### 8.1 Error handling

**Pattern obbligatorio:**

```php
try {
    $result = $service->doSomething($input);
} catch (ValidationException $e) {
    Logger::info('validation.fail', ['errors' => $e->errors(), 'route' => $req->path()]);
    return Response::json(['errors' => $e->errors()], 422);
} catch (AuthorizationException $e) {
    Logger::security('authz.deny', ['user_id' => Auth::id(), 'route' => $req->path()]);
    return Response::abort(403);
} catch (\PDOException $e) {
    Logger::error('db.fail', ['sql_state' => $e->getCode(), 'msg' => $e->getMessage()]);
    return Response::view('errors/500', [], 500);
} catch (\Throwable $e) {
    Logger::error('unhandled', [
        'class' => $e::class, 'msg' => $e->getMessage(),
        'file' => $e->getFile(), 'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
    ]);
    return Response::view('errors/500', [], 500);
}
```

**Mai** mostrare stack trace o messaggio eccezione raw all'utente in produzione.
Pagina `errors/500.php` generica con error_id (uuid) loggato → utente vede "Riferimento errore: abc123" da comunicare al supporto.

### 8.2 Global handlers (`Application::bootstrap`)

```php
set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function(\Throwable $e) {
    Logger::error('uncaught', ['class'=>$e::class,'msg'=>$e->getMessage(),
                                'file'=>$e->getFile(),'line'=>$e->getLine()]);
    if (Env::get('APP_DEBUG') === true) {
        echo '<pre>' . htmlspecialchars((string)$e) . '</pre>';
    } else {
        http_response_code(500);
        require APP_ROOT . '/views/errors/500.php';
    }
    exit(1);
});

register_shutdown_function(function() {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        Logger::error('fatal', $err);
    }
});
```

### 8.3 Logger (PSR-3 compatibile)

- Backend: file rotato giornaliero in `storage/logs/`.
- Permessi `640`, owner web-user, group adm (lettura sysadmin).
- **Mai** in `public/`.
- File: `app.log` (info/notice/warning), `error.log` (error/critical), `security.log` (auth, csrf, rate limit), `audit.log` (azioni GDPR-relevant).
- Formato linea: JSON Lines.
  ```json
  {"ts":"2026-05-12T14:32:11+00:00","lvl":"info","msg":"material.create","ctx":{"user_id":42,"material_id":1337}}
  ```
- Rotazione: 30 giorni `app.log`, 90 `security.log`, 730 `audit.log`. Job cron giornaliero.

### 8.4 No `display_errors` in produzione

`.env` produzione: `APP_DEBUG=false` → `ini_set('display_errors','0')` in bootstrap.
`.env` development: `APP_DEBUG=true` → display_errors=1 + Whoops opzionale.

### 8.5 Health check

`GET /healthz` (no auth, no rate limit, accessibile solo da localhost/monitor):
- DB ping (`SELECT 1`)
- Filesystem write test
- Restituisce `200 {"status":"ok"}` o `503` con detail
- **Non loggare** ogni hit, solo i fail.

### 8.6 Backup

- DB: dump giornaliero via `mysqldump` (cron StackCP), crittografato GPG con chiave esterna, retention 30 giorni.
- `public/uploads/`: rsync giornaliero su storage offsite.
- `.env` mai nel backup automatico (richiede procedura manuale).

---

## 9. Code Style & Quality Gate

### 9.1 Convenzioni PHP

- `declare(strict_types=1);` **prima riga** di ogni file PHP.
- PSR-12.
- Namespacing PSR-4: `App\` → `src/`, `App\Controllers\…`, `App\Services\…`.
- **Typed properties** + return types ovunque (anche `void`).
- `readonly` properties per DTO.
- `enum` per stati e ruoli quando appropriato.
- Naming: `PascalCase` classi, `camelCase` metodi/variabili, `SCREAMING_SNAKE_CASE` costanti, `snake_case` colonne DB.

### 9.2 Composer

```json
{
  "require": {
    "php": "^8.2",
    "phpmailer/phpmailer": "^6.9",
    "phpoffice/phpspreadsheet": "^2.0",
    "vlucas/phpdotenv": "^5.6"
  },
  "require-dev": {
    "phpunit/phpunit": "^10",
    "squizlabs/php_codesniffer": "^3.9",
    "vimeo/psalm": "^5",
    "phpstan/phpstan": "^1.11"
  },
  "config": {
    "platform": {"php": "8.2"},
    "sort-packages": true
  }
}
```

`composer.lock` **committato**. `composer install --no-dev --optimize-autoloader` in produzione.

### 9.3 Static analysis (CI)

- `phpstan --level=8` no error.
- `psalm --show-info=false` no error.
- `phpcs --standard=PSR12 src/` no violation.

### 9.4 Test

- Coverage minimo **70%** su `src/Services/` e `src/Core/`.
- Test di integrazione su flussi critici: login, pubblicazione, contact request, moderation, GDPR erase.
- Test dedicati per vulnerabilità note: SQLi (input malevoli vs prepared), XSS (output escape), CSRF (token mismatch → 419), Path Traversal (`../`).

### 9.5 Git workflow

- Branch protetto: `main` (no push diretto).
- Feature branch → PR → review obbligatoria.
- Conventional Commits: `feat:`, `fix:`, `chore:`, `docs:`, `test:`, `refactor:`, `security:`.
- Pre-commit hook: `phpcs` + `composer audit`.
- Mai `git push --force` su `main`.

---

## 10. Checklist Pre-Merge

Prima di ogni PR merge su `main`:

### Sicurezza
- [ ] Nessuna query con concatenazione → tutte prepared
- [ ] Output `<?=` sempre con `e()` o equivalente safe
- [ ] CSRF token verificato su tutte le POST/PUT/PATCH/DELETE
- [ ] Validator applicato su ogni input utente
- [ ] Authorization check esplicito (livello ruolo + ownership)
- [ ] Nessun `var_dump`/`print_r`/`dd` lasciato nel codice
- [ ] Nessun credential/key hardcoded
- [ ] `.env` non modificato accidentalmente in repo
- [ ] `composer audit` clean

### GDPR
- [ ] Nuovi dati personali → cifrati con AES-256-GCM o motivazione documentata
- [ ] Log non contengono dati personali in chiaro (filtro `redact()`)
- [ ] Se nuova entità con dato personale → integrata in `GdprService::erase()` e `::export()`

### Performance
- [ ] `EXPLAIN` su query nuove, niente full table scan
- [ ] Indici aggiunti se necessari (migration)
- [ ] No N+1
- [ ] Asset nuovi minificati + cache headers

### Accessibilità
- [ ] HTML semantico, no `<div>` clickabili
- [ ] Label associate a tutti gli input
- [ ] `alt` su immagini informative
- [ ] Contrasto colori verificato
- [ ] Lighthouse a11y ≥ 95

### Stabilità
- [ ] Try-catch su operazioni I/O / DB
- [ ] Errori loggati, mai mostrati raw all'utente
- [ ] Transazioni DB su operazioni multi-step
- [ ] Test verde, coverage non scende

### Documentazione
- [ ] Se modificato schema DB → migration + update `database/schema.sql`
- [ ] Se nuova route → aggiornata `config/routes.php` + tabella in USERFLOW.md
- [ ] CHANGELOG aggiornato

---

**Fine CODEBASE_STANDARDS.md**
