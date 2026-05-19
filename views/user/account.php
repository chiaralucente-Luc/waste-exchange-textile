<?php
$content = (function() use ($account) { ob_start(); ?>
<section class="auth-card auth-card-wide" aria-labelledby="acc-title">
    <h1 id="acc-title">Il mio account</h1>

    <?php if ($account['source'] === 'pending'): ?>
        <div class="legal-disclaimer" role="status">
            <small>Account in attesa di verifica da parte di un moderatore. I dati sono salvati in modo sicuro (cifrati AES-256-GCM). L'attivazione completa entro 24h.</small>
        </div>
    <?php elseif ($account['source'] === 'unknown'): ?>
        <div class="legal-disclaimer" role="status">
            <small>Dati account non disponibili in questa sessione. Effettua di nuovo l'accesso.</small>
        </div>
    <?php endif; ?>

    <section aria-labelledby="info-title">
        <h2 id="info-title">Informazioni account</h2>
        <dl class="props">
            <dt>Ragione sociale</dt> <dd><?= e((string) $account['ragione_sociale']) ?></dd>
            <dt>Partita IVA</dt>     <dd><?= e((string) $account['partita_iva']) ?></dd>
            <dt>Email</dt>           <dd><?= e((string) $account['email']) ?></dd>
            <?php if (!empty($account['telefono'])): ?>
                <dt>Telefono</dt>    <dd><?= e((string) $account['telefono']) ?></dd>
            <?php endif; ?>
            <dt>Area</dt>            <dd><?= e(ucfirst((string) $account['area'])) ?></dd>
            <dt>Ruolo</dt>           <dd><?= e((string) $account['role_label']) ?> (L<?= e((string) $account['role_level']) ?>)</dd>
            <dt>Stato account</dt>   <dd><span class="tag"><?= e((string) $account['status']) ?></span></dd>
            <?php if ($account['source'] === 'db'): ?>
                <dt>Iscritto dal</dt>     <dd><?= e((string) $account['created_at']) ?></dd>
                <dt>Ultimo accesso</dt>   <dd><?= e((string) $account['last_login_at']) ?></dd>
            <?php endif; ?>
        </dl>
    </section>

    <section aria-labelledby="gdpr-export-title">
        <h2 id="gdpr-export-title">Scarica i miei dati</h2>
        <p>Esercita il diritto di accesso e portabilità (GDPR art. 15 e 20). Riceverai un file JSON con tutti i dati personali, le aziende, i materiali e le richieste di contatto associate al tuo account.</p>
        <form method="post" action="/account/export">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary">Scarica file dati (JSON)</button>
        </form>
    </section>

    <section aria-labelledby="gdpr-erase-title" class="danger-zone">
        <h2 id="gdpr-erase-title">Elimina account (diritto all'oblio)</h2>
        <p><strong>Attenzione: azione irreversibile.</strong> I dati personali saranno anonimizzati ai sensi dell'art. 17 GDPR.
        Conserveremo solo log pseudonimi necessari per obblighi legali (730 giorni).</p>
        <ul>
            <li>Ragione sociale, P.IVA, email, telefono → rimossi/anonimizzati</li>
            <li>Materiali pubblicati → soft-delete</li>
            <li>Richieste contatto → anonimizzate</li>
            <li>Audit log → marcati "ERASED"</li>
        </ul>

        <form method="post" action="/account/oblio"
              onsubmit="return confirm('PRIMA conferma: vuoi davvero eliminare il tuo account? L\'azione e\' irreversibile.') &amp;&amp; confirm('SECONDA conferma: tutti i dati saranno cancellati o anonimizzati. Procedere?');">
            <?= csrf_field() ?>

            <?php if ($account['source'] === 'db'): ?>
                <div class="field">
                    <label for="erase-password">Conferma con la tua password</label>
                    <input type="password" id="erase-password" name="password" required minlength="1"
                           autocomplete="current-password" aria-required="true">
                </div>
            <?php endif; ?>

            <div class="field field-checkbox">
                <input type="checkbox" id="erase-conferma" name="conferma" value="1" required aria-required="true">
                <label for="erase-conferma">
                    Ho letto e accetto. <strong>L'azione è definitiva</strong>. Confermo la cancellazione dei miei dati.
                </label>
            </div>

            <button type="submit" class="btn btn-danger">Elimina il mio account</button>
        </form>
    </section>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
