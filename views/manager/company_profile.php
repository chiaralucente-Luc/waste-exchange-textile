<?php
$content = (function() use ($company) { ob_start(); ?>
<section aria-labelledby="cp-title">
    <h1 id="cp-title">Profilo azienda</h1>
    <p>Status: <span class="tag"><?= e((string) $company['status']) ?></span> · P.IVA: <?= e((string) $company['partita_iva']) ?></p>

    <form method="post" action="/gestore/azienda" class="form-stack" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="ragione_sociale">Ragione sociale <span aria-hidden="true">*</span></label>
            <input type="text" id="ragione_sociale" name="ragione_sociale" required maxlength="200"
                   value="<?= e((string) $company['ragione_sociale']) ?>">
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="area">Area <span aria-hidden="true">*</span></label>
                <select id="area" name="area" required>
                    <?php foreach (['prato','empoli','altro'] as $a): ?>
                        <option value="<?= e($a) ?>" <?= $company['area'] === $a ? 'selected' : '' ?>><?= e(ucfirst($a)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="settore">Settore</label>
                <input type="text" id="settore" name="settore" maxlength="100"
                       value="<?= e((string) ($company['settore'] ?? '')) ?>">
            </div>
        </div>
        <div class="field">
            <label for="indirizzo">Indirizzo</label>
            <input type="text" id="indirizzo" name="indirizzo" maxlength="255"
                   value="<?= e((string) ($company['indirizzo'] ?? '')) ?>">
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="citta">Città</label>
                <input type="text" id="citta" name="citta" maxlength="100"
                       value="<?= e((string) ($company['citta'] ?? '')) ?>">
            </div>
            <div class="field">
                <label for="cap">CAP</label>
                <input type="text" id="cap" name="cap" maxlength="10"
                       value="<?= e((string) ($company['cap'] ?? '')) ?>">
            </div>
        </div>
        <div class="field">
            <label for="sito_web">Sito web</label>
            <input type="url" id="sito_web" name="sito_web" maxlength="255"
                   value="<?= e((string) ($company['sito_web'] ?? '')) ?>">
        </div>
        <div class="field">
            <label for="descrizione">Descrizione attività</label>
            <textarea id="descrizione" name="descrizione" maxlength="2000" rows="4"><?= e((string) ($company['descrizione'] ?? '')) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Salva</button>
    </form>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
