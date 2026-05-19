<?php
$content = (function () use ($seller) { ob_start();
$errors = $_SESSION['_field_errors'] ?? [];
unset($_SESSION['_field_errors']);
$err = static function(string $f) use ($errors): string { return $errors[$f] ?? ''; };
$cls = static function(string $f) use ($errors): string { return isset($errors[$f]) ? ' has-error' : ''; };
?>
<section class="auth-card auth-card-wide" aria-labelledby="qm-title">
    <h1 id="qm-title">+ Pubblica un nuovo Scarto</h1>
    <p class="lead">Inserisci il materiale tessile disponibile. Verrà reso visibile alle aziende del distretto.</p>

    <!-- Dati venditore auto-rilevati (read-only) -->
    <section class="seller-prefill" aria-labelledby="seller-prefill-title">
        <h2 id="seller-prefill-title" class="seller-prefill__title">Pubblichi come</h2>
        <dl class="seller-prefill__list">
            <dt>Azienda</dt>
            <dd><strong><?= e((string) ($seller['ragione_sociale'] ?? '—')) ?></strong></dd>
            <?php if (!empty($seller['email'])): ?>
                <dt>Email</dt>
                <dd><?= e((string) $seller['email']) ?></dd>
            <?php endif; ?>
            <?php if (!empty($seller['telefono'])): ?>
                <dt>Telefono</dt>
                <dd><?= e((string) $seller['telefono']) ?></dd>
            <?php endif; ?>
            <?php if (!empty($seller['comune']) || !empty($seller['provincia'])): ?>
                <dt>Località</dt>
                <dd><?= e(trim((string) ($seller['comune'] ?? '') . ' (' . ($seller['provincia'] ?? '') . ')', ' ()')) ?></dd>
            <?php endif; ?>
        </dl>
        <small>Dati automatici dal tuo account. Modificabili dal <a href="/gestore/azienda">profilo aziendale</a>.</small>
    </section>

    <form method="post" action="/pubblica" class="form-stack" novalidate>
        <?= csrf_field() ?>

        <div class="field<?= $cls('titolo') ?>">
            <label for="titolo">Nome del materiale <span aria-hidden="true">*</span></label>
            <input type="text" id="titolo" name="titolo" required maxlength="200"
                   value="<?= old('titolo') ?>"
                   placeholder="Es. Ritagli denim selvedge"
                   <?= $err('titolo') ? 'aria-invalid="true" aria-describedby="err-titolo"' : '' ?>>
            <?php if ($err('titolo')): ?>
                <small id="err-titolo" class="field-error" role="alert"><?= e($err('titolo')) ?></small>
            <?php endif; ?>
        </div>

        <div class="grid-2">
            <div class="field<?= $cls('categoria') ?>">
                <label for="categoria">Categoria <span aria-hidden="true">*</span></label>
                <select id="categoria" name="categoria" required>
                    <option value="">— Seleziona —</option>
                    <?php foreach (['ritagli','filati','tessuti','denim','surplus','altro'] as $c):
                        $sel = (old('categoria') === $c) ? 'selected' : ''; ?>
                        <option value="<?= e($c) ?>" <?= $sel ?>><?= e(ucfirst($c)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($err('categoria')): ?>
                    <small class="field-error" role="alert"><?= e($err('categoria')) ?></small>
                <?php endif; ?>
            </div>
            <div class="field<?= $cls('prezzo') ?>">
                <label for="prezzo">Prezzo richiesto (€)</label>
                <input type="number" id="prezzo" name="prezzo"
                       step="1" min="0" max="1000000"
                       value="<?= old('prezzo') ?>" placeholder="Es. 250">
                <small>Lascia vuoto per "trattabile".</small>
            </div>
        </div>

        <div class="grid-2">
            <div class="field<?= $cls('quantita_kg') ?>">
                <label for="quantita_kg">Quantità <span aria-hidden="true">*</span></label>
                <input type="number" id="quantita_kg" name="quantita_kg" step="0.01" min="0.01" max="100000"
                       required value="<?= old('quantita_kg') ?>" placeholder="Es. 250">
                <?php if ($err('quantita_kg')): ?>
                    <small class="field-error" role="alert"><?= e($err('quantita_kg')) ?></small>
                <?php endif; ?>
            </div>
            <div class="field">
                <label for="unita">Unità</label>
                <select id="unita" name="unita">
                    <?php foreach (['kg','tonnellate','metri','pezzi','bobine'] as $u):
                        $sel = ((old('unita') ?: 'kg') === $u) ? 'selected' : ''; ?>
                        <option value="<?= e($u) ?>" <?= $sel ?>><?= e($u) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="field<?= $cls('composizione') ?>">
            <label for="composizione">Composizione</label>
            <input type="text" id="composizione" name="composizione" maxlength="200"
                   value="<?= old('composizione') ?>" placeholder="Es. 100% cotone organico GOTS">
        </div>

        <div class="field<?= $cls('colore') ?>">
            <label for="colore">Colore</label>
            <input type="text" id="colore" name="colore" maxlength="50"
                   value="<?= old('colore') ?>" placeholder="Es. blu indaco">
        </div>

        <div class="field<?= $cls('descrizione') ?>">
            <label for="descrizione">Breve descrizione</label>
            <textarea id="descrizione" name="descrizione" maxlength="2000" rows="4"
                      placeholder="Indica condizioni, lotti, possibili usi..."><?= old('descrizione') ?></textarea>
            <?php if ($err('descrizione')): ?>
                <small class="field-error" role="alert"><?= e($err('descrizione')) ?></small>
            <?php endif; ?>
        </div>

        <div class="legal-disclaimer">
            <p><small>Pubblicando dichiari che il materiale è <strong>tessile, non pericoloso</strong>.
            L'azienda resta responsabile di classificazione (CER), autorizzazioni e conformità normativa
            (D.Lgs. 152/2006). La piattaforma facilita solo il contatto, non gestisce trasporti né compliance.</small></p>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Pubblica Scarto</button>
            <a href="/materiali" class="link">Annulla</a>
        </div>
    </form>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
