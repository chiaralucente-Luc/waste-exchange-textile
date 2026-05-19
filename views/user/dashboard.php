<?php
$content = (function() use ($sent, $my_materials, $is_manager) { ob_start(); ?>
<section aria-labelledby="dash-title">
    <h1 id="dash-title">Dashboard</h1>

    <div class="dash-grid">
        <section aria-labelledby="sent-title">
            <h2 id="sent-title">Richieste contatto inviate</h2>
            <?php if (empty($sent)): ?>
                <p>Nessuna richiesta inviata.</p>
            <?php else: ?>
                <table>
                    <caption class="visually-hidden">Richieste contatto</caption>
                    <thead>
                        <tr><th scope="col">Materiale</th><th scope="col">Azienda</th><th scope="col">Stato</th><th scope="col">Data</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sent as $r): ?>
                            <tr>
                                <td><a href="/materiali/<?= e((string) $r['material_id']) ?>"><?= e((string) $r['material_titolo']) ?></a></td>
                                <td><?= e((string) $r['target_ragione_sociale']) ?></td>
                                <td><span class="tag"><?= e((string) $r['status']) ?></span></td>
                                <td><time datetime="<?= e((string) $r['created_at']) ?>"><?= e(substr((string) $r['created_at'], 0, 10)) ?></time></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <?php if ($is_manager): ?>
        <section aria-labelledby="my-mat-title">
            <h2 id="my-mat-title">I miei materiali</h2>
            <p><a href="/gestore/materiali" class="btn btn-primary">Gestisci materiali</a> <a href="/gestore/materiali/nuovo" class="btn btn-secondary">Nuovo</a></p>
            <?php if (!empty($my_materials)): ?>
                <ul>
                    <?php foreach (array_slice($my_materials, 0, 5) as $m): ?>
                        <li><?= e((string) $m['titolo']) ?> — <span class="tag"><?= e((string) ($m['publication_status'] ?? 'n/a')) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <section aria-labelledby="acc-title">
            <h2 id="acc-title">Account</h2>
            <p><a href="/account">Gestione account, GDPR</a></p>
        </section>
    </div>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
