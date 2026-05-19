<?php
$content = (function () use ($active_count, $auth, $db_down) {
    ob_start();
    $isAuth  = !empty($auth['check']);
    $areaUrl = $isAuth ? '/dashboard' : '/login?intended=/dashboard';
?>

    <section class="hero" aria-labelledby="hero-title">
        <h1 id="hero-title">Scambio di materiali tessili tra aziende del distretto</h1>
        <p class="lead">
            Trasforma gli scarti tessili in risorsa. Pubblica, cerca, contatta —
            semplice, locale, verticale. Distretto Prato–Empoli.
        </p>
        <?php if (empty($db_down) && (int) $active_count > 0): ?>
            <p class="kpi"><strong><?= e((string) $active_count) ?></strong> materiali pubblicati attivi</p>
        <?php endif; ?>
    </section>

    <section class="action-cards" aria-labelledby="action-title">
        <h2 id="action-title" class="visually-hidden">Azioni principali</h2>
        <div class="action-grid">

            <a href="/pubblica" class="action-card" aria-labelledby="card1-t card1-d">
                <span class="action-card__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="32" height="32" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
                <h3 id="card1-t" class="action-card__title">Pubblica un Annuncio</h3>
                <p id="card1-d" class="action-card__desc">
                    Inserisci ritagli, filati, tessuti o surplus disponibili.
                </p>
                <span class="action-card__arrow" aria-hidden="true">→</span>
            </a>

            <a href="/materiali" class="action-card" aria-labelledby="card2-t card2-d">
                <span class="action-card__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="32" height="32" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="7"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                </span>
                <h3 id="card2-t" class="action-card__title">Cerca Materiali</h3>
                <p id="card2-d" class="action-card__desc">
                    Sfoglia la bacheca filtrata per categoria, area e parola chiave.
                </p>
                <span class="action-card__arrow" aria-hidden="true">→</span>
            </a>

            <a href="<?= e($areaUrl) ?>" class="action-card" aria-labelledby="card3-t card3-d">
                <span class="action-card__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="32" height="32" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 21h18M5 21V8l7-5 7 5v13"/>
                        <path d="M10 21v-6h4v6"/>
                    </svg>
                </span>
                <h3 id="card3-t" class="action-card__title">Area Aziendale</h3>
                <p id="card3-d" class="action-card__desc">
                    <?= $isAuth
                        ? 'Gestisci materiali, richieste, profilo e privacy GDPR.'
                        : 'Accedi per gestire materiali, contatti e impostazioni.' ?>
                </p>
                <span class="action-card__arrow" aria-hidden="true">→</span>
            </a>

        </div>
    </section>

    <section class="story" aria-labelledby="story-title">
        <div class="story__inner">
            <header class="story__intro">
                <h2 id="story-title" class="story__title">Oltre lo scarto: la nostra visione per il tessile.</h2>
                <p class="story__lead">
                    Nati nel cuore del distretto tessile toscano, uniamo la profonda tradizione manifatturiera di Prato ed Empoli con l'innovazione digitale.
                    Waste Exchange Textile è la piattaforma B2B che trasforma un problema industriale in una nuova risorsa economica, semplificando l'economia circolare.
                </p>
            </header>

            <div class="story__grid">
                <article class="story__item">
                    <h3 class="story__item-title">Cosa Facciamo</h3>
                    <p class="story__item-text">
                        Mettiamo in contatto diretto chi produce scarti tessili di qualità con chi ha le competenze per donargli una seconda vita.
                        Una bacheca digitale semplice, veloce e a chilometro zero, progettata per le reali esigenze del distretto.
                    </p>
                </article>
                <article class="story__item">
                    <h3 class="story__item-title">Vantaggio per le Aziende</h3>
                    <p class="story__item-text">
                        Riduciamo drasticamente i costi di smaltimento degli sfridi per i produttori e offriamo materie prime secondarie a costi competitivi per chi recupera.
                        Meno intermediari, più valore per il tuo business.
                    </p>
                </article>
                <article class="story__item">
                    <h3 class="story__item-title">Impatto Ambientale</h3>
                    <p class="story__item-text">
                        La vera sostenibilità passa dai fatti. Evitiamo che tonnellate di tessuti finiscano in discarica o negli inceneritori,
                        abbattendo le emissioni di CO<sub>2</sub> e chiudendo il cerchio della produzione tessile.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <?php
    return ob_get_clean();
})();

include __DIR__ . '/../layouts/app.php';
