<?php
$content = (function() use ($note) { ob_start(); ?>
<section aria-labelledby="ie-title">
    <h1 id="ie-title">Import materiali da Excel</h1>
    <p><?= e((string) $note) ?></p>
    <p>Schema atteso colonne: <code>A=titolo, B=categoria, C=quantita_kg, D=descrizione, E=area</code></p>
    <p><a href="/gestore/materiali/nuovo" class="btn btn-primary">Inserisci manualmente</a></p>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
