<?php
use Broken\Core\NetworkData;
use Broken\Core\RemasterContent;

$english = $locale === 'en';
$tr = static fn(string $uk, string $en): string => $english ? $en : $uk;
$publicWorlds = array_column(NetworkData::servers(), null, 'slug');
foreach ($servers ?? [] as $item) {
    $key = $item['slug'];
    $publicWorlds[$key] = array_replace($publicWorlds[$key] ?? [], $item);
}
foreach ($plannedServers ?? NetworkData::plannedServers() as $item) {
    $publicWorlds[$item['slug']] ??= $item;
}
$server = $publicWorlds['minecraft-anarchy-plus'] ?? [];
$accessLabel = static function (string $key) use ($publicWorlds, $tr): string {
    $item = $publicWorlds[$key] ?? [];
    $mode = RemasterContent::serverMode($key);
    $phase = $item['status'] ?? '';
    if (in_array($mode['phase'] ?? '', ['beta', 'development', 'candidate'], true)) {
        $phase = $mode['phase'];
    }
    if (in_array($phase, ['beta', 'development', 'candidate'], true)) {
        return RemasterContent::statusLabel($phase);
    }
    return RemasterContent::connection($item) !== ''
        ? $tr('Відкритий доступ', 'Open access') : $tr('Умови доступу', 'Access details');
};
$address = RemasterContent::connection($server);
$version = RemasterContent::serverVersion($server);
$open = $address !== '' && ($server['lifecycle'] ?? '') === 'available'
    && in_array($server['release_status'] ?? $server['status'] ?? '', ['online', 'offline', 'maintenance', 'warning'], true);
