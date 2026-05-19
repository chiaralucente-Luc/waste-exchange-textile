<?php
$title = 'Servizio non disponibile';
$content = (function() use ($message) { ob_start(); ?>
<section class="error-page" aria-labelledby="err-title">
    <h1 id="err-title">503 — Servizio temporaneamente non disponibile</h1>
    <p><?= e((string) ($message ?? 'Il servizio è temporaneamente non disponibile. Riprova fra qualche minuto.')) ?></p>
    <p>Se il problema persiste, contatta il supporto tecnico.</p>
    <p><a href="/" class="btn btn-primary">Torna alla home</a></p>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
