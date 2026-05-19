<?php
$content = (function() use ($items) { ob_start(); ?>
<section aria-labelledby="mod-title">
    <h1 id="mod-title">Coda moderazione (<?= e((string) count($items)) ?>)</h1>
    <p><a href="/admin/aziende">Verifica aziende</a> · <a href="/admin/segnalazioni">Segnalazioni</a></p>

    <?php if (empty($items)): ?>
        <p>Nessuna pubblicazione in attesa.</p>
    <?php else: ?>
        <ul class="mod-list">
            <?php foreach ($items as $p): ?>
                <li class="mod-item">
                    <h3><?= e((string) $p['titolo']) ?></h3>
                    <p>Categoria: <span class="tag"><?= e((string) $p['categoria']) ?></span>
                       · Area: <span class="tag"><?= e((string) $p['area']) ?></span>
                       · Quantità: <?= e((string) $p['quantita_kg']) ?>
                       · Azienda: <strong><?= e((string) $p['ragione_sociale']) ?></strong></p>
                    <p>Inviata: <time datetime="<?= e((string) $p['submitted_at']) ?>"><?= e((string) $p['submitted_at']) ?></time></p>

                    <div class="mod-actions">
                        <form method="post" action="/admin/moderazione/<?= e((string) $p['id']) ?>/approva" style="display:inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-primary">Approva</button>
                        </form>
                        <form method="post" action="/admin/moderazione/<?= e((string) $p['id']) ?>/sospendi" style="display:inline" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="text" name="motivo" placeholder="Motivo sospensione (min 3 char)" maxlength="500" required>
                            <button type="submit" class="btn btn-secondary">Sospendi</button>
                        </form>
                        <form method="post" action="/admin/moderazione/<?= e((string) $p['id']) ?>/rimuovi" style="display:inline" class="inline-form"
                              onsubmit="return confirm('Rimozione permanente. Continuare?')">
                            <?= csrf_field() ?>
                            <input type="text" name="motivo" placeholder="Motivo rimozione" maxlength="500" required>
                            <button type="submit" class="btn btn-danger">Rimuovi</button>
                        </form>
                        <a href="/materiali/<?= e((string) $p['material_id']) ?>" target="_blank" rel="noopener">Anteprima</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
