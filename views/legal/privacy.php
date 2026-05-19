<?php
$content = (function() use ($version, $last_updated, $app_url) { ob_start(); ?>
<article class="legal-page" aria-labelledby="pp-title">
    <h1 id="pp-title">Privacy Policy</h1>
    <p><small>Versione <?= e($version) ?> — Ultimo aggiornamento: <?= e($last_updated) ?> — Conforme al Regolamento UE 2016/679 (GDPR)</small></p>

    <h2>1. Titolare del trattamento</h2>
    <p>Il Titolare del trattamento dei dati personali è il soggetto giuridico che opera la Piattaforma "Waste Exchange Textile", accessibile su <code><?= e($app_url) ?></code>.</p>
    <p>Email di contatto per questioni privacy: <a href="mailto:privacy@wasteexchangetextile.it">privacy@wasteexchangetextile.it</a></p>
    <p>Designato per la Protezione dei Dati (DPO): non nominato in quanto non obbligatorio ai sensi dell'art. 37 GDPR; per qualsiasi questione relativa al trattamento contattare il Titolare.</p>

    <h2>2. Tipologie di dati trattati</h2>
    <p>La Piattaforma tratta i seguenti dati personali, conferiti volontariamente dall'utente in fase di registrazione e utilizzo:</p>
    <h3>2.1 Dati di account</h3>
    <ul>
        <li>Email aziendale (cifrata con AES-256-GCM, conservata in forma sia cifrata sia tramite hash deterministico SHA-256 per lookup)</li>
        <li>Password (memorizzata esclusivamente come hash bcrypt, cost 12 — la password in chiaro non è mai conservata)</li>
        <li>Numero di telefono aziendale (cifrato AES-256-GCM, facoltativo)</li>
        <li>Nome e cognome del referente (facoltativi)</li>
    </ul>
    <h3>2.2 Dati aziendali</h3>
    <ul>
        <li>Ragione sociale, Partita IVA (Partita IVA conservata anche come hash per evitare duplicati)</li>
        <li>Indirizzo, città, CAP, area geografica</li>
        <li>Settore di attività, sito web, descrizione</li>
    </ul>
    <h3>2.3 Dati di utilizzo</h3>
    <ul>
        <li>Materiali pubblicati, richieste di contatto inviate e ricevute</li>
        <li>Indirizzo IP (memorizzato esclusivamente in forma anonimizzata tramite HMAC-SHA256 con chiave segreta)</li>
        <li>User-Agent (in forma hash 12 caratteri, non identificativo)</li>
        <li>Timestamp di registrazione, login, modifiche</li>
        <li>Log di audit delle azioni con rilevanza GDPR/sicurezza</li>
    </ul>
    <p><strong>Categorie particolari (art. 9 GDPR):</strong> la Piattaforma <strong>non</strong> tratta dati appartenenti a categorie particolari (salute, opinioni politiche, ecc.).</p>

    <h2>3. Finalità del trattamento</h2>
    <table>
        <thead><tr><th>Finalità</th><th>Base giuridica (art. 6 GDPR)</th></tr></thead>
        <tbody>
            <tr><td>Erogazione del servizio (registrazione, pubblicazione, contatto)</td><td>Esecuzione del contratto — art. 6(1)(b)</td></tr>
            <tr><td>Adempimenti fiscali, amministrativi, contabili</td><td>Obbligo legale — art. 6(1)(c)</td></tr>
            <tr><td>Sicurezza informatica, prevenzione abusi, logging</td><td>Legittimo interesse — art. 6(1)(f)</td></tr>
            <tr><td>Comunicazioni di servizio (verifica account, notifiche moderazione)</td><td>Esecuzione del contratto — art. 6(1)(b)</td></tr>
            <tr><td>Risposta a richieste, reclami, controversie</td><td>Legittimo interesse / obbligo legale</td></tr>
        </tbody>
    </table>
    <p>La Piattaforma <strong>non</strong> svolge profilazione automatizzata, marketing diretto o trattamento basato su decisioni esclusivamente automatizzate ai sensi dell'art. 22 GDPR.</p>

    <h2>4. Modalità del trattamento e misure di sicurezza</h2>
    <p>I dati sono trattati con strumenti elettronici, adottando misure tecniche e organizzative adeguate:</p>
    <ul>
        <li><strong>Cifratura at-rest</strong> dei dati identificativi sensibili (email, telefono, messaggi) tramite <strong>AES-256-GCM</strong></li>
        <li><strong>Hashing irreversibile</strong> delle password con <strong>bcrypt</strong> (cost factor 12)</li>
        <li><strong>Trasporto cifrato TLS 1.2+</strong> obbligatorio (HSTS preload)</li>
        <li>Protezione contro injection SQL (prepared statements PDO con bind tipizzato)</li>
        <li>Protezione CSRF su tutte le richieste che modificano stato</li>
        <li>Rate limiting su login, registrazione, password reset, richieste contatto</li>
        <li>Blocco temporaneo dell'account dopo 5 tentativi di login falliti</li>
        <li>Sessioni con cookie <code>Secure</code>, <code>HttpOnly</code>, <code>SameSite=Strict</code> e fingerprint anti-hijack</li>
        <li>Headers di sicurezza (CSP strict, X-Frame-Options DENY, Referrer-Policy, Permissions-Policy)</li>
        <li>Logging strutturato con redazione automatica delle chiavi sensibili</li>
        <li>Accesso ai dati riservato a personale autorizzato del Titolare</li>
    </ul>

    <h2>5. Conservazione dei dati</h2>
    <table>
        <thead><tr><th>Categoria</th><th>Periodo</th></tr></thead>
        <tbody>
            <tr><td>Dati account attivo</td><td>Per tutta la durata del rapporto contrattuale</td></tr>
            <tr><td>Dati post-cancellazione (oblio)</td><td>Anonimizzati immediatamente; aggregati statistici conservati</td></tr>
            <tr><td>Log applicativi (app.log)</td><td>30 giorni</td></tr>
            <tr><td>Log di sicurezza (security.log)</td><td>90 giorni</td></tr>
            <tr><td>Audit log GDPR (audit.log)</td><td>730 giorni (24 mesi) — necessario per art. 17 §3 GDPR</td></tr>
            <tr><td>Dati per obblighi fiscali/contabili</td><td>10 anni (art. 2220 c.c.)</td></tr>
        </tbody>
    </table>

    <h2>6. Destinatari e responsabili del trattamento</h2>
    <p>I dati possono essere comunicati a:</p>
    <ul>
        <li>Personale autorizzato del Titolare, vincolato da obbligo di riservatezza;</li>
        <li>Fornitore di hosting (sub-processor): <strong>StackCP / 20i</strong> — datacenter UE — vincolato da DPA (Data Processing Agreement);</li>
        <li>Fornitore SMTP per invio email (quando configurato) — sub-processor UE;</li>
        <li>Autorità giudiziarie o di pubblica sicurezza, su loro richiesta motivata e in forza di disposizione di legge.</li>
    </ul>
    <p>I dati <strong>non</strong> sono ceduti, venduti o messi a disposizione di terzi per finalità di marketing o profilazione.</p>

    <h2>7. Trasferimento extra-UE</h2>
    <p>I dati sono trattati e conservati <strong>all'interno dell'Unione Europea</strong>. Nessun trasferimento sistematico verso paesi terzi è previsto. Eventuali eccezioni saranno soggette a garanzie adeguate ai sensi degli artt. 44-49 GDPR.</p>

    <h2>8. Diritti dell'interessato</h2>
    <p>In qualità di interessato, hai il diritto di:</p>
    <ul>
        <li><strong>Accesso</strong> (art. 15): ottenere conferma del trattamento e copia dei dati;</li>
        <li><strong>Rettifica</strong> (art. 16): correggere dati inesatti o integrare dati incompleti;</li>
        <li><strong>Cancellazione / oblio</strong> (art. 17): ottenere la cancellazione anonimizzata dei dati;</li>
        <li><strong>Limitazione</strong> (art. 18): chiedere la limitazione del trattamento;</li>
        <li><strong>Portabilità</strong> (art. 20): ricevere i dati in formato strutturato (JSON);</li>
        <li><strong>Opposizione</strong> (art. 21): opporti al trattamento basato su legittimo interesse;</li>
        <li><strong>Reclamo</strong> presso il <strong>Garante per la Protezione dei Dati Personali</strong> (<a href="https://www.garanteprivacy.it" target="_blank" rel="noopener">www.garanteprivacy.it</a>).</li>
    </ul>
    <p>Esercizio dei diritti: utilizza le funzioni in "<strong>Account → Esporta i miei dati / Cancella account</strong>", oppure scrivi a <a href="mailto:privacy@wasteexchangetextile.it">privacy@wasteexchangetextile.it</a>. Risposta entro 30 giorni (estendibili a 60 in caso di richieste complesse).</p>

    <h2>9. Cookie</h2>
    <p>Vedi la <a href="/cookie">Cookie Policy</a> dedicata.</p>

    <h2>10. Modifiche alla Privacy Policy</h2>
    <p>Il Titolare può modificare la presente policy. Le modifiche sostanziali saranno notificate via email e/o pubblicate sulla Piattaforma. La versione corrente è sempre disponibile su <code><?= e($app_url) ?>/privacy</code>.</p>

    <p><a href="/registrazione" class="btn btn-primary">Torna alla registrazione</a></p>
</article>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
