<?php
$content = (function() use ($token) { ob_start(); ?>
<section class="auth-card" aria-labelledby="pr-title">
    <h1 id="pr-title">Imposta nuova password</h1>
    <form method="post" action="/password-reset/conferma" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field">
            <label for="password">Nuova password</label>
            <input type="password" id="password" name="password" required minlength="12" autocomplete="new-password" aria-describedby="pw-help">
            <small id="pw-help">Min 12 caratteri, A-Z a-z 0-9 simbolo.</small>
        </div>
        <div class="field">
            <label for="password_confirm">Conferma</label>
            <input type="password" id="password_confirm" name="password_confirm" required minlength="12" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary">Aggiorna password</button>
    </form>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
