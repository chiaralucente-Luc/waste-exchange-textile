# USERFLOW.md — Waste Exchange Textile

> Flussi logici end-to-end. Per ogni azione: **ruolo minimo** richiesto e propagazione dati tra **UI → Controller → Service → Repository → Database**.
> Notazione livelli: `L0`=Visualizzatore · `L1`=Utente · `L2`=Gestore · `L3`=Admin · `L4`=Super Admin · `G`=Guest (non autenticato).

---

## Indice flussi

1. [Registrazione azienda](#1-registrazione-azienda)
2. [Login + sessione](#2-login--sessione)
3. [Password reset](#3-password-reset)
4. [Pubblicazione materiale](#4-pubblicazione-materiale)
5. [Import Excel materiali](#5-import-excel-materiali)
6. [Ricerca materiali (lista + filtri)](#6-ricerca-materiali)
7. [Visualizzazione scheda materiale](#7-visualizzazione-scheda-materiale)
8. [Richiesta contatto](#8-richiesta-contatto)
9. [Risposta a richiesta contatto](#9-risposta-a-richiesta-contatto)
10. [Moderazione pubblicazioni](#10-moderazione-pubblicazioni)
11. [Verifica aziende](#11-verifica-aziende)
12. [Segnalazione contenuti](#12-segnalazione-contenuti)
13. [Gestione utenti / ruoli (SuperAdmin)](#13-gestione-utenti--ruoli)
14. [Diritto all'oblio GDPR](#14-diritto-alloblio-gdpr)
15. [Export dati personali GDPR](#15-export-dati-personali-gdpr)

---

## Convenzione descrizione flusso

```
Step N → [Layer] → Azione tecnica · Tabella · Validazione · Output
```

Layer:
- **UI**: form HTML / fetch JS
- **MW**: middleware (Auth/Role/CSRF/RateLimit)
- **CTRL**: controller
- **SVC**: service (business logic)
- **REPO**: repository (query)
- **DB**: MySQL
- **LOG**: scrittura su `storage/logs/`

---

## 1. Registrazione azienda

**Ruolo richiesto:** `G` (guest)
**Risultato:** account `pending`, account verificato manualmente da `L3`.

```
1 → [UI]   GET /registrazione → views/auth/register.php
            Form: ragione_sociale, p_iva, email_aziendale, telefono, area (Prato|Empoli),
                  password, password_confirm, accettazione_privacy, csrf_token

2 → [UI]   POST /registrazione  [Content-Type: application/x-www-form-urlencoded]

3 → [MW]   CsrfMiddleware → verifica token sessione vs POST
            RateLimitMiddleware → max 3 registrazioni / IP / ora

4 → [CTRL] RegisterController@store
            - Validator: email RFC5322, p_iva regex IT^[0-9]{11}$, password ≥12 + complessità
            - Sanitizer: htmlspecialchars su ragione_sociale, telefono
            - Verifica unicità: email_hash NON presente in users

5 → [SVC]  AuthService::register($dto)
            - Hash email: hash('sha256', strtolower($email)) per lookup deterministico
            - Cifra email: Encryption::encrypt($email) → AES-256-GCM
            - Cifra telefono: Encryption::encrypt($phone)
            - Hash password: password_hash($pwd, PASSWORD_BCRYPT, ['cost'=>12])
            - BEGIN TRANSACTION

6 → [REPO] CompanyRepository::create([ragione_sociale, p_iva, area, status='pending'])
            → INSERT companies … RETURNING id

7 → [REPO] UserRepository::create([company_id, email_hash, email_enc, password_hash,
                                    phone_enc, role_level=2, status='pending'])
            → INSERT users …
            COMMIT

8 → [SVC]  NotificationService::sendVerificationEmail($user)
            - Genera token URL-safe random_bytes(32) → hex
            - INSERT password_resets (user_id, token_hash=hash('sha256',$token), expires_at=NOW+1d)
            - Invia mail con link /verifica-email?token=$token

9 → [LOG]  audit.log → "user.register" {user_id, ip, ua_hash}

10 → [UI]  Redirect /registrazione/successo → "Riceverai email di conferma. Account verrà
            attivato manualmente da un moderatore entro 24h."
```

**Tabelle scritte:** `companies`, `users`, `password_resets`, `audit_logs`
**Errori gestibili:** email duplicata → 422 "Email già registrata" · p_iva non valida → 422 · csrf fail → 419

---

## 2. Login + sessione

**Ruolo richiesto:** `G`
**Risultato:** sessione PHP autenticata, redirect dashboard.

```
1 → [UI]   GET /login → form (email, password, csrf_token)

2 → [UI]   POST /login

3 → [MW]   CsrfMiddleware
            RateLimitMiddleware → max 5 tentativi / 15min / (IP + email_hash)

4 → [CTRL] LoginController@authenticate
            - Validator: email format
            - email_hash = hash('sha256', strtolower($email))

5 → [REPO] UserRepository::findByEmailHash($hash)
            → SELECT * FROM users WHERE email_hash=:h AND status='active' AND deleted_at IS NULL

6 → [SVC]  AuthService::attempt($user, $password)
            - Se user NULL → password_verify($password, DUMMY_HASH) (timing-safe)
              → fail
            - Se locked_until > NOW() → 423 Locked
            - password_verify($password, $user->password_hash)
            - SE OK:
              - UPDATE users SET failed_logins=0, locked_until=NULL, last_login_at=NOW(),
                last_login_ip_hash=hash('sha256',$ip)
              - session_regenerate_id(true)
              - $_SESSION['uid']=$user->id; $_SESSION['lvl']=$user->role_level;
                $_SESSION['fp']=hash('sha256',$ua.$ip.SECRET)
            - SE FAIL:
              - UPDATE users SET failed_logins=failed_logins+1
              - Se failed_logins >= 5 → locked_until = NOW() + 30 min
              - LOG security.log → "login.failed" {email_hash, ip}

7 → [UI]   Redirect by role_level:
            L1 → /dashboard · L2 → /gestore/materiali ·
            L3 → /admin/moderazione · L4 → /superadmin/utenti
```

---

## 3. Password reset

**Ruolo richiesto:** `G`

```
1 → POST /password-reset/richiedi → email
2 → AuthService::sendResetLink → genera token, INSERT password_resets, invia mail
   (risposta sempre "se l'email esiste riceverai un link" — no user enumeration)
3 → GET /password-reset?token=… → mostra form
4 → POST /password-reset → verifica token (SHA-256, expires_at, used_at IS NULL),
   aggiorna password_hash, UPDATE password_resets SET used_at=NOW(),
   invalida tutte le sessioni dell'utente (delete da storage/sessions/* matching uid)
```

---

## 4. Pubblicazione materiale

**Ruolo richiesto:** `L2` (Gestore)
**Risultato:** materiale + pubblicazione in stato `in_revisione`, in coda moderazione.

```
1 → [UI]   GET /gestore/materiali/nuovo → form
            Campi: titolo, categoria (enum), quantita_kg, unita, descrizione,
                   area (auto da azienda), foto[] (multi-upload), csrf_token

2 → [UI]   POST /gestore/materiali  [Content-Type: multipart/form-data]

3 → [MW]   AuthMiddleware (L≥1) → RoleMiddleware (L≥2) → CsrfMiddleware

4 → [CTRL] MaterialController@store
            - Validator:
              * titolo: string 3..200, sanitize htmlspecialchars
              * categoria: in(['ritagli','filati','tessuti','denim','surplus','altro'])
              * quantita_kg: numeric > 0
              * descrizione: string ≤2000, strip_tags + htmlspecialchars
              * foto: array ≤5, ogni file:
                  - mime via finfo_file in ['image/jpeg','image/png','image/webp']
                  - size ≤ 5MB
                  - dimensioni ≥ 200x200, ≤ 4000x4000
                  - sha256 file NON duplicato per la company (anti-spam)

5 → [SVC]  MaterialService::publish($dto, $userId, $companyId)
            - BEGIN TRANSACTION
            - Verifica company.status='verified' (altrimenti 403)

6 → [REPO] MaterialRepository::create([company_id, titolo, categoria, quantita_kg,
                                        descrizione, area, created_by=$userId])
            → INSERT materials … RETURNING id

7 → [SVC]  Per ogni foto:
            - Move da storage/tmp → public/uploads/materials/{material_id}/{uuid}.{ext}
            - Genera thumb 400px via GD (no exif preservation)
            - INSERT material_photos (material_id, path, mime, size, sha256)

8 → [REPO] PublicationRepository::create([material_id, status='in_revisione',
                                          submitted_at=NOW()])
            → INSERT publications …
            COMMIT

9 → [SVC]  NotificationService::notifyModerators(new_publication, $pub_id)
            → email + record in moderation_queue (admin vedrà a /admin/moderazione)

10 → [LOG] audit.log → "material.create" {user_id, material_id, company_id}

11 → [UI]  Redirect /gestore/materiali → flash success
            "Materiale inviato. Visibile dopo approvazione moderatore (entro 24h)."
```

**Tabelle scritte:** `materials`, `material_photos`, `publications`, `audit_logs`
**Stato risultante:** `publications.status = 'in_revisione'` → invisibile a `L0/L1`

---

## 5. Import Excel materiali

**Ruolo richiesto:** `L2`
**Risultato:** N materiali in stato `in_revisione`, report errori per riga.

```
1 → POST /gestore/import-excel + file .xlsx (max 2MB)
2 → ImportExcelController@upload
   - Mime check via finfo → application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
   - Parse via PhpSpreadsheet con MaxColumn cap = 10, MaxRow cap = 500
3 → ExcelImportService::process
   - Schema atteso: A=titolo, B=categoria, C=quantita_kg, D=descrizione, E=area
   - Per ogni riga: stessa Validator pipeline del flow §4
   - BEGIN TRANSACTION; insert batch (100 alla volta); COMMIT
   - Righe invalide → array $errors[]
4 → audit.log → "material.bulk_import" {user_id, ok_count, error_count}
5 → UI: report HTML con tabella OK/KO + link download CSV errori
```

---

## 6. Ricerca materiali

**Ruolo richiesto:** `L0` (pubblico, ma con dati ridotti) · `L1`+ vede dati completi

```
1 → [UI]   GET /materiali?categoria=ritagli&area=prato&q=lana&page=2

2 → [CTRL] MaterialListController@index
            - Validator query string: page≥1≤999, categoria in enum, area in enum,
              q string ≤100 (strip caratteri non alfanumerici + spazi)

3 → [REPO] MaterialRepository::search($filters, $page, $perPage=20)
            → Query con prepared statements:
              SELECT m.id, m.titolo, m.categoria, m.quantita_kg, m.area,
                     mp.path AS thumb,
                     c.id AS company_id  -- per L≥1 si aggiunge anche ragione_sociale
              FROM materials m
              INNER JOIN publications p ON p.material_id=m.id AND p.status='attiva'
              INNER JOIN companies c ON c.id=m.company_id AND c.status='verified'
              LEFT JOIN material_photos mp ON mp.material_id=m.id AND mp.is_primary=1
              WHERE m.deleted_at IS NULL
                [AND m.categoria=:cat]
                [AND m.area=:area]
                [AND MATCH(m.titolo, m.descrizione) AGAINST(:q IN BOOLEAN MODE)]
              ORDER BY p.approved_at DESC
              LIMIT :off, :lim
            (FULLTEXT index su materials(titolo, descrizione))

4 → [CTRL] Render views/public/material_list.php
            - Per L0: nome azienda → "Azienda verificata (#${id_hashids})"
            - Per L≥1: ragione_sociale visibile
            - CTA "Richiedi contatto" disabilitata se L<1 → link a /login

5 → Cache: opzionale, key = md5(filters+page), TTL 60s, in storage/cache/queries/
```

---

## 7. Visualizzazione scheda materiale

**Ruolo richiesto:** `L1`+ (scheda completa). `L0` vede pagina ma con CTA bloccata.

```
1 → GET /materiali/{id}
2 → AuthMiddleware (soft: L0 ammesso)
3 → MaterialDetailController@show
   - Repo: SELECT materiale + foto + company anonimizzata + count_richieste
4 → INSERT INTO material_views (material_id, viewer_user_id, viewed_at, ip_hash)
   (per metrica match_rate e tempo_primo_contatto)
5 → Render views/public/material_detail.php
```

---

## 8. Richiesta contatto

**Ruolo richiesto:** `L1`
**Risultato:** `contact_requests` riga + email al gestore proprietario.

```
1 → [UI]   POST /materiali/{id}/contatto
            Body: messaggio (opz, ≤500 char), csrf_token

2 → [MW]   AuthMiddleware (L≥1) → CsrfMiddleware → RateLimitMiddleware
            (max 10 richieste/utente/ora; max 3 verso stessa azienda/giorno)

3 → [CTRL] ContactRequestController@store
            - Verifica material esiste, publication.status='attiva'
            - Verifica $userId NON appartiene a material.company_id (no auto-contatto)
            - Sanitize messaggio: strip_tags + htmlspecialchars

4 → [SVC]  ContactRequestService::create
            - INSERT contact_requests (material_id, requester_user_id, requester_company_id,
              target_company_id, messaggio, status='inviata', created_at=NOW())
            - Decifra email gestore target (Encryption::decrypt) **solo in memoria**,
              passa a Mailer, NON salva in chiaro
            - NotificationService::notifyTargetCompany

5 → [LOG]  audit.log → "contact_request.create" {req_id, requester_id, target_company_id}

6 → [UI]   200 JSON {status: 'ok'} → toast "Richiesta inviata. Attendi risposta."
```

**Stati `contact_requests.status`:** `inviata` → `visualizzata` (quando target apre dettaglio) → `risposta_ricevuta` (quando target invia risposta) → `chiusa`

---

## 9. Risposta a richiesta contatto

**Ruolo richiesto:** `L2` (target — solo proprietario azienda destinataria)

```
1 → GET /gestore/richieste → lista richieste verso la propria azienda
2 → POST /gestore/richieste/{id}/rispondi → messaggio
3 → ContactRequestController@reply
   - Verifica $user->company_id == contact_request.target_company_id (ownership)
   - UPDATE contact_requests SET status='risposta_ricevuta', responded_at=NOW(),
     response_message_enc=Encryption::encrypt($msg)
   - Email al requester con messaggio
   - audit.log
```

---

## 10. Moderazione pubblicazioni

**Ruolo richiesto:** `L3`

```
1 → GET /admin/moderazione
2 → ModerationController@queue
   - Repo: SELECT publications WHERE status='in_revisione' ORDER BY submitted_at ASC
3 → Per ogni pubblicazione, due azioni:
   3a → POST /admin/moderazione/{id}/approva
        → ModerationService::approve($pubId, $adminId)
        → UPDATE publications SET status='attiva', approved_at=NOW(), approved_by=:admin
        → INSERT moderation_logs (publication_id, admin_id, action='approve', note, created_at)
        → NotificationService::notifyOwner(approved)
        → audit.log

   3b → POST /admin/moderazione/{id}/sospendi  (con motivo obbligatorio)
        → UPDATE publications SET status='sospesa', moderated_at=NOW(), moderated_by=:admin
        → INSERT moderation_logs (… action='suspend', note=:motivo)
        → Email al proprietario con motivo
```

---

## 11. Verifica aziende

**Ruolo richiesto:** `L3`

```
1 → GET /admin/aziende?status=pending
2 → Admin verifica manualmente (PIVA, email aziendale dominio, eventuale telefonata)
3 → POST /admin/aziende/{id}/verifica → status='verified'
   - UPDATE companies SET status='verified', verified_at=NOW(), verified_by=:admin
   - UPDATE users SET status='active' WHERE company_id=:id AND status='pending'
   - audit.log + email benvenuto
```

---

## 12. Segnalazione contenuti

**Ruolo richiesto:** `L1`+

```
1 → POST /materiali/{id}/segnala → motivo (enum: 'pericoloso','spam','frode','altro'), note
2 → ReportController@store
   - INSERT reports (material_id, reporter_user_id, motivo, note, status='aperta')
   - Se motivo='pericoloso' → UPDATE publications.status='sospesa' immediato
     (sospensione cautelare automatica)
   - Notifica L3
3 → L3 risolve via /admin/segnalazioni/{id} → status='chiusa_confermata' | 'chiusa_respinta'
```

---

## 13. Gestione utenti / ruoli

**Ruolo richiesto:** `L4`

```
GET  /superadmin/utenti                → lista paginata
POST /superadmin/utenti/{id}/ruolo     → cambia role_level (1..3)
                                          ⚠️ Non si può creare un altro L4 via UI:
                                          richiede CLI + .env flag SUPERADMIN_BOOTSTRAP=1
POST /superadmin/utenti/{id}/sospendi  → status='suspended', invalidate sessions
POST /superadmin/utenti/{id}/riattiva  → status='active'
```

Ogni azione → `audit_logs` con `actor_id`, `target_user_id`, `action`, `diff_json`.

---

## 14. Diritto all'oblio GDPR

**Ruolo richiesto:** `L1` (per i propri dati) oppure `L4` (per qualsiasi utente)
**Tempo SLA:** ≤30 giorni dalla richiesta (art. 17 GDPR).

```
1 → [UI]   POST /account/oblio (utente) oppure /superadmin/utenti/{id}/oblio (L4)
            Conferma password + checkbox "Ho compreso che l'azione è irreversibile"

2 → [SVC]  GdprService::eraseUser($userId)
            - BEGIN TRANSACTION
            - Anonimizza users:
                email_enc = NULL, email_hash = SHA256("erased:"||uuid),
                password_hash = '', phone_enc = NULL,
                status = 'deleted', deleted_at = NOW()
            - Anonimizza contact_requests dove requester_user_id=$id:
                messaggio = '[contenuto rimosso GDPR]'
            - Anonimizza moderation_logs/audit_logs:
                non cancella (necessari per legge),
                ma sostituisce user_id con hash pseudonimo + actor_label='ERASED'
            - Soft-delete materials/publications:
                deleted_at=NOW(), titolo='[Rimosso]', descrizione=''
                (mantiene aggregati per statistiche)
            - Cancella physical: public/uploads/materials/{id}/* via unlink
            - Cancella sessions su disco filtro su uid
            COMMIT

3 → [LOG]  audit.log → "gdpr.erase" {target_user_id_hash, actor_id, ts}
            (registrato senza dati personali)

4 → [UI]   Conferma + email finale di conferma cancellazione al vecchio indirizzo
            (prima della cancellazione, mail con receipt)
```

---

## 15. Export dati personali GDPR

**Ruolo richiesto:** `L1` (propri) o `L4` (chiunque)
**Tempo SLA:** ≤30 giorni (art. 15).

```
1 → POST /account/export
2 → GdprService::exportUser($userId)
   - SELECT user (decifrato email/phone), company, materials, publications,
     contact_requests sent/received, moderation_logs proprie
   - Genera JSON UTF-8 + ZIP foto materiali
   - Salva in storage/tmp/exports/{userId}_{token}.zip (chmod 600)
   - Genera download token (1 uso, 24h)
   - Email link: /account/export/download?token=…
3 → Cron daily: cancella zip > 24h
```

---

## Tabella riepilogativa Ruolo / Azione

| Azione                           | L0 | L1 | L2 | L3 | L4 |
|----------------------------------|:--:|:--:|:--:|:--:|:--:|
| Vedere lista materiali (ridotta) | ✅ | ✅ | ✅ | ✅ | ✅ |
| Vedere scheda materiale completa |    | ✅ | ✅ | ✅ | ✅ |
| Inviare richiesta contatto       |    | ✅ | ✅ | ✅ | ✅ |
| Pubblicare materiale             |    |    | ✅ | ✅ | ✅ |
| Import Excel                     |    |    | ✅ | ✅ | ✅ |
| Rispondere richieste verso own   |    |    | ✅ | ✅ | ✅ |
| Moderare pubblicazioni           |    |    |    | ✅ | ✅ |
| Verificare aziende               |    |    |    | ✅ | ✅ |
| Gestire segnalazioni             |    |    |    | ✅ | ✅ |
| Cambiare ruoli (1→3)             |    |    |    |    | ✅ |
| Vedere audit log completo        |    |    |    |    | ✅ |
| GDPR erase su utente terzo       |    |    |    |    | ✅ |
| Modificare settings sistema      |    |    |    |    | ✅ |

---

## Diagramma sequenza ASCII — Esempio richiesta contatto (L1)

```
Browser     Router      AuthMW     CsrfMW   ContactCtrl   Service    Repo      DB        Mailer    Logger
   │           │           │          │          │           │         │         │          │         │
   │POST /m/42/contatto    │          │          │           │         │         │          │         │
   ├──────────►│           │          │          │           │         │         │          │         │
   │           ├──route───►│          │          │           │         │         │          │         │
   │           │           │check uid │          │           │         │         │          │         │
   │           │           ├─────────►│          │           │         │         │          │         │
   │           │           │          │check tok │           │         │         │          │         │
   │           │           │          ├─────────►│           │         │         │          │         │
   │           │           │          │          │validate   │         │         │          │         │
   │           │           │          │          ├──────────►│         │         │          │         │
   │           │           │          │          │           │INSERT   │         │          │         │
   │           │           │          │          │           ├────────►├────────►│          │         │
   │           │           │          │          │           │         │         │          │         │
   │           │           │          │          │           │decrypt email target          │         │
   │           │           │          │          │           ├──────────────────────────────►          │
   │           │           │          │          │           │                              │send mail│
   │           │           │          │          │           │                              ├────────►│
   │           │           │          │          │           │audit                         │         │
   │           │           │          │          │           ├──────────────────────────────────────►│
   │           │           │          │          │ 200 OK    │         │         │          │         │
   │◄──────────┤           │          │          │◄──────────┤         │         │          │         │
```

---

**Fine USERFLOW.md**
