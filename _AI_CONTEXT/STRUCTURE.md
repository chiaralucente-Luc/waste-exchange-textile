# STRUCTURE.md — Waste Exchange Textile

> Architettura Front-Controller per hosting **StackCP / PHP 8.2 / MySQL / Git**.
> Solo `public/` esposta al web. Tutto il resto **fuori** dalla document root.
> Obiettivo: zero accesso diretto a sorgenti, config, vendor, log, storage.

---

## 1. Albero cartelle (root del repository)

```
waste-exchange-textile/
│
├── public/                          # ✅ UNICA cartella esposta al web (document root su StackCP)
│   ├── index.php                    # Front-Controller (unico entry point HTTP)
│   ├── .htaccess                    # Rewrite + security headers
│   ├── robots.txt
│   ├── favicon.ico
│   ├── assets/
│   │   ├── css/
│   │   │   └── app.min.css
│   │   ├── js/
│   │   │   └── app.min.js
│   │   ├── img/
│   │   └── fonts/
│   └── uploads/                     # Upload utenti (foto materiali) — NO esecuzione PHP
│       └── .htaccess                # Deny esecuzione script
│
├── src/                             # 🔒 Logica applicativa (fuori da public/)
│   ├── Core/
│   │   ├── Application.php          # Bootstrap applicazione
│   │   ├── Router.php               # Routing FastRoute-style
│   │   ├── Request.php              # Wrapper $_GET/$_POST/$_SERVER (immutabile)
│   │   ├── Response.php             # Builder risposte HTTP
│   │   ├── Container.php            # DI container minimale (PSR-11 compatibile)
│   │   ├── Database.php             # Singleton PDO con prepared statements
│   │   ├── View.php                 # Render template PHP con escape automatico
│   │   ├── Session.php              # Session handler hardened (HttpOnly, Secure, SameSite)
│   │   ├── Csrf.php                 # Generazione/verifica token CSRF
│   │   ├── Auth.php                 # Autenticazione + gerarchia ruoli
│   │   ├── Encryption.php           # AES-256-GCM per dati GDPR
│   │   ├── Logger.php               # PSR-3 logger su file protetto
│   │   ├── Validator.php            # Sanitizzazione + validazione input
│   │   └── Mailer.php               # Wrapper PHPMailer (SMTP via .env)
│   │
│   ├── Controllers/
│   │   ├── BaseController.php       # Classe base (auth check, csrf, render)
│   │   ├── Auth/
│   │   │   ├── LoginController.php
│   │   │   ├── RegisterController.php
│   │   │   ├── LogoutController.php
│   │   │   └── PasswordResetController.php
│   │   ├── Public/
│   │   │   ├── HomeController.php
│   │   │   ├── MaterialListController.php   # Lista pubblica materiali
│   │   │   └── MaterialDetailController.php
│   │   ├── User/                    # Livello ≥1 (Utente)
│   │   │   ├── DashboardController.php
│   │   │   └── ContactRequestController.php
│   │   ├── Manager/                 # Livello ≥2 (Gestore azienda)
│   │   │   ├── MaterialController.php       # CRUD materiali propri
│   │   │   ├── CompanyProfileController.php
│   │   │   └── ImportExcelController.php
│   │   ├── Admin/                   # Livello ≥3 (Admin/Moderatore)
│   │   │   ├── ModerationController.php     # Approva/sospende materiali
│   │   │   ├── CompanyVerifyController.php  # Verifica aziende
│   │   │   └── ReportController.php         # Gestione segnalazioni
│   │   └── SuperAdmin/              # Livello 4 (Super Admin)
│   │       ├── UserManagementController.php
│   │       ├── RoleManagementController.php
│   │       ├── SystemSettingsController.php
│   │       └── AuditLogController.php
│   │
│   ├── Models/                      # Active Record / Data Mapper leggero
│   │   ├── BaseModel.php
│   │   ├── User.php
│   │   ├── Company.php
│   │   ├── Material.php
│   │   ├── Publication.php
│   │   ├── ContactRequest.php
│   │   ├── ModerationLog.php
│   │   ├── Report.php
│   │   ├── AuditLog.php
│   │   └── Role.php
│   │
│   ├── Repositories/                # Query complesse / aggregazioni
│   │   ├── MaterialRepository.php
│   │   ├── CompanyRepository.php
│   │   └── ContactRequestRepository.php
│   │
│   ├── Services/                    # Business logic riusabile
│   │   ├── AuthService.php
│   │   ├── ModerationService.php
│   │   ├── ContactRequestService.php
│   │   ├── ExcelImportService.php
│   │   ├── GdprService.php          # Diritto oblio, export dati, anonimizzazione
│   │   └── NotificationService.php
│   │
│   ├── Middleware/
│   │   ├── AuthMiddleware.php       # Verifica login
│   │   ├── RoleMiddleware.php       # Verifica livello ruolo gerarchico
│   │   ├── CsrfMiddleware.php       # Verifica token POST/PUT/DELETE
│   │   ├── RateLimitMiddleware.php  # Anti brute-force / spam
│   │   └── SecurityHeadersMiddleware.php
│   │
│   └── Helpers/
│       ├── functions.php            # Helper globali (e(), csrf_field(), old())
│       └── constants.php
│
├── config/                          # 🔒 Configurazioni (fuori da public/)
│   ├── app.php                      # Nome app, env, debug, timezone, url base
│   ├── database.php                 # PDO config (legge da .env via getenv())
│   ├── session.php                  # Cookie params hardened
│   ├── mail.php                     # SMTP config (da .env)
│   ├── roles.php                    # Mappatura gerarchica ruoli (vedi §3)
│   ├── routes.php                   # Definizione rotte + middleware + ruolo richiesto
│   └── security.php                 # Allowlist upload, max size, password policy
│
├── views/                           # 🔒 Template PHP (fuori da public/)
│   ├── layouts/
│   │   ├── app.php                  # Layout principale (header/footer/nav)
│   │   ├── auth.php                 # Layout login/register
│   │   └── admin.php                # Layout area admin
│   ├── partials/
│   │   ├── header.php
│   │   ├── footer.php
│   │   ├── nav.php
│   │   ├── flash.php                # Messaggi flash sessione
│   │   └── csrf_field.php
│   ├── auth/
│   │   ├── login.php
│   │   ├── register.php
│   │   └── password_reset.php
│   ├── public/
│   │   ├── home.php
│   │   ├── material_list.php
│   │   └── material_detail.php
│   ├── user/
│   │   └── dashboard.php
│   ├── manager/
│   │   ├── material_form.php
│   │   ├── material_index.php
│   │   └── company_profile.php
│   ├── admin/
│   │   ├── moderation_queue.php
│   │   ├── company_verify.php
│   │   └── reports.php
│   ├── superadmin/
│   │   ├── users.php
│   │   ├── roles.php
│   │   └── audit_log.php
│   └── errors/
│       ├── 403.php
│       ├── 404.php
│       └── 500.php
│
├── database/                        # 🔒 Schema + migrazioni + seed
│   ├── migrations/
│   │   ├── 001_create_roles_table.sql
│   │   ├── 002_create_users_table.sql
│   │   ├── 003_create_companies_table.sql
│   │   ├── 004_create_materials_table.sql
│   │   ├── 005_create_publications_table.sql
│   │   ├── 006_create_contact_requests_table.sql
│   │   ├── 007_create_moderation_logs_table.sql
│   │   ├── 008_create_reports_table.sql
│   │   ├── 009_create_audit_logs_table.sql
│   │   └── 010_create_password_resets_table.sql
│   ├── seeds/
│   │   ├── roles_seed.sql           # Inserisce i 5 livelli ruolo (0-4)
│   │   └── superadmin_seed.sql      # Primo Super Admin
│   └── schema.sql                   # Schema completo per import iniziale
│
├── storage/                         # 🔒 Runtime data (fuori da public/)
│   ├── logs/
│   │   ├── app.log                  # Log applicativo (rotated daily)
│   │   ├── error.log                # Errori PHP
│   │   ├── audit.log                # Audit GDPR (anonimizzato)
│   │   └── security.log             # Tentativi login falliti, CSRF mismatch, ecc.
│   ├── cache/
│   │   ├── views/                   # Template compilati (se attivo)
│   │   └── queries/                 # Cache query lente
│   ├── sessions/                    # File sessione (se save_handler=files)
│   └── tmp/                         # Upload temporanei prima di spostamento
│
├── tests/                           # PHPUnit
│   ├── Unit/
│   ├── Integration/
│   └── bootstrap.php
│
├── vendor/                          # 🔒 Composer (fuori da public/, ignorato git)
│
├── .env                             # 🔒 Credenziali (mai committato)
├── .env.example                     # Template senza valori reali
├── .gitignore                       # Esclude .env, vendor/, storage/, uploads/
├── .htaccess                        # Root .htaccess: blocca tutto tranne public/
├── composer.json
├── composer.lock
├── README.md
└── LICENSE
```

