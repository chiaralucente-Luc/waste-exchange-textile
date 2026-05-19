<?php
$content = (function () { ob_start(); ?>
<section class="auth-card" aria-labelledby="login-title">
    <h1 id="login-title">Accesso</h1>
    <form method="post" action="/login" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email aziendale <span aria-hidden="true">*</span></label>
            <input type="email" id="email" name="email" required autocomplete="email"
                   aria-required="true" maxlength="255" value="<?= old('email') ?>">
        </div>
        <div class="field">
            <label for="password">Password <span aria-hidden="true">*</span></label>
            <input type="password" id="password" name="password" required autocomplete="current-password"
                   aria-required="true" minlength="12">
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Accedi</button>
            <a href="/password-reset" class="link">Password dimenticata?</a>
        </div>
    </form>
    <p class="auth-alt">Non hai un account? <a href="/registrazione">Registra la tua azienda</a></p>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
