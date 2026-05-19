<?php
$content = (function() use ($channel, $user_id) { ob_start(); ?>
<section class="auth-card auth-card-wide" aria-labelledby="rs-title">
    <h1 id="rs-title">Registrazione ricevuta</h1>

    <?php if ($channel === 'direct'): ?>
        <p class="lead">
            Account creato con successo<?php if ($user_id): ?> (ID utente: <code><?= e((string) $user_id) ?></code>)<?php endif; ?>.
        </p>
        <div class="legal-disclaimer">
            <p><strong>Prossimo step:</strong> un moderatore verifica manualmente l'azienda entro <strong>24 ore</strong>.
            Riceverai conferma al termine. Da quel momento potrai accedere e pubblicare materiali.</p>
        </div>
    <?php else: ?>
        <p class="lead">La tua richiesta di registrazione è stata <strong>messa in coda</strong>.</p>
        <div class="legal-disclaimer">
            <p><strong>Cosa succede ora:</strong></p>
            <ul>
                <li>I tuoi dati sono salvati in modo sicuro (cifrati AES-256-GCM, password hashed bcrypt).</li>
                <li>Il sistema sincronizzerà automaticamente l'account appena il database sarà disponibile (di norma entro pochi minuti).</li>
                <li>Un moderatore verificherà poi manualmente l'azienda entro 24 ore.</li>
                <li>Riceverai conferma via email all'attivazione.</li>
            </ul>
            <p><small>Non serve ripetere la registrazione. La tua richiesta è già registrata.</small></p>
        </div>
    <?php endif; ?>

    <div class="actions">
        <a href="/login" class="btn btn-primary">Vai al login</a>
        <a href="/" class="btn btn-secondary">Torna alla home</a>
    </div>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