$available = $open ? $tr('Відкритий доступ', 'Open access') : $tr('Умови доступу', 'Access details');
$games = [
    ['Minecraft', 'minecraft', '/minecraft-servers-ukraine', $available],
    ['Garry’s Mod', 'gmod', '/garrys-mod-server-ukraine', $accessLabel('gmod-krai-city')],
    ['DayZ', 'dayz', '/dayz-stalker-rp-ukraine', $accessLabel('dayz-krai-zone')],
    ['Rust', 'rust', '/projects/rust-future', $accessLabel('rust-future')],
];
$news = NetworkData::news();
$latest = $news[0] ?? null;
?>
<article class="atlas-home">
    <header class="atlas-hero">
        <picture class="atlas-panorama">
            <source media="(max-width: 640px)" type="image/avif" srcset="<?= e(asset('assets/img/atlas/valley-mobile.avif')) ?>">
            <source media="(max-width: 640px)" srcset="<?= e(asset('assets/img/atlas/valley-mobile.webp')) ?>">
            <source type="image/avif" srcset="<?= e(asset('assets/img/atlas/valley-960.avif')) ?> 960w, <?= e(asset('assets/img/atlas/valley-1440.avif')) ?> 1440w, <?= e(asset('assets/img/atlas/valley-1902.avif')) ?> 1902w" sizes="100vw">
            <img src="<?= e(asset('assets/img/atlas/valley.webp')) ?>" srcset="<?= e(webp_srcset('assets/img/atlas/valley.webp')) ?>" sizes="100vw" width="1902" height="827" alt="" fetchpriority="high">
        </picture>
        <div class="atlas-wrap atlas-hero-copy">
            <h1><?= $english ? 'Ukrainian <br>gaming servers' : 'Українські <br>ігрові сервери' ?></h1>
            <p><?= e($tr('Виживай в Анархії Plus, відкривай світи KRAI та знаходь своїх у нашій українській спільноті.', 'Survive in Anarchy Plus, discover the worlds of KRAI and meet other players in our Ukrainian community.')) ?></p>
            <div class="atlas-actions">
                <a class="atlas-btn" href="<?= e(path_url('/servers')) ?>"><?= e($tr('Обрати сервер','Choose a server')) ?> <?= icon('arrow-right') ?></a>
                <a class="atlas-btn atlas-btn-outline" href="<?= e(path_url('/wiki')) ?>"><?= e($tr('Як грати','How to play')) ?></a>
            </div>
        </div>
    </header>
    <section class="atlas-band" aria-label="Minecraft">
        <div class="atlas-wrap atlas-access-line">
            <a class="atlas-server-name" href="<?= e(path_url('/servers/minecraft-anarchy-plus')) ?>">
                <strong>Minecraft · <?= e($tr('Анархія Plus','Anarchy Plus')) ?></strong><small><?= e($available) ?><?= $version !== '' ? ' · ' . e($tr('версія сервера ', 'server version ') . $version) : '' ?></small>
            </a>
            <?php if ($open): ?><button class="atlas-address" type="button" data-copy="<?= e($address) ?>" aria-label="<?= e($tr('Скопіювати адресу ', 'Copy address ') . $address) ?>"><code><?= e($address) ?></code><?= icon('copy') ?></button><?php endif; ?>
            <a class="atlas-monitor" href="<?= e(path_url('/monitoring')) ?>"><?= e($tr('Статус серверів','Server status')) ?> <?= icon('arrow-right') ?></a>
        </div>
    </section>
    <div class="atlas-paper"><div class="atlas-wrap">
        <section class="atlas-worlds" id="games">
            <div class="atlas-section-head"><h2><?= e($tr('Світи KRAI','KRAI worlds')) ?></h2><button type="button" class="atlas-globe-link" data-globe-open aria-haspopup="dialog" hidden><?= e($tr('Глобус KRAI', 'KRAI globe')) ?> <?= icon('arrow-right') ?></button></div>
            <div class="atlas-games">
                <?php foreach ($games as [$name, $key, $href, $phase]): $art = 'assets/img/krai/games/' . $key . '.webp'; ?>
                    <a class="atlas-game" href="<?= e(path_url($href)) ?>">
                        <img src="<?= e(webp($art)) ?>" srcset="<?= e(webp_srcset($art)) ?>" sizes="(max-width: 620px) 100px, (max-width: 860px) 45vw, 290px" width="480" height="270" loading="lazy" decoding="async" alt="">
                        <span><small><?= e($phase) ?></small><strong><?= e($name) ?></strong></span><?= icon('arrow-right') ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <p class="atlas-index-note"><a href="<?= e(path_url('/projects/arma-reforger')) ?>">Arma Reforger <?= icon('arrow-right') ?></a><span><?= e($tr('Концепція майбутнього напряму','A world under consideration')) ?></span></p>
        </section>
        <div class="atlas-columns">
            <section class="atlas-journal">
                <div class="atlas-section-head"><h2><?= e($tr('Новини','News')) ?></h2><a href="<?= e(path_url('/news')) ?>"><?= e($tr('Усі новини','All news')) ?> <?= icon('arrow-right') ?></a></div>
                <?php if ($latest): $storyImage = $latest['image'] ?: 'assets/img/krai/news/krai-network-update.webp'; ?>
                    <a class="atlas-story" href="<?= e(path_url('/news/' . $latest['slug'])) ?>">
                        <img src="<?= e(webp($storyImage)) ?>" srcset="<?= e(webp_srcset($storyImage)) ?>" sizes="(max-width: 620px) 92vw, 480px" width="800" height="320" alt="" loading="lazy">
                        <div><time datetime="<?= e(substr($latest['date'],0,10)) ?>"><?= e(date('d.m.Y', strtotime($latest['date']))) ?></time><h3><?= e(localized($latest, 'title')) ?></h3><p><?= e(localized($latest, 'excerpt')) ?></p><b><?= e($tr('Читати новину','Read story')) ?> →</b></div>
                    </a>
                <?php else: ?><p><?= e($tr('Оголошення спільноти шукай у Discord KRAI.', 'Find community announcements in the KRAI Discord.')) ?></p><?php endif; ?>
            </section>
            <section class="atlas-recruit">
                <div class="atlas-section-head"><h2><?= e($tr('Вакансії в команду','Join the team')) ?></h2></div>
                <p><?= e($tr('Хочеш будувати світи KRAI? Перевір відкриті ролі або розкажи команді, чим хочеш займатися.', 'Want to build KRAI worlds? Explore open roles or tell the team what you’d like to contribute.')) ?></p>
                <a class="atlas-btn atlas-btn-paper" href="<?= e(path_url('/careers')) ?>"><?= e($tr('Переглянути вакансії','Explore roles')) ?> <?= icon('arrow-right') ?></a>
                <a class="atlas-minor" href="<?= e(path_url('/partners')) ?>"><?= e($tr('Партнерська програма','Partnership program')) ?> →</a>
            </section>
        </div>
    </div></div>
    <dialog class="atlas-globe" aria-labelledby="atlas-globe-title" data-globe-dialog>
        <div class="atlas-globe-body">
            <div class="atlas-globe-art"><canvas data-network-sphere role="img" aria-label="<?= e($tr('Глобус KRAI, який можна обертати', 'Rotating KRAI globe')) ?>"></canvas></div>
            <div class="atlas-globe-key">
                <form method="dialog"><button autofocus aria-label="<?= e($tr('Закрити глобус', 'Close globe')) ?>">×</button></form>
                <h2 id="atlas-globe-title"><?= e($tr('Глобус KRAI', 'KRAI globe')) ?></h2>
                <p><?= e($tr('Обертай глобус або обери світ для гри.', 'Spin the globe or select a world to play.')) ?></p>
                <ul><?php foreach ($games as [$name, $key, $href, $phase]): ?><li><a href="<?= e(path_url($href)) ?>"><span><?= e($name) ?><small><?= e($phase) ?></small></span><span aria-hidden="true">↗</span></a></li><?php endforeach; ?></ul>
            </div>
        </div>
    </dialog>
</article>
