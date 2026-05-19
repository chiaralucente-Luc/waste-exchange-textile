<?php
$title = 'Pagina non trovata';
$content = (function() { ob_start(); ?>
<section class="error-page" aria-labelledby="err-title">
    <h1 id="err-title">404 — Pagina non trovata</h1>
    <p>La risorsa richiesta non esiste o è stata rimossa.</p>
    <p><a href="/" class="btn btn-primary">Torna alla home</a></p>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
