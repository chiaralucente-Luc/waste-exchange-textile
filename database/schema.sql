-- =====================================================================
-- Waste Exchange Textile — Schema MySQL/MariaDB 10.11+
-- Charset utf8mb4 / InnoDB / strict mode
-- Tutti i dati sensibili (email, phone, message) cifrati AES-256-GCM
-- Lookup deterministico via hash SHA-256 + pepper (APP_KEY)
-- =====================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO';
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1) roles — lookup gerarchica ruoli (0..4)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS roles;
CREATE TABLE roles (
    level       TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    slug        VARCHAR(32)  NOT NULL UNIQUE,
    name        VARCHAR(64)  NOT NULL,
    description VARCHAR(255) NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2) companies — aziende del distretto
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS companies;
CREATE TABLE companies (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ragione_sociale   VARCHAR(200)    NOT NULL,
    partita_iva       VARCHAR(20)     NOT NULL,
    partita_iva_hash  CHAR(64)        NOT NULL,
    area              ENUM('prato','empoli','altro') NOT NULL DEFAULT 'altro',
    indirizzo         VARCHAR(255)    NULL,
    citta             VARCHAR(100)    NULL,
    cap               VARCHAR(10)     NULL,
    sito_web          VARCHAR(255)    NULL,
    settore           VARCHAR(100)    NULL,
    descrizione       TEXT            NULL,
    status            ENUM('pending','verified','suspended','deleted') NOT NULL DEFAULT 'pending',
    verified_at       TIMESTAMP       NULL,
    verified_by       BIGINT UNSIGNED NULL,
    created_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at        TIMESTAMP       NULL,
    UNIQUE KEY uk_piva_hash (partita_iva_hash),
    KEY idx_status (status),
    KEY idx_area   (area)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3) users — utenti applicativi (collegati a 0..1 azienda)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id          BIGINT UNSIGNED NULL,
    nome                VARCHAR(100)    NULL,
    cognome             VARCHAR(100)    NULL,
    email_enc           VARBINARY(512)  NULL,     -- AES-256-GCM (NULL solo dopo GDPR erase)
    email_hash          CHAR(64)        NOT NULL, -- SHA-256(lower(email)+pepper)
    phone_enc           VARBINARY(256)  NULL,
    password_hash       VARCHAR(255)    NOT NULL DEFAULT '',
    role_level          TINYINT UNSIGNED NOT NULL DEFAULT 1,
    status              ENUM('pending','active','suspended','deleted') NOT NULL DEFAULT 'pending',
    email_verified_at   TIMESTAMP       NULL,
    last_login_at       TIMESTAMP       NULL,
    last_login_ip_hash  CHAR(64)        NULL,
    failed_logins       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until        TIMESTAMP       NULL,
    totp_secret_enc     VARBINARY(256)  NULL,     -- riservato 2FA futuro
    remember_token_hash CHAR(64)        NULL,
    created_at          TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at          TIMESTAMP       NULL,
    UNIQUE KEY uk_email_hash (email_hash),
    KEY idx_company  (company_id),
    KEY idx_role     (role_level),
    KEY idx_status   (status),
    CONSTRAINT fk_users_company  FOREIGN KEY (company_id)  REFERENCES companies(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_users_role     FOREIGN KEY (role_level)  REFERENCES roles(level)  ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE companies
    ADD CONSTRAINT fk_companies_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE;

-- ---------------------------------------------------------------------
-- 4) materials — materiali tessili pubblicabili
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS materials;
CREATE TABLE materials (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id      BIGINT UNSIGNED NOT NULL,
    created_by      BIGINT UNSIGNED NOT NULL,
    titolo          VARCHAR(200)    NOT NULL,
    categoria       ENUM('ritagli','filati','tessuti','denim','surplus','altro') NOT NULL,
    quantita_kg     DECIMAL(10,2)   NOT NULL,
    unita           ENUM('kg','tonnellate','metri','pezzi','bobine') NOT NULL DEFAULT 'kg',
    descrizione     TEXT            NULL,
    area            ENUM('prato','empoli','altro') NOT NULL,
    colore          VARCHAR(50)     NULL,
    composizione    VARCHAR(200)    NULL,
    note_interne    TEXT            NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      TIMESTAMP       NULL,
    KEY idx_company   (company_id),
    KEY idx_categoria (categoria),
    KEY idx_area      (area),
    KEY idx_created   (created_at),
    KEY idx_deleted   (deleted_at),
    FULLTEXT KEY ft_titolo_desc (titolo, descrizione),
    CONSTRAINT fk_materials_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_materials_user    FOREIGN KEY (created_by) REFERENCES users(id)     ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5) material_photos
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS material_photos;
CREATE TABLE material_photos (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    material_id  BIGINT UNSIGNED NOT NULL,
    path         VARCHAR(500)    NOT NULL,    -- es. /uploads/materials/42/uuid.webp (relativo a public/)
    mime         VARCHAR(64)     NOT NULL,
    size_bytes   INT UNSIGNED    NOT NULL,
    width        SMALLINT UNSIGNED NULL,
    height       SMALLINT UNSIGNED NULL,
    sha256       CHAR(64)        NOT NULL,
    is_primary   TINYINT(1)      NOT NULL DEFAULT 0,
    created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_material (material_id),
    KEY idx_primary  (material_id, is_primary),
    CONSTRAINT fk_photos_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6) publications — annunci (1 a 1 con material per MVP)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS publications;
