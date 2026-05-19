<?php
$content = (function() use ($version, $last_updated) { ob_start(); ?>
<article class="legal-page" aria-labelledby="ck-title">
    <h1 id="ck-title">Cookie Policy</h1>
    <p><small>Versione <?= e($version) ?> — Ultimo aggiornamento: <?= e($last_updated) ?></small></p>

    <h2>1. Cosa sono i cookie</h2>
    <p>I cookie sono piccoli file di testo che i siti visitati inviano al browser dell'utente e che vengono memorizzati per essere ritrasmessi al sito alla visita successiva. Questa Cookie Policy descrive i cookie utilizzati dalla Piattaforma.</p>

    <h2>2. Cookie utilizzati (MVP)</h2>
    <p>La Piattaforma utilizza <strong>esclusivamente cookie tecnici / strettamente necessari</strong>, esenti dall'obbligo di consenso ai sensi dell'art. 122 D.Lgs. 196/2003 e Linee Guida del Garante Privacy 10 giugno 2021.</p>

    <table>
        <thead>
            <tr><th>Nome</th><th>Finalità</th><th>Durata</th><th>Tipologia</th></tr>
        </thead>
        <tbody>
            <tr>
                <td><code>WET_SID</code></td>
                <td>Identificativo di sessione PHP necessario per autenticazione e mantenimento dello stato applicativo</td>
                <td>Sessione (alla chiusura del browser)</td>
                <td>Tecnico — strettamente necessario</td>
            </tr>
        </tbody>
    </table>
    <p>Il cookie di sessione è configurato con i flag <code>Secure</code>, <code>HttpOnly</code> e <code>SameSite=Strict</code> per massimizzare la sicurezza.</p>

    <h2>3. Cookie di terze parti</h2>
    <p>La Piattaforma <strong>non utilizza</strong> cookie di terze parti, cookie di profilazione, cookie analitici, cookie pubblicitari o pixel di tracciamento (Google Analytics, Facebook Pixel, ecc.).</p>

    <h2>4. Token CSRF</h2>
    <p>Per la protezione contro attacchi Cross-Site Request Forgery (CSRF), la Piattaforma genera token associati alla sessione. Tali token <strong>non sono persistiti come cookie autonomi</strong>: risiedono nei dati di sessione lato server e vengono inseriti dinamicamente nei form. Non hanno funzione di tracciamento.</p>

    <h2>5. Gestione dei cookie</h2>
    <p>Trattandosi esclusivamente di cookie tecnici, non è prevista una richiesta di consenso. Tuttavia l'utente può disabilitare i cookie dalle impostazioni del proprio browser. Si avvisa che la disabilitazione del cookie di sessione <strong>renderà impossibile l'accesso all'area autenticata</strong> della Piattaforma.</p>

    <h2>6. Cookie futuri</h2>
    <p>Qualora in futuro la Piattaforma introducesse cookie non strettamente necessari (analitici, funzionali avanzati, marketing), verrà implementato un meccanismo di consenso preventivo (banner cookie) conforme al GDPR e alle Linee Guida del Garante. Nessun cookie non necessario verrà installato prima dell'esplicita prestazione del consenso.</p>

    <h2>7. Riferimenti normativi</h2>
    <ul>
        <li>Regolamento UE 2016/679 (GDPR)</li>
        <li>D.Lgs. 196/2003 (Codice Privacy) come modificato dal D.Lgs. 101/2018</li>
        <li>Direttiva ePrivacy 2002/58/CE</li>
        <li>Linee Guida Garante Privacy 10 giugno 2021 [doc. web n. 9677876]</li>
    </ul>

    <p><a href="/" class="btn btn-primary">Torna alla home</a></p>
</article>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
