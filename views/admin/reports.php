<?php
$content = (function() use ($items) { ob_start(); ?>
<section aria-labelledby="rep-title">
    <h1 id="rep-title">Segnalazioni aperte (<?= e((string) count($items)) ?>)</h1>

    <?php if (empty($items)): ?>
        <p>Nessuna segnalazione aperta.</p>
    <?php else: ?>
        <ul class="reports-list">
            <?php foreach ($items as $r): ?>
                <li class="report-item">
                    <h3>
                        <a href="/materiali/<?= e((string) $r['material_id']) ?>" target="_blank" rel="noopener">
                            <?= e((string) $r['material_titolo']) ?>
                        </a>
                    </h3>
                    <p>Motivo: <span class="tag"><?= e((string) $r['motivo']) ?></span>
                       · Stato: <?= e((string) $r['status']) ?>
                       · <time datetime="<?= e((string) $r['created_at']) ?>"><?= e((string) $r['created_at']) ?></time></p>
                    <?php if (!empty($r['note'])): ?>
                        <blockquote><?= nl2br(e((string) $r['note'])) ?></blockquote>
                    <?php endif; ?>
                    <div class="report-actions">
                        <form method="post" action="/admin/segnalazioni/<?= e((string) $r['id']) ?>/chiudi" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="decisione" value="confermata">
                            <button type="submit" class="btn btn-danger">Conferma segnalazione</button>
                        </form>
                        <form method="post" action="/admin/segnalazioni/<?= e((string) $r['id']) ?>/chiudi" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="decisione" value="respinta">
                            <button type="submit" class="btn btn-secondary">Respingi</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