CREATE TABLE publications (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    material_id   BIGINT UNSIGNED NOT NULL,
    status        ENUM('in_revisione','attiva','sospesa','rimossa') NOT NULL DEFAULT 'in_revisione',
    submitted_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at   TIMESTAMP       NULL,
    approved_by   BIGINT UNSIGNED NULL,
    moderated_at  TIMESTAMP       NULL,
    moderated_by  BIGINT UNSIGNED NULL,
    moderation_note VARCHAR(500)  NULL,
    expires_at    TIMESTAMP       NULL,
    views_count   INT UNSIGNED    NOT NULL DEFAULT 0,
    contacts_count INT UNSIGNED   NOT NULL DEFAULT 0,
    created_at    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_status_approved (status, approved_at),
    KEY idx_material        (material_id),
    CONSTRAINT fk_pub_material  FOREIGN KEY (material_id)  REFERENCES materials(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pub_approver  FOREIGN KEY (approved_by)  REFERENCES users(id)     ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_pub_moderator FOREIGN KEY (moderated_by) REFERENCES users(id)     ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7) contact_requests
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS contact_requests;
CREATE TABLE contact_requests (
    id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    material_id           BIGINT UNSIGNED NOT NULL,
    publication_id        BIGINT UNSIGNED NOT NULL,
    requester_user_id     BIGINT UNSIGNED NOT NULL,
    requester_company_id  BIGINT UNSIGNED NOT NULL,
    target_company_id     BIGINT UNSIGNED NOT NULL,
    message_enc           VARBINARY(2048) NULL,
    response_message_enc  VARBINARY(2048) NULL,
    status                ENUM('inviata','visualizzata','risposta_ricevuta','chiusa') NOT NULL DEFAULT 'inviata',
    viewed_at             TIMESTAMP       NULL,
    responded_at          TIMESTAMP       NULL,
    closed_at             TIMESTAMP       NULL,
    created_at            TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_target_status (target_company_id, status),
    KEY idx_requester     (requester_user_id),
    KEY idx_material      (material_id),
    KEY idx_created       (created_at),
    CONSTRAINT fk_cr_material         FOREIGN KEY (material_id)          REFERENCES materials(id)  ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cr_publication      FOREIGN KEY (publication_id)       REFERENCES publications(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cr_requester_user   FOREIGN KEY (requester_user_id)    REFERENCES users(id)      ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cr_requester_comp   FOREIGN KEY (requester_company_id) REFERENCES companies(id)  ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cr_target_company   FOREIGN KEY (target_company_id)    REFERENCES companies(id)  ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8) moderation_logs
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS moderation_logs;
CREATE TABLE moderation_logs (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    publication_id  BIGINT UNSIGNED NOT NULL,
    admin_id        BIGINT UNSIGNED NULL,
    action          ENUM('approve','suspend','remove','restore','note') NOT NULL,
    note            VARCHAR(500)    NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pub    (publication_id),
    KEY idx_admin  (admin_id),
    KEY idx_action (action),
    CONSTRAINT fk_ml_pub   FOREIGN KEY (publication_id) REFERENCES publications(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ml_admin FOREIGN KEY (admin_id)       REFERENCES users(id)        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9) reports — segnalazioni utenti
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS reports;
CREATE TABLE reports (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    material_id       BIGINT UNSIGNED NOT NULL,
    reporter_user_id  BIGINT UNSIGNED NULL,
    motivo            ENUM('pericoloso','spam','frode','informazioni_errate','altro') NOT NULL,
    note              VARCHAR(1000)   NULL,
    status            ENUM('aperta','in_lavorazione','chiusa_confermata','chiusa_respinta') NOT NULL DEFAULT 'aperta',
    handled_by        BIGINT UNSIGNED NULL,
    handled_at        TIMESTAMP       NULL,
    created_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_status   (status),
    KEY idx_material (material_id),
    CONSTRAINT fk_reports_material FOREIGN KEY (material_id)      REFERENCES materials(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(id)     ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_reports_handler  FOREIGN KEY (handled_by)       REFERENCES users(id)     ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10) audit_logs — audit GDPR/sec (retention 730gg)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS audit_logs;
CREATE TABLE audit_logs (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    actor_user_id BIGINT UNSIGNED NULL,
    actor_label   VARCHAR(64)     NULL,            -- 'ERASED' dopo GDPR
    action        VARCHAR(64)     NOT NULL,        -- es. user.register, material.create, gdpr.erase
    target_type   VARCHAR(64)     NULL,
    target_id     BIGINT UNSIGNED NULL,
    diff_json     JSON            NULL,
    ip_hash       CHAR(64)        NULL,
    ua_hash       CHAR(64)        NULL,
    created_at    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_actor      (actor_user_id),
    KEY idx_action     (action),
    KEY idx_target     (target_type, target_id),
    KEY idx_created    (created_at),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11) password_resets — token reset e verifica email
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS password_resets;
CREATE TABLE password_resets (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id      BIGINT UNSIGNED NOT NULL,
    token_hash   CHAR(64)        NOT NULL UNIQUE,
    purpose      ENUM('password_reset','email_verify') NOT NULL,
    expires_at   TIMESTAMP       NOT NULL,
    used_at      TIMESTAMP       NULL,
    ip_hash      CHAR(64)        NULL,
    created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_user_purpose (user_id, purpose),
    KEY idx_expires      (expires_at),
    CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12) rate_limits — token bucket persistente
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS rate_limits;
CREATE TABLE rate_limits (
    bucket_key    VARCHAR(191)    NOT NULL PRIMARY KEY,
    attempts      INT UNSIGNED    NOT NULL DEFAULT 0,
    window_start  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at    TIMESTAMP       NOT NULL,
    KEY idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13) consents — GDPR consent tracking
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS consents;
CREATE TABLE consents (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NULL,
    visitor_token   CHAR(64)        NULL,
    category        ENUM('necessari','funzionali','analitici','marketing') NOT NULL,
    granted         TINYINT(1)      NOT NULL,
    policy_version  VARCHAR(20)     NOT NULL,
    ip_hash         CHAR(64)        NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_user    (user_id),
    KEY idx_visitor (visitor_token),
    CONSTRAINT fk_consents_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14) material_views — metrica match_rate / tempo primo contatto
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS material_views;
CREATE TABLE material_views (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    material_id    BIGINT UNSIGNED NOT NULL,
    viewer_user_id BIGINT UNSIGNED NULL,
    ip_hash        CHAR(64)        NULL,
    viewed_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_material (material_id),
    KEY idx_viewed   (viewed_at),
    CONSTRAINT fk_mv_material FOREIGN KEY (material_id)    REFERENCES materials(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_mv_user     FOREIGN KEY (viewer_user_id) REFERENCES users(id)     ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- SEED roles (gerarchia 0..4)
-- =====================================================================
INSERT INTO roles (level, slug, name, description) VALUES
    (0, 'visualizzatore', 'Visualizzatore', 'Solo lettura lista materiali, no contatto'),
    (1, 'utente',         'Utente',         'Cerca, vede schede, invia richieste contatto'),
    (2, 'gestore',        'Gestore',        'Pubblica/modifica materiali della propria azienda'),
    (3, 'admin',          'Admin',          'Moderazione contenuti, verifica aziende, segnalazioni'),
    (4, 'super_admin',    'Super Admin',    'Gestione utenti, ruoli, sistema, audit, GDPR');

-- =====================================================================
-- FINE schema
-- =====================================================================
