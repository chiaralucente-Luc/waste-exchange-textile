<?php
$content = (function() use ($item, $action) { ob_start();
$isEdit = !empty($item['id']);
?>
<section aria-labelledby="mf-title">
    <h1 id="mf-title"><?= $isEdit ? 'Modifica materiale' : 'Nuovo materiale' ?></h1>

    <form method="post" action="<?= e($action) ?>" novalidate class="form-stack">
        <?= csrf_field() ?>
        <?php if ($isEdit): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>

        <div class="field">
            <label for="titolo">Titolo <span aria-hidden="true">*</span></label>
            <input type="text" id="titolo" name="titolo" required maxlength="200"
                   value="<?= e((string) ($item['titolo'] ?? old('titolo'))) ?>">
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="categoria">Categoria <span aria-hidden="true">*</span></label>
                <select id="categoria" name="categoria" required>
                    <option value="">— Seleziona —</option>
                    <?php foreach (['ritagli','filati','tessuti','denim','surplus','altro'] as $c):
                        $sel = (($item['categoria'] ?? old('categoria')) === $c) ? 'selected' : ''; ?>
                        <option value="<?= e($c) ?>" <?= $sel ?>><?= e(ucfirst($c)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="area">Area <span aria-hidden="true">*</span></label>
                <select id="area" name="area" required>
                    <?php foreach (['prato','empoli','altro'] as $a):
                        $sel = (($item['area'] ?? old('area')) === $a) ? 'selected' : ''; ?>
                        <option value="<?= e($a) ?>" <?= $sel ?>><?= e(ucfirst($a)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="quantita_kg">Quantità <span aria-hidden="true">*</span></label>
                <input type="number" id="quantita_kg" name="quantita_kg" step="0.01" min="0.01" max="100000"
                       required value="<?= e((string) ($item['quantita_kg'] ?? old('quantita_kg'))) ?>">
            </div>
            <div class="field">
                <label for="unita">Unità</label>
                <select id="unita" name="unita">
                    <?php foreach (['kg','tonnellate','metri','pezzi','bobine'] as $u):
                        $sel = (($item['unita'] ?? old('unita') ?: 'kg') === $u) ? 'selected' : ''; ?>
                        <option value="<?= e($u) ?>" <?= $sel ?>><?= e($u) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="colore">Colore</label>
                <input type="text" id="colore" name="colore" maxlength="50"
                       value="<?= e((string) ($item['colore'] ?? old('colore'))) ?>">
            </div>
            <div class="field">
                <label for="composizione">Composizione</label>
                <input type="text" id="composizione" name="composizione" maxlength="200"
                       value="<?= e((string) ($item['composizione'] ?? old('composizione'))) ?>">
            </div>
        </div>

        <div class="field">
            <label for="descrizione">Descrizione</label>
            <textarea id="descrizione" name="descrizione" maxlength="2000" rows="5"><?= e((string) ($item['descrizione'] ?? old('descrizione'))) ?></textarea>
        </div>

        <div class="legal-disclaimer">
            <p><small>Pubblicando dichiari che il materiale è <strong>non pericoloso</strong> ai sensi della normativa rifiuti
            (D.Lgs. 152/2006). L'azienda è responsabile della classificazione e conformità.</small></p>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Salva modifiche' : 'Pubblica (in revisione)' ?></button>
            <a href="/gestore/materiali" class="link">Annulla</a>
        </div>
    </form>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
