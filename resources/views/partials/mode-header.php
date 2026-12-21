<?php

use Broken\Core\Config;

$modePlayHref = (string) ($mode['final_href'] ?? '/servers/minecraft-anarchy-plus');
$modePlayLabel = localized($mode, 'header_cta') ?: ($locale === 'en' ? 'Start playing' : 'Почати грати');
$modeHeaderLinks = [
    ['href' => '/', 'label' => $locale === 'en' ? 'Home' : 'Головна'],
    ['href' => '/servers', 'label' => $locale === 'en' ? 'Game modes' : 'Ігрові режими'],
    ['href' => discord_invite_url(), 'label' => $locale === 'en' ? 'Community' : 'Спільнота', 'external' => true],
    ['href' => '/store', 'label' => $locale === 'en' ? 'Donate' : 'Донат'],
    ['href' => '/news', 'label' => $locale === 'en' ? 'Blog' : 'Блог'],
];
?>
<header class="mode-reference-header" data-header>
    <div class="mode-reference-header__inner">
        <a class="mode-reference-brand" href="<?= e(path_url('/')) ?>" aria-label="KRAI NETWORK">
            <span>KRAI</span><small>NETWORK</small>
        </a>
        <button class="mode-reference-menu" type="button" aria-expanded="false" aria-controls="mode-reference-nav" data-menu-toggle>
            <span></span><span></span><span></span><span class="sr-only"><?= e($locale === 'en' ? 'Menu' : 'Меню') ?></span>
        </button>
        <nav class="mode-reference-nav" id="mode-reference-nav" aria-label="<?= e($locale === 'en' ? 'Mode navigation' : 'Навігація режиму') ?>" data-menu>
            <?php foreach ($modeHeaderLinks as $link): ?>
                <a href="<?= e(str_starts_with((string) $link['href'], 'http') ? (string) $link['href'] : path_url((string) $link['href'])) ?>"<?= !empty($link['external']) ? ' target="_blank" rel="noopener"' : '' ?>><?= e((string) $link['label']) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="mode-reference-header__actions">
            <a class="mode-reference-language" href="<?= e(path_url($canonicalPath, $locale === 'uk' ? 'en' : 'uk')) ?>" aria-label="<?= e($locale === 'en' ? 'Change language' : 'Змінити мову') ?>"><strong><?= $locale === 'uk' ? 'UA' : 'EN' ?></strong><span>/</span><span><?= $locale === 'uk' ? 'EN' : 'UA' ?></span></a>
            <a class="mode-reference-play" href="<?= e(str_starts_with($modePlayHref, 'http') ? $modePlayHref : path_url($modePlayHref)) ?>"<?= str_starts_with($modePlayHref, 'http') ? ' target="_blank" rel="noopener"' : '' ?>><?= e($modePlayLabel) ?> <?= icon('arrow-right') ?></a>
        </div>
    </div>
</header>
