<?php
$content = (function() use ($db, $app_env, $php, $logs_path) { ob_start(); ?>
<section aria-labelledby="set-title">
    <h1 id="set-title">Impostazioni sistema</h1>

    <dl class="props">
        <dt>Environment</dt> <dd><span class="tag"><?= e($app_env) ?></span></dd>
        <dt>PHP version</dt> <dd><?= e($php) ?></dd>
        <dt>Database</dt>
        <dd>
            <span class="tag"><?= e((string) $db['status']) ?></span>
            <?php if ($db['version']): ?> · <?= e((string) $db['version']) ?><?php endif; ?>
            <?php if ($db['tables']): ?> · <?= e((string) $db['tables']) ?> tabelle<?php endif; ?>
        </dd>
        <dt>Logs path</dt> <dd><code><?= e($logs_path) ?></code></dd>
    </dl>

    <p>Modifiche configurazione richiedono accesso al file <code>.env</code> via SSH/FTP.</p>
</section>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
