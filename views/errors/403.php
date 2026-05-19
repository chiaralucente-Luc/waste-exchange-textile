<?php
$title = 'Accesso negato';
$content = (function() { ob_start(); ?>
<section class="error-page" aria-labelledby="err-title">
    <h1 id="err-title">403 — Accesso negato</h1>
    <p>Non hai i permessi per accedere a questa risorsa.</p>
    <p><a href="/" class="btn btn-primary">Torna alla home</a></p>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