---

## 2. Pattern Front-Controller

### 2.1 Flusso richiesta

```
Browser
  ↓ HTTP request
public/.htaccess          [rewrite + headers sicurezza]
  ↓ tutto → index.php
public/index.php          [bootstrap]
  ↓
src/Core/Application.php  [carica .env, config, autoload]
  ↓
src/Core/Router.php       [match rotta → controller@action]
  ↓
Middleware pipeline       [Auth → Role → CSRF → RateLimit]
  ↓
Controller@action         [valida input, chiama Service]
  ↓
Service                   [business logic, transazioni]
  ↓
Repository / Model        [PDO prepared statements]
  ↓
Database MySQL
  ↑ ResultSet
Controller
  ↓
View                      [escape automatico output]
  ↓
Response → Browser
```

### 2.2 `public/index.php` (entry point minimale)

```php
<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_START', microtime(true));

require APP_ROOT . '/vendor/autoload.php';

(new \App\Core\Application(APP_ROOT))->run();
```

### 2.3 `public/.htaccess`

```apache
# Disabilita indici directory
Options -Indexes -MultiViews

# Forza HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Front Controller: tutto → index.php (eccetto file/dir esistenti)
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]

# Security headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "DENY"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    Header always set Permissions-Policy "geolocation=(), microphone=(), camera=()"
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains; preload"
    Header always set Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'"
</IfModule>

# Blocca accesso a file sensibili
<FilesMatch "(^\.|composer\.|package\.|\.env|\.md|\.log|\.sql)">
    Require all denied
</FilesMatch>

# Caching asset statici (performance)
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 year"
    ExpiresByType application/javascript "access plus 1 year"
    ExpiresByType image/jpeg "access plus 6 months"
    ExpiresByType image/png "access plus 6 months"
    ExpiresByType image/webp "access plus 6 months"
    ExpiresByType font/woff2 "access plus 1 year"
</IfModule>

# Compressione
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/css application/javascript application/json image/svg+xml
</IfModule>
```

