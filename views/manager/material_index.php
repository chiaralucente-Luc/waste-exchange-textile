<?php
$content = (function() use ($items) { ob_start(); ?>
<section aria-labelledby="mi-title">
    <h1 id="mi-title">Materiali della tua azienda</h1>
    <p><a href="/gestore/materiali/nuovo" class="btn btn-primary">+ Nuovo materiale</a>
       <a href="/gestore/import-excel" class="btn btn-secondary">Import Excel</a>
       <a href="/gestore/azienda" class="link">Profilo azienda</a>
       <a href="/gestore/richieste" class="link">Richieste ricevute</a></p>

    <?php if (empty($items)): ?>
        <p>Nessun materiale ancora pubblicato.</p>
    <?php else: ?>
        <table>
            <caption class="visually-hidden">Elenco materiali</caption>
            <thead>
                <tr><th scope="col">Titolo</th><th scope="col">Categoria</th><th scope="col">Quantità</th>
                <th scope="col">Stato</th><th scope="col">Vista</th><th scope="col">Contatti</th><th scope="col">Azioni</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $m): ?>
                    <tr>
                        <td><?= e((string) $m['titolo']) ?></td>
                        <td><?= e(ucfirst((string) $m['categoria'])) ?></td>
                        <td><?= e((string) $m['quantita_kg']) ?> <?= e((string) $m['unita']) ?></td>
                        <td><span class="tag"><?= e((string) ($m['publication_status'] ?? 'n/a')) ?></span></td>
                        <td><?= e((string) ($m['views_count'] ?? 0)) ?></td>
                        <td><?= e((string) ($m['contacts_count'] ?? 0)) ?></td>
                        <td>
                            <a href="/gestore/materiali/<?= e((string) $m['id']) ?>/modifica">Modifica</a>
                            <form method="post" action="/gestore/materiali/<?= e((string) $m['id']) ?>/elimina"
                                  style="display:inline" onsubmit="return confirm('Eliminare il materiale?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="link-button">Elimina</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
