<?php
$content = (function() use ($items, $page) { ob_start(); ?>
<section aria-labelledby="usr-title">
    <h1 id="usr-title">Utenti</h1>
    <p><a href="/superadmin/audit">Audit log</a> · <a href="/superadmin/impostazioni">Impostazioni sistema</a></p>

    <table>
        <caption class="visually-hidden">Utenti registrati</caption>
        <thead>
            <tr><th scope="col">ID</th><th scope="col">Company</th><th scope="col">Email hash</th>
            <th scope="col">Livello</th><th scope="col">Stato</th><th scope="col">Ultimo login</th>
            <th scope="col">Azioni</th></tr>
        </thead>
        <tbody>
            <?php foreach ($items as $u): ?>
                <tr>
                    <td><?= e((string) $u['id']) ?></td>
                    <td><?= e((string) ($u['company_id'] ?? '—')) ?></td>
                    <td><code><?= e(substr((string) $u['email_hash'], 0, 12)) ?>…</code></td>
                    <td>
                        <form method="post" action="/superadmin/utenti/<?= e((string) $u['id']) ?>/ruolo" class="inline-form">
                            <?= csrf_field() ?>
                            <label for="lvl-<?= e((string) $u['id']) ?>" class="visually-hidden">Livello</label>
                            <select id="lvl-<?= e((string) $u['id']) ?>" name="level">
                                <?php foreach ([0,1,2,3] as $l): ?>
                                    <option value="<?= $l ?>" <?= (int) $u['role_level'] === $l ? 'selected' : '' ?>>L<?= $l ?></option>
                                <?php endforeach; ?>
                                <?php if ((int) $u['role_level'] === 4): ?>
                                    <option value="4" selected disabled>L4 (SuperAdmin)</option>
                                <?php endif; ?>
                            </select>
                            <button type="submit" class="link-button">Salva</button>
                        </form>
                    </td>
                    <td><?= e((string) $u['status']) ?></td>
                    <td><?= e((string) ($u['last_login_at'] ?? 'mai')) ?></td>
                    <td>
                        <form method="post" action="/superadmin/utenti/<?= e((string) $u['id']) ?>/sospendi" style="display:inline"
                              onsubmit="return confirm('Sospendere utente?')">
                            <?= csrf_field() ?>
                            <button type="submit" class="link-button">Sospendi</button>
                        </form>
                        <form method="post" action="/superadmin/utenti/<?= e((string) $u['id']) ?>/oblio" style="display:inline"
                              onsubmit="return confirm('CANCELLAZIONE DEFINITIVA GDPR. Continuare?')">
                            <?= csrf_field() ?>
                            <button type="submit" class="link-button">GDPR erase</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <nav class="pagination">
        <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>">← Precedente</a><?php endif; ?>
        <span>Pagina <?= e((string) $page) ?></span>
        <a href="?page=<?= $page+1 ?>">Successiva →</a>
    </nav>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
