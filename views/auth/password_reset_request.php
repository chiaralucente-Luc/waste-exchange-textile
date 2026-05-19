<?php
$content = (function() { ob_start(); ?>
<section class="auth-card" aria-labelledby="pr-title">
    <h1 id="pr-title">Recupero password</h1>
    <p>Inserisci la tua email aziendale. Se l'account esiste, riceverai un link di recupero.</p>
    <form method="post" action="/password-reset" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autocomplete="email" maxlength="255">
        </div>
        <button type="submit" class="btn btn-primary">Invia link</button>
        <p class="auth-alt"><a href="/login">Torna al login</a></p>
    </form>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