### 2.4 `public/uploads/.htaccess` (no exec)

```apache
<FilesMatch "\.(php|phtml|php3|php4|php5|php7|php8|pl|py|jsp|asp|sh|cgi)$">
    Require all denied
</FilesMatch>
Options -ExecCGI
SetHandler default-handler
```

### 2.5 Root `.htaccess` (blocca tutto fuori public/)

```apache
# Se StackCP punta document root alla root del repo (fallback)
RewriteEngine On
RewriteRule ^(?!public/)(.*)$ public/$1 [L]
```

> ⚠️ Su StackCP impostare **document root → `/public`** in pannello. Il root `.htaccess` è solo fallback.

---

## 3. Gerarchia Ruoli (file `config/roles.php`)

### 3.1 Livelli numerici (gerarchia: livello maggiore = più permessi)

| Livello | Nome             | Descrizione                                                                 |
|---------|------------------|-----------------------------------------------------------------------------|
| **4**   | Super Admin      | Controllo totale: gestione ruoli, sistema, audit log, backup, settings      |
| **3**   | Admin            | Moderazione contenuti, verifica aziende, gestione segnalazioni              |
| **2**   | Gestore          | Pubblica/modifica materiali della **propria** azienda, gestisce profilo    |
| **1**   | Utente           | Cerca materiali, invia richieste contatto, riceve risposte                  |
| **0**   | Visualizzatore   | Solo lettura pubblica (lista materiali anonimizzata, no contatto)           |

### 3.2 Implementazione gerarchica

```php
// config/roles.php
return [
    'levels' => [
        'visualizzatore' => 0,
        'utente'         => 1,
        'gestore'        => 2,
        'admin'          => 3,
        'super_admin'    => 4,
    ],

    // Permessi cumulativi: chi ha livello N ha tutti i permessi dei livelli < N
    'permissions' => [
        0 => ['material.view_public'],
        1 => ['material.view_full', 'contact_request.create', 'contact_request.view_own'],
        2 => ['material.create', 'material.update_own', 'material.delete_own',
              'company.update_own', 'excel.import'],
        3 => ['material.moderate', 'material.suspend', 'company.verify',
              'report.handle', 'user.view_any'],
        4 => ['user.create', 'user.update_any', 'user.delete_any',
              'role.assign', 'system.settings', 'audit.view', 'gdpr.export', 'gdpr.delete'],
    ],
];
```

### 3.3 Middleware controllo gerarchico

```php
// src/Middleware/RoleMiddleware.php (logica)
public function handle(Request $request, int $minLevel): bool {
    $user = Auth::user();
    if (!$user) { Response::redirect('/login'); }
    if ($user->role_level < $minLevel) {
        Logger::security("Tentativo accesso non autorizzato", [
            'user_id' => $user->id, 'required' => $minLevel, 'actual' => $user->role_level
        ]);
        Response::abort(403);
    }
    return true;
}
```

### 3.4 Schema tabella `users` (estratto)

