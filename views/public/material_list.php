<?php
$content = (function() use ($materials, $filters, $total, $page, $per_page, $using_mock) { ob_start(); ?>
<section aria-labelledby="ml-title">
    <header class="ml-header">
        <h1 id="ml-title">Materiali disponibili</h1>
        <p class="results-count" aria-live="polite">
            <span data-results-count><?= e((string) $total) ?></span> risultati
        </p>
    </header>

    <?php if ($using_mock): ?>
        <div role="status" class="legal-disclaimer">
            <small>Dataset dimostrativo del distretto Prato–Empoli. Le interazioni (acquisto/offerta) sono simulate in locale per l'MVP.</small>
        </div>
    <?php endif; ?>

    <form method="get" action="/materiali" class="filters" aria-label="Filtri materiali" data-search-form>
        <div class="filter-row">
            <div class="field" style="margin-bottom:0">
                <label for="f-q">Cerca</label>
                <input type="search" id="f-q" name="q" placeholder="Es. denim, cotone, lana..."
                       maxlength="100" value="<?= e((string) ($filters['q'] ?? '')) ?>"
                       autocomplete="off" data-search-input>
            </div>
            <div class="field" style="margin-bottom:0">
                <label for="f-categoria">Categoria</label>
                <select id="f-categoria" name="categoria" data-filter-categoria>
                    <option value="">Tutte</option>
                    <?php foreach (['ritagli','filati','tessuti','denim','surplus','altro'] as $c): ?>
                        <option value="<?= e($c) ?>" <?= (($filters['categoria'] ?? '') === $c) ? 'selected' : '' ?>><?= e(ucfirst($c)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="margin-bottom:0">
                <label for="f-area">Area</label>
                <select id="f-area" name="area" data-filter-area>
                    <option value="">Tutte</option>
                    <option value="prato"  <?= (($filters['area'] ?? '') === 'prato')  ? 'selected' : '' ?>>Prato</option>
                    <option value="empoli" <?= (($filters['area'] ?? '') === 'empoli') ? 'selected' : '' ?>>Empoli</option>
                    <option value="altro"  <?= (($filters['area'] ?? '') === 'altro')  ? 'selected' : '' ?>>Altro</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" data-search-submit>Filtra</button>
            <a href="/materiali" class="link" data-search-reset>Reset</a>
        </div>
    </form>

    <ul class="material-grid" role="list" data-material-grid>
        <?php foreach ($materials as $m):
            $title  = (string) $m['titolo'];
            $cat    = (string) $m['categoria'];
            $area   = (string) $m['area'];
            $qty    = (string) $m['quantita_kg'];
            $unit   = (string) ($m['unita'] ?? 'kg');
            $comp   = (string) ($m['composizione'] ?? '');
            $colore = (string) ($m['colore'] ?? '');
            $desc   = (string) ($m['descrizione'] ?? '');
            $az     = (string) ($m['ragione_sociale'] ?? '');
            $email  = (string) ($m['email_pubblica'] ?? '');
            $tel    = (string) ($m['telefono_pubblico'] ?? '');
            $telDigits = preg_replace('/[^0-9+]/', '', $tel);
            $prezzo = isset($m['prezzo']) ? (float) $m['prezzo'] : 0.0;
            $id     = (string) ($m['id'] ?? '');
            $searchBlob = mb_strtolower(implode(' ', [$title, $cat, $area, $comp, $colore, $desc, $az]));
        ?>
            <li class="material-card"
                role="listitem"
                data-material
                data-material-id="<?= e($id) ?>"
                data-prezzo="<?= e((string) $prezzo) ?>"
                data-categoria="<?= e($cat) ?>"
                data-area="<?= e($area) ?>"
                data-search="<?= e($searchBlob) ?>">

                <div class="thumb-placeholder" aria-hidden="true">
                    <span class="thumb-cat"><?= e(strtoupper($cat)) ?></span>
                </div>

                <div class="card-body">
                    <h3 class="material-card__title"><?= e($title) ?></h3>

                    <p class="meta">
                        <span class="tag"><?= e(ucfirst($cat)) ?></span>
                        <span class="tag"><?= e(ucfirst($area)) ?></span>
                    </p>

                    <p class="qty"><strong><?= e($qty) ?></strong> <?= e($unit) ?></p>

                    <?php if ($comp !== ''): ?>
                        <p class="material-card__sub"><?= e($comp) ?></p>
                    <?php endif; ?>

                    <section class="material-card__seller" aria-label="Dati venditore">
                        <h4 class="material-card__seller-h">Venditore</h4>
                        <dl class="material-card__seller-list">
                            <dt>Azienda</dt>
                            <dd><strong><?= e($az) ?></strong></dd>
                            <?php if ($email !== ''): ?>
                                <dt>Email</dt>
                                <dd>
                                    <a href="mailto:<?= e($email) ?>?subject=Interesse%20per%20<?= e(rawurlencode($title)) ?>"
                                       aria-label="Invia email a <?= e($az) ?>"><?= e($email) ?></a>
                                </dd>
                            <?php endif; ?>
                            <?php if ($tel !== ''): ?>
                                <dt>Telefono</dt>
                                <dd>
                                    <a href="tel:<?= e($telDigits) ?>"
                                       aria-label="Chiama <?= e($az) ?>"><?= e($tel) ?></a>
                                </dd>
                            <?php endif; ?>
                        </dl>
                    </section>

                    <?php if ($prezzo > 0): ?>
                        <div class="material-card__pricing">
                            <div class="material-card__price">
                                <span class="material-card__price-label">Prezzo</span>
                                <span class="material-card__price-value">€ <?= e(number_format($prezzo, 2, ',', '.')) ?></span>
                            </div>
                            <button type="button"
                                    class="btn btn-primary material-card__buy"
                                    data-action="buy"
                                    data-id="<?= e($id) ?>"
                                    data-title="<?= e($title) ?>"
                                    data-prezzo="<?= e((string) $prezzo) ?>">
                                Acquista Subito
                            </button>
                        </div>

                        <div class="material-card__bid">
                            <label class="material-card__bid-label" for="bid-<?= e($id) ?>">
                                La tua offerta (€)
                            </label>
                            <div class="material-card__bid-row">
                                <input type="number"
                                       id="bid-<?= e($id) ?>"
                                       data-bid-input
                                       data-id="<?= e($id) ?>"
                                       data-min="<?= e((string) $prezzo) ?>"
                                       min="<?= e((string) $prezzo) ?>"
                                       step="1"
                                       placeholder="Min &euro; <?= e((string) (int) $prezzo) ?>"
                                       aria-describedby="bid-help-<?= e($id) ?>">
                                <button type="button"
                                        class="btn btn-secondary"
                                        data-action="bid"
                                        data-id="<?= e($id) ?>"
                                        data-min="<?= e((string) $prezzo) ?>">
                                    Fai un'offerta
                                </button>
                            </div>
                            <small id="bid-help-<?= e($id) ?>" class="material-card__bid-status" data-bid-status></small>
                        </div>

                        <div class="material-card__sold-overlay" data-sold-overlay hidden role="status">
                            <span>VENDUTO</span>
                        </div>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>

    <p class="empty-state" data-empty hidden role="status">
        Nessun materiale trovato per "<strong data-empty-term></strong>".
        Prova con altri termini o <a href="/materiali" data-search-reset>resetta la ricerca</a>.
    </p>

    <?php if (!$using_mock && $total > $per_page):
        $totalPages = (int) ceil($total / $per_page);
        $q = $_GET; ?>
        <nav class="pagination" aria-label="Paginazione">
            <?php if ($page > 1): $q['page'] = $page - 1; ?>
                <a href="?<?= http_build_query($q) ?>" rel="prev">← Precedente</a>
            <?php endif; ?>
            <span>Pagina <?= e((string) $page) ?> di <?= e((string) $totalPages) ?></span>
            <?php if ($page < $totalPages): $q['page'] = $page + 1; ?>
                <a href="?<?= http_build_query($q) ?>" rel="next">Successiva →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<!-- Modale login richiesto -->
<dialog id="login-required-modal" class="modal" aria-labelledby="login-req-title" aria-modal="true">
    <h2 id="login-req-title">Accesso richiesto</h2>
    <p>Devi effettuare l'accesso per poter acquistare o fare un'offerta.</p>
    <form method="dialog" class="modal__actions">
        <button type="submit" class="btn btn-secondary">Annulla</button>
        <a href="/login?intended=/materiali" class="btn btn-primary">Vai al login</a>
    </form>
</dialog>

<!-- Modale conferma acquisto -->
<dialog id="buy-modal" class="modal" aria-labelledby="buy-modal-title" aria-modal="true">
    <h2 id="buy-modal-title">Conferma acquisto</h2>
    <p>Confermi l'acquisto del lotto <strong data-buy-modal-title></strong> per <strong data-buy-modal-price></strong>?</p>
    <p><small>Simulazione MVP. Nessun pagamento reale verrà processato.</small></p>
    <div class="modal__actions">
        <button type="button" class="btn btn-secondary" data-buy-cancel>Annulla</button>
        <button type="button" class="btn btn-primary" data-buy-confirm>Conferma acquisto</button>
    </div>
</dialog>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
