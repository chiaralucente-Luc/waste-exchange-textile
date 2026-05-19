# Waste Exchange Textile

**Piattaforma digitale B2B per lo scambio di scarti tessili non pericolosi nel distretto toscano (Prato – Empoli).**

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4)]()
[![MySQL](https://img.shields.io/badge/MySQL%2FMariaDB-10.11-4479A1)]()
[![Status](https://img.shields.io/badge/stato-MVP-success)]()

---

## Obiettivo

Trasformare gli scarti tessili industriali in una **risorsa economica circolare** facilmente scambiabile.

Il settore tessile pratese/empolese genera quantità rilevanti di sfridi, filati, tessuti invenduti e surplus. Oggi questi materiali sono dispersi e costosi da smaltire. **Waste Exchange Textile** risolve quattro problemi concreti:

- **Riduzione dei costi di smaltimento** degli sfridi per i produttori;
- **Recupero di materie prime secondarie** a costo competitivo per chi le riusa;
- **Centralizzazione delle informazioni** su materiali disponibili nel distretto;
- **Riduzione dell'impatto ambientale** evitando discarica/incenerimento e abbattendo le emissioni di CO₂.

La piattaforma è un sistema di **discovery e contatto** (bulletin board B2B): facilita l'incontro tra aziende ma **non gestisce** transazioni, pagamenti, trasporti né conformità normativa dei rifiuti, che restano responsabilità esclusiva delle aziende.

---

## Tech Stack

| Layer | Tecnologia |
|-------|-----------|
| Backend | **PHP 8** — architettura Front-Controller, routing custom, MVC leggero (no framework) |
| Database | **MySQL / MariaDB 10.11** — InnoDB, utf8mb4 |
| Sicurezza | PDO prepared statements, AES-256-GCM (dati sensibili), bcrypt (password), CSRF token, CSP strict, HSTS |
| Frontend | **HTML5 semantico**, CSS custom (design system editoriale: Playfair Display + Inter), **Vanilla JavaScript** (zero framework) |
| Client-side | **LocalStorage** (offerte/acquisti MVP), **EmailJS** (notifiche email reali browser-side) |
| Hosting | StackCP (Apache, PHP-FPM), deploy via FTP |
| Conformità | GDPR (export/oblio), WCAG 2.1 AA, cookie policy tecnica |

> Nota: il progetto **non usa Tailwind né React**. Lo stile è CSS custom mobile-first; la logica client è Vanilla JS modulare.

---

## Funzionalità principali

### Pubblico
- Bacheca materiali con **ricerca/filtri client-side istantanei** (testo, categoria, area) case-insensitive + reset
- Schede materiale complete: composizione, quantità, **sezione venditore** (azienda, email `mailto:`, telefono `tel:`), prezzo
- Dataset demo del distretto sempre disponibile + materiali reali/pending

### Marketplace
- **Acquista Subito** — modale conferma → stato "VENDUTO" persistito in LocalStorage
- **Asta / Fai un'offerta** — validazione importo > base e > miglior offerta, salvataggio LocalStorage
- **Notifica email reale** via EmailJS (con persistenza locale garantita anche in caso di errore invio)
- Riconoscimento automatico utente loggato (no reinserimento dati)

### Account & Auth
- Registrazione azienda con **cascading select Provincia → Comune** (tutta la Toscana)
- Login con brute-force lock, sessioni hardened (SameSite=Strict, fingerprint anti-hijack)
- Fallback resiliente: registrazione/login funzionano anche con DB temporaneamente irraggiungibile (coda cifrata + sync automatico)
- Area account con **GDPR**: export dati JSON, diritto all'oblio con doppia conferma

### Gestione & Moderazione
- Pubblicazione materiali protetta (solo utenti autenticati) con auto-fill dati venditore
- Gerarchia ruoli L0–L4 (Visualizzatore → Super Admin)
- Moderazione pubblicazioni, verifica aziende, gestione segnalazioni

### Conformità
- Pagine legali reali: **Privacy Policy** (GDPR), **Termini di Servizio**, **Cookie Policy**
- Cookie banner tecnico con consenso LocalStorage
- Accessibilità: focus-visible mint, ARIA, HTML5 semantico, contrasti AA

---

## Architettura

```
public/            # unica cartella esposta web (Front-Controller index.php)
  assets/          # css/ js/ img/
  uploads/
src/
  Core/            # Application, Router, Request, Response, Database, Auth,
                   # Encryption, Csrf, Session, Validator, Logger, Env
  Controllers/     # Auth, Public, User, Manager, Admin, SuperAdmin
  Services/        # Material, ContactRequest, Moderation, Gdpr,
                   # PendingRegistration{Store,Sync}, PendingMaterialStore
  Repositories/    # Material, Company, ContactRequest, User, Report, ...
  Data/            # SampleMaterials, ToscanaGeo
  Helpers/
config/            # app, database, routes, roles, session, security
views/             # layouts, public, auth, legal, user, manager, admin
database/          # schema.sql, migrations, seeds
storage/           # logs, cache, sessions, tmp (runtime, gitignored)
```

---

## Setup locale

```bash
# 1. Copia env
cp .env.example .env
# 2. Genera APP_KEY (256-bit base64) e compila DB_* in .env
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
# 3. Crea schema
php database/install.php
# 4. Bootstrap Super Admin
php database/bootstrap_superadmin.php "email@dominio.it" "PasswordForte#2026!"
# 5. Dev server
php -S 127.0.0.1:8000 -t public public/index.php
```

EmailJS: inserire le proprie chiavi in `public/assets/js/emailjs-config.js`
(`PUBLIC_KEY`, `SERVICE_ID`, `TEMPLATE_ID`).

---

## Team

| Ruolo | Nome |
|-------|------|
| Sviluppo Webapp | **Chiara Lucente** |
| PRD / Product | **Diego Montenegro** |
| PRD / Product | **Mohamed Zahir** |
| Contributo | **Davide Simonti** |

---

## Licenza

Progetto proprietario — MVP didattico/dimostrativo. Tutti i diritti riservati © 2026.
