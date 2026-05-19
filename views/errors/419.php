<?php
$title = 'Token scaduto';
$content = (function() { ob_start(); ?>
<section class="error-page" aria-labelledby="err-title">
    <h1 id="err-title">419 — Token CSRF scaduto</h1>
    <p>La sessione è scaduta. Torna indietro e riprova.</p>
    <p><a href="/" class="btn btn-primary">Torna alla home</a></p>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
