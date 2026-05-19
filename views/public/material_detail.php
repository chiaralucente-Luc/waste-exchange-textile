<?php
$content = (function() use ($material, $photos, $can_contact, $auth) { ob_start(); ?>
<article aria-labelledby="md-title">
    <h1 id="md-title"><?= e((string) $material['titolo']) ?></h1>

    <div class="material-detail">
        <?php if (!empty($photos)): ?>
            <div class="gallery">
                <?php foreach ($photos as $p): ?>
                    <img src="/uploads/<?= e(ltrim((string) $p['path'], '/')) ?>" alt=""
                         width="<?= e((string) ($p['width'] ?? 400)) ?>"
                         height="<?= e((string) ($p['height'] ?? 300)) ?>"
                         loading="lazy" decoding="async">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <dl class="props">
            <dt>Categoria</dt> <dd><?= e(ucfirst((string) $material['categoria'])) ?></dd>
            <dt>Quantità</dt>  <dd><?= e((string) $material['quantita_kg']) ?> <?= e((string) $material['unita']) ?></dd>
            <dt>Area</dt>      <dd><?= e(ucfirst((string) $material['area'])) ?></dd>
            <?php if (!empty($material['colore'])): ?>       <dt>Colore</dt>       <dd><?= e((string) $material['colore']) ?></dd> <?php endif; ?>
            <?php if (!empty($material['composizione'])): ?> <dt>Composizione</dt> <dd><?= e((string) $material['composizione']) ?></dd> <?php endif; ?>
            <dt>Azienda</dt>   <dd><?= e((string) $material['ragione_sociale']) ?> <span class="tag">verificata</span></dd>
            <dt>Pubblicato</dt><dd><time datetime="<?= e((string) $material['approved_at']) ?>"><?= e((string) $material['approved_at']) ?></time></dd>
        </dl>

        <?php if (!empty($material['descrizione'])): ?>
            <section aria-labelledby="desc-title">
                <h2 id="desc-title">Descrizione</h2>
                <div class="description"><?= nl2br(e((string) $material['descrizione'])) ?></div>
            </section>
        <?php endif; ?>

        <section aria-labelledby="action-title">
            <h2 id="action-title">Azioni</h2>
            <?php if (!empty($auth['check']) && $can_contact): ?>
                <form method="post" action="/materiali/<?= e((string) $material['id']) ?>/contatto" class="contact-form">
                    <?= csrf_field() ?>
                    <label for="messaggio">Messaggio (opzionale, max 500 caratteri)</label>
                    <textarea id="messaggio" name="messaggio" maxlength="500" rows="3"></textarea>
                    <button type="submit" class="btn btn-primary">Richiedi contatto</button>
                </form>
            <?php elseif (empty($auth['check'])): ?>
                <p><a href="/login" class="btn btn-primary">Accedi per richiedere contatto</a></p>
            <?php else: ?>
                <p><em>Materiale della tua azienda.</em></p>
            <?php endif; ?>

            <?php if (!empty($auth['check'])): ?>
                <details class="report-block">
                    <summary>Segnala questo materiale</summary>
                    <form method="post" action="/materiali/<?= e((string) $material['id']) ?>/segnala">
                        <?= csrf_field() ?>
                        <label for="motivo">Motivo</label>
                        <select id="motivo" name="motivo" required>
                            <option value="pericoloso">Materiale pericoloso</option>
                            <option value="spam">Spam</option>
                            <option value="frode">Frode</option>
                            <option value="informazioni_errate">Informazioni errate</option>
                            <option value="altro">Altro</option>
                        </select>
                        <label for="note">Note</label>
                        <textarea id="note" name="note" maxlength="1000" rows="2"></textarea>
                        <button type="submit" class="btn btn-secondary">Invia segnalazione</button>
                    </form>
                </details>
            <?php endif; ?>
        </section>
    </div>
</article>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
