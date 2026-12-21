<?php
$en = $locale === 'en';
$tr = static fn(string $uk, string $english): string => $en ? $english : $uk;
$user = current_user();
$nav = ['/servers' => ['Сервери','Servers'], '/monitoring' => ['Моніторинг','Monitoring'], '/news' => ['Новини','News'], '/careers' => ['Вакансії','Careers'], '/wiki' => ['Як почати','How to play'], '/rules' => ['Правила','Rules'], '/partners' => ['Партнери','Partners'], '/opportunities' => ['Співпраця','Work with us'], '/store' => ['Магазин','Store'], '/support' => ['Підтримка','Support']];
?>
<header class="rm-header">
  <div class="rm-shell rm-header__inner">
    <a class="rm-brand" href="<?= e(path_url('/')) ?>" aria-label="KRAI NETWORK — <?= e($tr('Головна','Home')) ?>"><img class="atlas-brand-mark" src="<?= e(asset('assets/img/krai/games/logos/krai-crest-192.webp')) ?>" width="34" height="34" alt=""><span><strong>KRAI</strong><small>NETWORK</small></span></a>
    <nav class="rm-header__nav" aria-label="<?= e($tr('Основна навігація','Main navigation')) ?>">
      <?php foreach (array_slice($nav,0,4,true) as $href => $labels): ?><a href="<?= e(path_url($href)) ?>"<?= str_starts_with($canonicalPath,$href) ? ' aria-current="page"' : '' ?>><?= e($labels[$en ? 1 : 0]) ?></a><?php endforeach; ?>
    </nav>
    <div class="rm-header__actions">
      <a class="rm-language" href="<?= e(path_url($canonicalPath,$en ? 'uk' : 'en')) ?>" hreflang="<?= $en ? 'uk' : 'en' ?>" aria-label="<?= e($en ? 'Українська версія' : 'English version') ?>"><b><?= $en ? 'EN' : 'UA' ?></b><span>/</span><?= $en ? 'UA' : 'EN' ?></a>
      <a class="rm-button rm-button--small rm-login" href="<?= e(path_url($user ? '/profile' : '/login')) ?>"><?= e($user ? $tr('Кабінет','Account') : $tr('Увійти','Log in')) ?></a>
      <button class="rm-button rm-button--ghost rm-button--small rm-menu-toggle" type="button" data-nav-open aria-controls="network-menu" aria-expanded="false" aria-label="<?= e($tr('Меню','Menu')) ?>"><?= icon('list') ?><span><?= e($tr('Меню','Menu')) ?></span></button>
    </div>
  </div>
</header>
<dialog class="rm-menu" id="network-menu" aria-labelledby="network-menu-title" data-nav-dialog>
  <div class="rm-menu__top"><h2 id="network-menu-title"><?= e($tr('Меню KRAI','KRAI menu')) ?></h2><button class="rm-button rm-button--ghost rm-button--small" type="button" data-nav-close aria-label="<?= e($tr('Закрити меню','Close menu')) ?>">× <?= e($tr('Закрити','Close')) ?></button></div>
  <nav aria-label="<?= e($tr('Усі розділи','All sections')) ?>"><?php foreach ($nav as $href => $labels): ?><a href="<?= e(path_url($href)) ?>"><?= e($labels[$en ? 1 : 0]) ?><span aria-hidden="true">↗</span></a><?php endforeach; ?></nav>
  <div class="rm-menu__bottom"><a class="rm-button" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener noreferrer">Discord ↗</a><a href="mailto:<?= e(site_support_email()) ?>"><?= e(site_support_email()) ?></a><?php require BASE_PATH . '/resources/views/partials/season-toggle.php'; ?></div>
</dialog>
