<?php
$content = (function () { ob_start();
$errors = $_SESSION['_field_errors'] ?? [];
unset($_SESSION['_field_errors']);
$err = static function(string $f) use ($errors): string {
    return $errors[$f] ?? '';
};
$cls = static function(string $f) use ($errors): string {
    return isset($errors[$f]) ? ' has-error' : '';
};
?>
<section class="auth-card auth-card-wide" aria-labelledby="reg-title">
    <h1 id="reg-title">Registrazione azienda</h1>
    <p class="lead">Solo aziende del distretto tessile Prato–Empoli. Verifica manuale entro 24 ore.</p>
    <form method="post" action="/registrazione" novalidate>
        <?= csrf_field() ?>

        <div class="field<?= $cls('ragione_sociale') ?>">
            <label for="ragione_sociale">Ragione sociale <span aria-hidden="true">*</span></label>
            <input type="text" id="ragione_sociale" name="ragione_sociale" required
                   maxlength="200" value="<?= old('ragione_sociale') ?>"
                   <?= $err('ragione_sociale') ? 'aria-invalid="true" aria-describedby="err-ragione_sociale"' : '' ?>>
            <?php if ($err('ragione_sociale')): ?>
                <small id="err-ragione_sociale" class="field-error" role="alert"><?= e($err('ragione_sociale')) ?></small>
            <?php endif; ?>
        </div>

        <div class="field<?= $cls('partita_iva') ?>">
            <label for="partita_iva">Partita IVA (11 cifre) <span aria-hidden="true">*</span></label>
            <input type="text" id="partita_iva" name="partita_iva" required
                   pattern="[0-9]{11}" inputmode="numeric" maxlength="11" value="<?= old('partita_iva') ?>"
                   <?= $err('partita_iva') ? 'aria-invalid="true" aria-describedby="err-partita_iva"' : '' ?>>
            <?php if ($err('partita_iva')): ?>
                <small id="err-partita_iva" class="field-error" role="alert"><?= e($err('partita_iva')) ?></small>
            <?php endif; ?>
        </div>

        <?php
        $geoData = \App\Data\ToscanaGeo::provincesComuni();
        $oldProv = old('provincia');
        $oldCom  = old('comune');
        ?>
        <div class="grid-2">
            <div class="field<?= $cls('provincia') ?>">
                <label for="provincia">Provincia <span aria-hidden="true">*</span></label>
                <select id="provincia" name="provincia" required aria-required="true"
                        data-geo-provincia
                        aria-describedby="<?= $err('provincia') ? 'err-provincia' : '' ?>">
                    <option value="">— Seleziona provincia —</option>
                    <?php foreach (array_keys($geoData) as $prov): ?>
                        <option value="<?= e($prov) ?>" <?= ($oldProv === $prov) ? 'selected' : '' ?>><?= e($prov) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($err('provincia')): ?>
                    <small id="err-provincia" class="field-error" role="alert"><?= e($err('provincia')) ?></small>
                <?php endif; ?>
            </div>
            <div class="field<?= $cls('comune') ?>">
                <label for="comune">Comune <span aria-hidden="true">*</span></label>
                <select id="comune" name="comune" required aria-required="true"
                        data-geo-comune
                        <?= empty($oldProv) ? 'disabled aria-disabled="true"' : '' ?>
                        aria-describedby="comune-help <?= $err('comune') ? 'err-comune' : '' ?>">
                    <option value="">— <?= empty($oldProv) ? 'Seleziona prima la provincia' : 'Seleziona comune' ?> —</option>
                    <?php if (!empty($oldProv) && isset($geoData[$oldProv])):
                        foreach ($geoData[$oldProv] as $com): ?>
                            <option value="<?= e($com) ?>" <?= ($oldCom === $com) ? 'selected' : '' ?>><?= e($com) ?></option>
                        <?php endforeach;
                    endif; ?>
                </select>
                <small id="comune-help" class="visually-hidden">Selezionabile dopo aver scelto la provincia.</small>
                <?php if ($err('comune')): ?>
                    <small id="err-comune" class="field-error" role="alert"><?= e($err('comune')) ?></small>
                <?php endif; ?>
            </div>
        </div>

        <script type="application/json" id="toscana-geo-data"><?= json_encode($geoData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

        <div class="field<?= $cls('email') ?>">
            <label for="email">Email aziendale <span aria-hidden="true">*</span></label>
            <input type="email" id="email" name="email" required autocomplete="email"
                   maxlength="255" value="<?= old('email') ?>"
                   <?= $err('email') ? 'aria-invalid="true" aria-describedby="err-email"' : '' ?>>
            <?php if ($err('email')): ?>
                <small id="err-email" class="field-error" role="alert"><?= e($err('email')) ?></small>
            <?php endif; ?>
        </div>

        <div class="field<?= $cls('telefono') ?>">
            <label for="telefono">Telefono</label>
            <input type="tel" id="telefono" name="telefono" autocomplete="tel"
                   maxlength="30" value="<?= old('telefono') ?>">
            <?php if ($err('telefono')): ?>
                <small class="field-error" role="alert"><?= e($err('telefono')) ?></small>
            <?php endif; ?>
        </div>

        <div class="field<?= $cls('password') ?>">
            <label for="password">Password <span aria-hidden="true">*</span></label>
            <input type="password" id="password" name="password" required autocomplete="new-password"
                   minlength="12" aria-describedby="pw-help <?= $err('password') ? 'err-password' : '' ?>"
                   <?= $err('password') ? 'aria-invalid="true"' : '' ?>>
            <small id="pw-help">Min 12 caratteri. Almeno 1 maiuscola, 1 numero, 1 simbolo (!@#$%&amp; ecc.).</small>
            <?php if ($err('password')): ?>
                <small id="err-password" class="field-error" role="alert"><?= e($err('password')) ?></small>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password_confirm">Conferma password <span aria-hidden="true">*</span></label>
            <input type="password" id="password_confirm" name="password_confirm" required
                   autocomplete="new-password" minlength="12">
        </div>

        <div class="field field-checkbox<?= $cls('accetta_privacy') ?>">
            <input type="checkbox" id="accetta_privacy" name="accetta_privacy" value="1" required
                   aria-required="true" aria-describedby="privacy-help">
            <label for="accetta_privacy">
                Dichiaro di aver letto la
                <a href="/privacy" target="_blank" rel="noopener" aria-label="Apri Privacy Policy in nuova scheda">Privacy Policy</a>
                e accetto il trattamento dei dati personali per la gestione dell'account.
                Accetto inoltre i
                <a href="/termini" target="_blank" rel="noopener" aria-label="Apri Termini di servizio in nuova scheda">Termini di servizio</a>.
            </label>
            <small id="privacy-help" class="visually-hidden">Casella obbligatoria. Apre i documenti legali in nuova scheda.</small>
            <?php if ($err('accetta_privacy')): ?>
                <small class="field-error" role="alert"><?= e($err('accetta_privacy')) ?></small>
            <?php endif; ?>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Registra azienda</button>
            <a href="/login" class="link">Hai già un account? Accedi</a>
        </div>
    </form>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
