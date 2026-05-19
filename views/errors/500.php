<?php
$title = 'Errore del server';
$content = (function() use ($message) { ob_start(); ?>
<section class="error-page" aria-labelledby="err-title">
    <h1 id="err-title">500 — Errore del server</h1>
    <p>Si è verificato un errore. Il team è stato notificato.</p>
    <?php if (!empty($message)): ?>
        <p><small><?= e((string) $message) ?></small></p>
    <?php endif; ?>
    <p><a href="/" class="btn btn-primary">Torna alla home</a></p>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
