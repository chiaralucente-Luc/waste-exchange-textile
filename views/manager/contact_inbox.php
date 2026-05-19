<?php
$content = (function() use ($rows) { ob_start(); ?>
<section aria-labelledby="ci-title">
    <h1 id="ci-title">Richieste di contatto ricevute</h1>
    <?php if (empty($rows)): ?>
        <p>Nessuna richiesta ricevuta.</p>
    <?php else: ?>
        <ul class="inbox-list">
            <?php foreach ($rows as $r): ?>
                <li class="inbox-item">
                    <h3><?= e((string) $r['material_titolo']) ?></h3>
                    <p>Da: <strong><?= e((string) $r['requester_ragione_sociale']) ?></strong> ·
                       Stato: <span class="tag"><?= e((string) $r['status']) ?></span> ·
                       <time datetime="<?= e((string) $r['created_at']) ?>"><?= e((string) $r['created_at']) ?></time></p>
                    <?php if ($r['status'] !== 'risposta_ricevuta' && $r['status'] !== 'chiusa'): ?>
                        <details>
                            <summary>Rispondi</summary>
                            <form method="post" action="/gestore/richieste/<?= e((string) $r['id']) ?>/rispondi">
                                <?= csrf_field() ?>
                                <label for="r-<?= e((string) $r['id']) ?>">Messaggio</label>
                                <textarea id="r-<?= e((string) $r['id']) ?>" name="risposta" required maxlength="1500" rows="4"></textarea>
                                <button type="submit" class="btn btn-primary">Invia risposta</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
