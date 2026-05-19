<?php
$content = (function() use ($items, $page) { ob_start(); ?>
<section aria-labelledby="aud-title">
    <h1 id="aud-title">Audit log</h1>

    <table>
        <caption class="visually-hidden">Audit log</caption>
        <thead>
            <tr><th scope="col">Ts</th><th scope="col">Actor</th><th scope="col">Action</th><th scope="col">Target</th><th scope="col">IP hash</th></tr>
        </thead>
        <tbody>
            <?php foreach ($items as $a): ?>
                <tr>
                    <td><time datetime="<?= e((string) $a['created_at']) ?>"><?= e((string) $a['created_at']) ?></time></td>
                    <td>
                        <?php if ($a['actor_label'] === 'ERASED'): ?>
                            <em>ERASED</em>
                        <?php else: ?>
                            <?= e((string) ($a['actor_user_id'] ?? '—')) ?>
                        <?php endif; ?>
                    </td>
                    <td><code><?= e((string) $a['action']) ?></code></td>
                    <td><?= e((string) ($a['target_type'] ?? '')) ?>:<?= e((string) ($a['target_id'] ?? '')) ?></td>
                    <td><?= e(substr((string) ($a['ip_hash'] ?? ''), 0, 12)) ?></td>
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
