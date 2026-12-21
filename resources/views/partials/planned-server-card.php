<?php $server = $server ?? []; $serverImage = (string) ($server['image'] ?? ''); ?>
<article class="server-card planned-server-card" data-reveal>
    <div class="server-cover">
        <?php if ($serverImage !== ''): ?><img src="<?= e(webp($serverImage)) ?>" srcset="<?= e(webp_srcset($serverImage)) ?>" sizes="(max-width: 900px) 92vw, 440px" width="720" height="405" loading="lazy" alt="<?= e(localized($server, 'name')) ?>">
        <?php else: ?><div class="server-cover-placeholder" aria-hidden="true"><?= icon('game-controller') ?><span><?= e(localized($server, 'name')) ?></span></div><?php endif; ?>
        <span class="server-badge status-development"><?= e(t('servers_ui.under_development')) ?></span>
    </div>
    <div class="server-body">
        <span class="eyebrow"><?= e($server['game'] ?? 'KRAI NETWORK') ?></span>
        <h3><?= e(localized($server, 'name')) ?></h3>
        <p><?= e(localized($server, 'description')) ?></p>
        <div class="server-footer"><span class="badge status-development"><?= e(t('servers_ui.monitoring_after')) ?></span></div>
    </div>
</article>