```sql
CREATE TABLE users (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id      BIGINT UNSIGNED NULL,
    email           VARBINARY(255) NOT NULL,              -- AES-256 ciphertext
    email_hash      CHAR(64) NOT NULL UNIQUE,             -- SHA-256 per lookup
    password_hash   VARCHAR(255) NOT NULL,                -- bcrypt cost 12
    role_level      TINYINT UNSIGNED NOT NULL DEFAULT 1,  -- 0..4
    status          ENUM('active','pending','suspended','deleted') DEFAULT 'pending',
    email_verified_at TIMESTAMP NULL,
    last_login_at   TIMESTAMP NULL,
    failed_logins   TINYINT UNSIGNED DEFAULT 0,
    locked_until    TIMESTAMP NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      TIMESTAMP NULL,                       -- soft delete GDPR
    INDEX idx_role (role_level),
    INDEX idx_status (status),
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL
) ENGINE=InnoDB CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 4. Mapping rotte → ruolo richiesto (`config/routes.php`)

| Metodo | URI                              | Controller@action                          | Livello min |
|--------|----------------------------------|--------------------------------------------|-------------|
| GET    | `/`                              | `HomeController@index`                     | 0           |
| GET    | `/materiali`                     | `MaterialListController@index`             | 0           |
| GET    | `/materiali/{id}`                | `MaterialDetailController@show`            | 1           |
| GET    | `/login`                         | `LoginController@showForm`                 | guest       |
| POST   | `/login`                         | `LoginController@authenticate`             | guest       |
| POST   | `/logout`                        | `LogoutController@logout`                  | 1           |
| GET    | `/dashboard`                     | `DashboardController@index`                | 1           |
| POST   | `/materiali/{id}/contatto`       | `ContactRequestController@store`           | 1           |
| GET    | `/gestore/materiali`             | `MaterialController@index`                 | 2           |
| POST   | `/gestore/materiali`             | `MaterialController@store`                 | 2           |
| PUT    | `/gestore/materiali/{id}`        | `MaterialController@update`                | 2           |
| DELETE | `/gestore/materiali/{id}`        | `MaterialController@destroy`               | 2           |
| POST   | `/gestore/import-excel`          | `ImportExcelController@upload`             | 2           |
| GET    | `/admin/moderazione`             | `ModerationController@queue`               | 3           |
| POST   | `/admin/moderazione/{id}/approva`| `ModerationController@approve`             | 3           |
| POST   | `/admin/moderazione/{id}/sospendi`| `ModerationController@suspend`            | 3           |
| POST   | `/admin/aziende/{id}/verifica`   | `CompanyVerifyController@verify`           | 3           |
| GET    | `/superadmin/utenti`             | `UserManagementController@index`           | 4           |
| POST   | `/superadmin/utenti/{id}/ruolo`  | `RoleManagementController@assign`          | 4           |
| GET    | `/superadmin/audit`              | `AuditLogController@index`                 | 4           |
| POST   | `/superadmin/utenti/{id}/oblio`  | `UserManagementController@gdprDelete`      | 4           |

---

## 5. `.gitignore` obbligatorio

```gitignore
# Segreti
.env
.env.*
!.env.example

# Dipendenze
/vendor/
/node_modules/

# Runtime
/storage/logs/*
/storage/cache/*
/storage/sessions/*
/storage/tmp/*
!/storage/logs/.gitkeep
!/storage/cache/.gitkeep

# Upload utenti
/public/uploads/*
!/public/uploads/.htaccess
!/public/uploads/.gitkeep

# OS / IDE
.DS_Store
Thumbs.db
.idea/
.vscode/
*.swp

# Build
/public/assets/css/*.min.css.map
/public/assets/js/*.min.js.map
```

---

## 6. Deploy StackCP (note operative)

1. **Document root** in pannello StackCP → `/public` (NON la root del repo).
2. **`.env`** in `/var/www/<dominio>/private/` o comunque **fuori** da `public_html/`.
3. Repository git clonato in `/home/<user>/repos/waste-exchange-textile/`.
4. Symlink `public_html → /home/<user>/repos/waste-exchange-textile/public`.
5. Permessi: `750` dir, `640` file, `storage/` e `public/uploads/` scrivibili (`770`).
6. Owner: utente PHP-FPM (non `root`, non `www-data` se hosting condiviso usa l'utente del pannello).
7. PHP 8.2 opcache **abilitato** in produzione, `display_errors=Off`, `log_errors=On`.

---

## 7. Stack tecnico vincolato

- **PHP**: 8.2 (strict_types ovunque, readonly properties, enum, typed properties)
- **DB**: MySQL 8.0 / MariaDB 10.6+ — InnoDB, utf8mb4
- **Frontend**: HTML5 semantico + ARIA, CSS vanilla (no framework JS pesante), JS minimale vanilla / Alpine.js opzionale
- **Composer**: PSR-4 autoload, PSR-12 code style
- **No framework full-stack**: niente Laravel/Symfony — stack custom leggero per controllo totale e basso overhead su StackCP

---

**Fine STRUCTURE.md**
