<aside class="mode-reference-server-card<?= ($serverCardPlacement ?? 'hero') === 'inline' ? ' mode-reference-server-card--inline' : '' ?>" aria-label="<?= e($isEnglish ? 'Server information' : 'Інформація про сервер') ?>">
    <div class="mode-reference-server-card__status"><span aria-hidden="true"></span><?= e((string) ($serverCard['status'] ?? ($isEnglish ? 'STATUS' : 'СТАТУС'))) ?></div>
    <div class="mode-reference-server-card__title"><i aria-hidden="true"><?= icon_duotone('cube') ?></i><strong><?= e((string) ($serverCard['name'] ?? $name)) ?></strong><b><?= e((string) ($serverCard['players'] ?? '—')) ?></b></div>
    <small><?= e((string) ($serverCard['players_label'] ?? ($isEnglish ? 'Player count after launch' : 'Онлайн після запуску'))) ?></small>
    <dl>
        <div><dt>IP</dt><dd><?= e((string) ($serverCard['ip'] ?? ($isEnglish ? 'To be announced' : 'Буде оголошено'))) ?></dd></div>
        <div><dt><?= e($isEnglish ? 'Version' : 'Версія') ?></dt><dd><?= e((string) ($serverCard['version'] ?? $serverVersion)) ?></dd></div>
        <div><dt><?= e($isEnglish ? 'Season' : 'Сезон') ?></dt><dd><?= e((string) ($serverCard['season'] ?? $wipeSchedule)) ?></dd></div>
    </dl>
    <a class="button button-primary" href="<?= e($serverCardHref) ?>"<?= $serverCardExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e((string) ($serverCard['cta'] ?? $finalCta)) ?> <?= icon('arrow-right') ?></a>
</aside>
