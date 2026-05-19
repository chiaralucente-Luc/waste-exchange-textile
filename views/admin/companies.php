<?php
$content = (function() use ($items, $status) { ob_start(); ?>
<section aria-labelledby="cmp-title">
    <h1 id="cmp-title">Aziende — <?= e(ucfirst($status)) ?></h1>
    <nav aria-label="Filtro stato">
        <a href="?status=pending"<?= $status==='pending'?' aria-current="page"':'' ?>>In attesa</a> ·
        <a href="?status=verified"<?= $status==='verified'?' aria-current="page"':'' ?>>Verificate</a> ·
        <a href="?status=suspended"<?= $status==='suspended'?' aria-current="page"':'' ?>>Sospese</a>
    </nav>

    <?php if (empty($items)): ?>
        <p>Nessuna azienda in questo stato.</p>
    <?php else: ?>
        <table>
            <caption class="visually-hidden">Aziende</caption>
            <thead>
                <tr><th scope="col">Ragione sociale</th><th scope="col">P.IVA</th><th scope="col">Area</th><th scope="col">Creata</th><th scope="col">Azioni</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $c): ?>
                    <tr>
                        <td><?= e((string) $c['ragione_sociale']) ?></td>
                        <td><?= e((string) $c['partita_iva']) ?></td>
                        <td><?= e((string) $c['area']) ?></td>
                        <td><time datetime="<?= e((string) $c['created_at']) ?>"><?= e(substr((string) $c['created_at'], 0, 10)) ?></time></td>
                        <td>
                            <?php if ($status === 'pending'): ?>
                                <form method="post" action="/admin/aziende/<?= e((string) $c['id']) ?>/verifica" style="display:inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary">Verifica</button>
                                </form>
                            <?php elseif ($status === 'verified'): ?>
                                <form method="post" action="/admin/aziende/<?= e((string) $c['id']) ?>/sospendi" style="display:inline"
                                      onsubmit="return confirm('Sospendere azienda?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger">Sospendi</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
