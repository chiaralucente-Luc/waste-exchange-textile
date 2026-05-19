<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e($csrf_token ?? '') ?>">
    <?php if (!empty($current_user)): ?>
        <meta name="wet-user-email"   content="<?= e((string) ($current_user['email']   ?? '')) ?>">
        <meta name="wet-user-company" content="<?= e((string) ($current_user['company'] ?? '')) ?>">
        <meta name="wet-user-auth"    content="1">
    <?php else: ?>
        <meta name="wet-user-auth"    content="0">
    <?php endif; ?>
    <meta name="color-scheme" content="light only">
    <meta name="theme-color" content="#0a0a0a">
    <title><?= e($title ?? 'Waste Exchange Textile') ?></title>

    <!-- Google Fonts: Playfair Display (serif headings) + Inter (sans body) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&display=swap">

    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body>
    <a href="#main" class="skip-link">Vai al contenuto</a>

    <header class="site-header" role="banner">
        <nav aria-label="Principale">
            <a href="/" class="brand">Waste Exchange <span>Textile</span></a>
            <ul class="nav-links">
                <li><a href="/materiali">Materiali</a></li>
                <?php if (!empty($auth['check'])): ?>
                    <?php if ((int) $auth['level'] >= 2): ?>
                        <li><a href="/gestore/materiali">Gestione</a></li>
                    <?php endif; ?>
                    <?php if ((int) $auth['level'] >= 3): ?>
                        <li><a href="/admin/moderazione">Admin</a></li>
                    <?php endif; ?>
                    <?php if ((int) $auth['level'] >= 4): ?>
                        <li><a href="/superadmin/utenti">SuperAdmin</a></li>
                    <?php endif; ?>
                    <li>
                        <form method="post" action="/logout" style="display:inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="link-button">Logout</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="/login">Accedi</a></li>
                <?php endif; ?>
                <li><a href="/pubblica" class="btn btn-primary nav-cta">+ Pubblica Scarto</a></li>
            </ul>
        </nav>
    </header>

    <?php if (!empty($_SESSION['account_pending'])): ?>
        <div role="status" class="flash flash-info">
            Il tuo account è in attesa di verifica da parte di un moderatore.
            Puoi navigare la piattaforma; pubblicazione e contatti saranno disponibili dopo l'attivazione (entro 24h).
        </div>
    <?php endif; ?>

    <?php if (!empty($flash['success'])): ?>
        <div role="status" class="flash flash-success"><?= e((string) $flash['success']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['error'])): ?>
        <div role="alert" class="flash flash-error"><?= e((string) $flash['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['info'])): ?>
        <div role="status" class="flash flash-info"><?= e((string) $flash['info']) ?></div>
    <?php endif; ?>

    <main id="main" role="main">
        <?= $content ?? '' ?>
    </main>

    <footer class="site-footer" role="contentinfo">
        <div class="footer-grid">
            <div class="footer-col">
                <h3 class="footer-h">Waste Exchange Textile</h3>
                <p>Piattaforma B2B di discovery e scambio scarti tessili del distretto Prato–Empoli.</p>
                <p><small>&copy; <?= date('Y') ?> · Tutti i diritti riservati</small></p>
            </div>

            <div class="footer-col">
                <h3 class="footer-h">Sviluppato da</h3>
                <ul class="footer-team">
                    <li><strong>Sviluppo Webapp</strong><br>Chiara Lucente</li>
                    <li><strong>PRD</strong><br>Diego Montenegro e Mohamed Zahir</li>
                </ul>
            </div>

            <div class="footer-col">
                <h3 class="footer-h">Assistenza</h3>
                <p>Problemi tecnici, segnalazioni o domande:</p>
                <p>
                    <a href="mailto:supporto@wasteexchange.it?subject=Supporto%20Waste%20Exchange%20Textile" class="btn btn-secondary btn-sm">
                        Centro Assistenza
                    </a>
                </p>
                <p><small><a href="mailto:supporto@wasteexchange.it">supporto@wasteexchange.it</a></small></p>
            </div>

            <div class="footer-col">
                <h3 class="footer-h">Legal</h3>
                <ul class="footer-links">
                    <li><a href="/privacy">Privacy Policy</a></li>
                    <li><a href="/cookie">Cookie Policy</a></li>
                    <li><a href="/termini">Termini di Servizio</a></li>
                </ul>
            </div>
        </div>
    </footer>
    <!-- Modale auth richiesto per Pubblica -->
    <dialog id="auth-required-publish" class="modal" aria-labelledby="auth-pub-title" aria-modal="true">
        <h2 id="auth-pub-title">Accesso necessario</h2>
        <p>Devi accedere o registrarti per poter pubblicare i tuoi materiali di scarto.</p>
        <form method="dialog" class="modal__actions">
            <button type="submit" class="btn btn-secondary">Annulla</button>
            <a href="/login?intended=/pubblica" class="btn btn-primary">Accedi</a>
            <a href="/registrazione" class="btn btn-secondary">Registrati</a>
        </form>
    </dialog>

    <!-- Cookie banner GDPR. Mostrato solo se non gia' accettato (LocalStorage). -->
    <aside id="cookie-banner" class="cookie-banner" role="region" aria-label="Banner cookie" hidden>
        <div class="cookie-banner__inner">
            <p class="cookie-banner__text">
                Usiamo solo <strong>cookie tecnici strettamente necessari</strong> per la sessione e la sicurezza (CSRF).
                Nessun tracciamento, nessun analytics, nessuna terza parte.
                <a href="/cookie">Leggi la Cookie Policy</a>.
            </p>
            <div class="cookie-banner__actions">
                <a href="/cookie" class="btn btn-secondary btn-sm" aria-label="Dettagli sulla cookie policy">Dettagli</a>
                <button type="button" id="cookie-accept" class="btn btn-primary btn-sm"
                        aria-label="Accetto i cookie tecnici">Accetto</button>
            </div>
        </div>
    </aside>

    <!-- EmailJS SDK (CDN) — invio email reale dal browser -->
    <script src="https://cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js" defer></script>
    <!-- Config EmailJS — sostituisci i placeholder con le tue chiavi -->
    <script src="<?= e(asset('assets/js/emailjs-config.js')) ?>" defer></script>
    <script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
