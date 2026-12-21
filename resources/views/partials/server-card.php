<?php
$server = $server ?? [];
$serverName = localized($server, 'name');
$percent = (int) round(((int) ($server['online'] ?? 0) / max(1, (int) ($server['max'] ?? 1))) * 100);
$hasPlayers = is_numeric($server['online'] ?? null) && is_numeric($server['max'] ?? null);
$playersLabel = $hasPlayers ? ($server['online'] . ' / ' . $server['max']) : '—';
?>
<?php $status = (string) ($server['status'] ?? 'offline'); $statusLabel = ['online' => t('common.online'), 'warning' => t('servers_ui.warning'), 'maintenance' => t('common.maintenance'), 'offline' => t('common.offline'), 'pending' => t('servers_ui.awaiting_launch', t('servers_ui.monitoring_pending')), 'beta' => 'ЗБТ', 'development' => t('servers_ui.under_development')][$status] ?? t('common.offline'); ?>
<article class="server-card" data-server-card data-slug="<?= e($server['slug'] ?? '') ?>" data-game="<?= e(strtolower((string) ($server['game'] ?? ''))) ?>" data-name="<?= e(strtolower($serverName . ' ' . ($server['mode'] ?? '') . ' ' . implode(' ', (array) ($server['tags'] ?? [])) . ' ' . localized($server, 'description'))) ?>" data-reveal>
    <a class="server-cover" href="<?= e(path_url('/servers/' . ($server['slug'] ?? ''))) ?>">
        <img src="<?= e(webp($server['image'] ?? 'assets/img/krai/network-hero.png')) ?>" srcset="<?= e(webp_srcset($server['image'] ?? 'assets/img/krai/network-hero.png')) ?>" sizes="(max-width: 900px) 92vw, 440px" width="720" height="405" loading="lazy" alt="<?= e(($server['game'] ?? '') . ' — ' . $serverName) ?>">
        <span class="server-badge status-<?= e($status) ?>"><?= e($statusLabel) ?></span>
        <span class="server-online"><?= e($playersLabel) ?></span>
    </a>
    <div class="server-body">
        <h3><a href="<?= e(path_url('/servers/' . ($server['slug'] ?? ''))) ?>"><?= e($serverName) ?></a></h3>
        <p><?= e(localized($server, 'description')) ?></p>
        <div class="tag-row"><?php foreach (array_slice((array) ($server['tags'] ?? []), 0, 3) as $tag): ?><span class="tag"><?= e($tag) ?></span><?php endforeach; ?></div>
        <div class="server-footer">
            <a class="button button-ghost" href="<?= e(path_url('/servers/' . ($server['slug'] ?? ''))) ?>"><?= e(in_array($status, ['pending', 'beta'], true) ? t('common.details') : t('common.play')) ?> <?= icon('arrow-right') ?></a>
            <button class="favorite" type="button" data-favorite data-favorite-key="server:<?= e($server['slug'] ?? '') ?>" data-favorite-label-add="<?= e(t('servers_ui.favorite_add')) ?>" data-favorite-label-remove="<?= e(t('servers_ui.favorite_remove', $locale === 'en' ? 'Remove from favorites' : 'Видалити з улюблених')) ?>" aria-label="<?= e(t('servers_ui.favorite_add')) ?>"><?= icon('heart') ?></button>
        </div>
    </div>
</article>
