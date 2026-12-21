<?php

use Broken\Core\AdminStore;
use Broken\Core\AtlasSeo;
use Broken\Core\Config;
use Broken\Services\PageService;
use Broken\Core\Locale;

$locale = Locale::current();
$canonicalPath = (string) ($canonicalPath ?? '/');
$pageSlug = (string) ($pageSlug ?? trim($canonicalPath, '/') ?: 'home');
$cmsSlug = AtlasSeo::cmsSlug($canonicalPath);
$catalog = AtlasSeo::defaults($canonicalPath, $locale);
$title = trim((string) ($title ?? '')) ?: $catalog['title'];
$description = trim((string) ($description ?? '')) ?: $catalog['description'];
if ($cmsSlug !== null && $pageSlug !== 'custom-page') {
    $defaults = (array) t('pages.' . $cmsSlug, []);
    $saved = AdminStore::json('cms.page_meta', []);
    $legacy = $saved[$locale][$cmsSlug] ?? [];
    $fallback = ['title' => $title, 'description' => $description];
    foreach ($fallback as $key => $value) {
        if (isset($legacy[$key]) && is_string($legacy[$key]) && trim($legacy[$key]) !== '') {
            $fallback[$key] = trim($legacy[$key]);
        } elseif (($defaults[$key] ?? null) === $value && $catalog['title'] !== 'KRAI NETWORK') {
            $fallback[$key] = $catalog[$key];
        }
    }
    $meta = PageService::metaFor($cmsSlug, $locale, $fallback, $defaults);
    $title = $meta['title'];
    $description = $meta['description'];
    $indexable = ($indexable ?? true) && $meta['robots_index'];
    $robotsFollow = $meta['robots_follow'];
}
$careerStyles = str_starts_with($pageSlug, 'atlas-career') || $pageSlug === 'atlas-cooperation';
$atlasStyle = static function (string $file): string {
    $source = 'assets/css/' . $file . '.css';
    $compiled = 'assets/css/' . $file . '.min.css';
    $fresh = is_file(PUBLIC_PATH . '/' . $compiled)
        && filemtime(PUBLIC_PATH . '/' . $compiled) >= filemtime(PUBLIC_PATH . '/' . $source);
    return asset($fresh ? $compiled : $source);
};
$structuredType = (string) ($structuredType ?? 'Organization');
$structuredData = (array) ($structuredData ?? []);
$structuredSchemas = array_values(array_filter((array) ($structuredSchemas ?? []), 'is_array'));
$indexable = AtlasSeo::mayIndex($canonicalPath, (bool) ($indexable ?? true));
$analyticsMeasurementId = trim(site_setting('ga4_id', (string) Config::get('analytics.measurement_id', '')));
$maintenanceBanner = site_maintenance_banner();
$fullTitle = str_contains(mb_strtoupper($title), 'KRAI') ? $title : $title . ' — KRAI NETWORK';
$ogImage = (string) ($shareImage ?? (rtrim((string) Config::get('app.url', 'https://krai.network'), '/') . asset('assets/img/krai/social-banner.jpg')));
$ogTitle = (string) ($shareTitle ?? $fullTitle);
$ogDescription = (string) ($shareDescription ?? $description);
$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$isAdminPage = str_starts_with($pageSlug, 'admin') || preg_match('~(?:^|/)admin(?:/|$)~', $requestPath) === 1;
$adminLoginReturn = $requestPath === '/login' && preg_match('~^/admin(?:/|$)~', (string) ($_GET['next'] ?? '')) === 1;
$maintenanceVisible = site_maintenance_mode_enabled() && !$isAdminPage && !$adminLoginReturn;
$maintenanceTitle = $locale === 'en' ? 'We’re performing maintenance' : 'Проводимо технічні роботи';
$maintenanceDescription = $locale === 'en'
    ? 'We’re updating KRAI NETWORK and checking that everything is working smoothly. The site will be available again as soon as the work is complete.'
    : 'Оновлюємо KRAI NETWORK та перевіряємо стабільність сервісів. Щойно завершимо — сторінки знову стануть доступними.';
$legacyPrivate = false;
$privatePage = str_contains($requestPath, '/profile') || str_contains($requestPath, '/admin');
$seasonTheme = !$isAdminPage && !$maintenanceVisible ? \Broken\Core\SeasonalTheme::current() : '';
$organizationSchema = ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'KRAI NETWORK', 'url' => url('/', 'uk'), 'logo' => rtrim((string) Config::get('app.url'), '/') . asset('assets/img/krai/favicon-512.png'), 'sameAs' => [discord_invite_url()]];
$schema = array_merge(['@context' => 'https://schema.org', '@type' => $structuredType, 'name' => 'KRAI NETWORK', 'url' => url('/', 'uk'), 'logo' => rtrim((string) Config::get('app.url', 'https://krai.network'), '/') . asset('assets/img/krai/favicon-512.png'), 'email' => site_support_email(), 'description' => $description, 'sameAs' => [discord_invite_url()]], $structuredData);
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>"<?= $seasonTheme !== '' ? ' data-seasonal-theme="' . e($seasonTheme) . '" data-seasonal-effects="off"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="theme-color" content="#060c18">
    <?php if ($seasonTheme !== ''): ?><script nonce="<?= e(csp_nonce()) ?>">try{const s=localStorage.getItem('krai-seasonal-effects-v1');document.documentElement.dataset.seasonalEffects=s==='off'||(s!=='on'&&matchMedia('(prefers-reduced-motion: reduce)').matches)?'off':'on'}catch{document.documentElement.dataset.seasonalEffects=matchMedia('(prefers-reduced-motion: reduce)').matches?'off':'on'}</script><?php endif; ?>
    <?php if ($privatePage || !$indexable): ?><meta name="robots" content="noindex,nofollow"><?php else: ?><meta name="robots" content="index,<?= ($robotsFollow ?? true) ? 'follow' : 'nofollow' ?>"><?php endif; ?>
    <link rel="canonical" href="<?= e(url($canonicalPath, $locale)) ?>">
    <link rel="alternate" hreflang="uk" href="<?= e(url($canonicalPath, 'uk')) ?>">
    <link rel="alternate" hreflang="en" href="<?= e(url($canonicalPath, 'en')) ?>">
    <link rel="alternate" hreflang="x-default" href="<?= e(url($canonicalPath, 'uk')) ?>">
    <meta property="og:type" content="<?= e($shareType ?? 'website') ?>">
    <meta property="og:site_name" content="KRAI NETWORK">
    <meta property="og:title" content="<?= e($ogTitle) ?>">
    <meta property="og:description" content="<?= e($ogDescription) ?>">
    <meta property="og:url" content="<?= e(url($canonicalPath, $locale)) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:image:alt" content="<?= e($shareImageAlt ?? ($locale === 'en' ? 'KRAI NETWORK — Ukrainian gaming network' : 'KRAI NETWORK — українська ігрова мережа')) ?>">
    <meta property="og:image:width" content="<?= e($shareImageWidth ?? 1200) ?>">
    <meta property="og:image:height" content="<?= e($shareImageHeight ?? 630) ?>">
    <meta property="og:image:type" content="<?= e($shareImageType ?? 'image/jpeg') ?>">
    <?php if (!empty($publishedTime)): ?><meta property="article:published_time" content="<?= e($publishedTime) ?>"><?php endif; ?>
    <?php if (!empty($modifiedTime)): ?><meta property="article:modified_time" content="<?= e($modifiedTime) ?>"><?php endif; ?>
    <meta property="og:locale" content="<?= $locale === 'uk' ? 'uk_UA' : 'en_US' ?>">
    <meta property="og:locale:alternate" content="<?= $locale === 'uk' ? 'en_US' : 'uk_UA' ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($ogTitle) ?>">
    <meta name="twitter:description" content="<?= e($ogDescription) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <link rel="icon" type="image/x-icon" href="<?= e(asset('favicon.ico')) ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('assets/img/krai/favicon-32.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(asset('assets/img/krai/favicon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(asset('assets/img/krai/favicon-512.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(asset('assets/img/krai/favicon-180.png')) ?>">
    <link rel="manifest" href="<?= e(asset('site.webmanifest')) ?>">
    <link rel="preload" href="<?= e(asset('assets/fonts/onest-' . ($locale === 'uk' ? 'cyrillic' : 'latin') . '.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <?php if (str_contains((string) ($_SERVER['HTTP_HOST'] ?? ''), 'krai.network')): ?><link rel="preconnect" href="https://cdn.discordapp.com" crossorigin><?php endif; ?>
    <?php if ($analyticsMeasurementId !== ''): ?><link rel="preconnect" href="https://www.googletagmanager.com" crossorigin><link rel="preconnect" href="https://www.google-analytics.com" crossorigin><?php endif; ?>
    <?php if ($isAdminPage || $legacyPrivate): ?><link rel="stylesheet" href="<?= e(asset('assets/css/app.min.css')) ?>"><?php endif; ?>
    <?php if (!$isAdminPage): ?><link rel="stylesheet" href="<?= e(asset(($pageSlug === 'home' || $careerStyles) ? 'assets/css/atlas-shell.min.css' : 'assets/css/remaster.min.css')) ?>"><?php endif; ?>
    <?php if (in_array($pageSlug, ['article', 'news'], true)): ?><link rel="stylesheet" href="<?= e(asset('assets/css/news-editorial.min.css')) ?>"><?php endif; ?>
    <?php if (!$isAdminPage): ?>
        <link rel="stylesheet" href="<?= e($atlasStyle('atlas')) ?>">
        <?php if ($pageSlug !== 'home' && !$careerStyles): ?><link rel="stylesheet" href="<?= e($atlasStyle('atlas-pages')) ?>"><?php endif; ?>
        <?php if ($careerStyles): ?><link rel="stylesheet" href="<?= e($atlasStyle('atlas-careers')) ?>"><?php endif; ?>
    <?php endif; ?>
    <?php if ($isAdminPage): ?><link rel="stylesheet" href="<?= e(asset('assets/css/admin.min.css')) ?>"><?php endif; ?>
    <script type="application/ld+json" nonce="<?= e(csp_nonce()) ?>"><?= json_encode($structuredType === 'Organization' ? $schema : array_merge(['@context'=>'https://schema.org','@type'=>$structuredType,'name'=>$title,'url'=>url($canonicalPath,$locale),'description'=>$description],$structuredData), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php foreach ($structuredSchemas as $additionalSchema): ?><script type="application/ld+json" nonce="<?= e(csp_nonce()) ?>"><?= json_encode($additionalSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endforeach; ?>
</head>
<body class="<?= $isAdminPage ? 'atlas-admin' : ($pageSlug === 'home' ? 'atlas-front' : 'atlas-page') ?>" data-legacy-private="<?= $legacyPrivate ? '1' : '' ?>" data-page="<?= e($pageSlug) ?>" data-analytics-id="<?= e($analyticsMeasurementId) ?>">
<div class="site-underlay"<?= $maintenanceVisible ? ' inert' : '' ?>>
    <?php if ($isAdminPage): $adminUser = \Broken\Core\Auth::user() ?? []; $adminRole = \Broken\Core\Auth::adminRole() ?? 'admin'; ?>
    <div class="admin-shell" data-admin-shell data-admin-base="<?= e(path_url('/admin')) ?>" data-api-base="<?= e(path_url('/admin/api')) ?>">
        <div class="admin-scrim" data-admin-scrim hidden></div>
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Адміністративна навігація">
            <div class="admin-brand-row">
                <a class="admin-brand" href="<?= e(path_url('/admin')) ?>" aria-label="KRAI NETWORK — головна адмін-панелі">
                    <span class="admin-brand__mark" aria-hidden="true">K</span>
                    <span class="admin-brand__text"><strong>KRAI</strong><small>ATLAS <i>CMS</i></small></span>
                </a>
                <button class="admin-icon-button admin-sidebar__collapse" type="button" data-admin-collapse aria-label="Згорнути меню" title="Згорнути меню">‹</button>
            </div>
            <?php require BASE_PATH . '/resources/views/partials/admin-nav.php'; ?>
            <div class="admin-sidebar__footer">
                <span class="admin-live-dot" aria-hidden="true"></span>
                <span><strong>Панель захищена</strong><small>Сесія KRAI NETWORK</small></span>
            </div>
        </aside>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="admin-topbar__left">
                    <button class="admin-icon-button admin-menu-toggle" type="button" data-admin-menu-toggle aria-label="Відкрити навігацію" aria-expanded="false" aria-controls="admin-sidebar">☰</button>
                    <div class="admin-breadcrumbs" aria-label="Навігаційний шлях"><a href="<?= e(path_url('/admin?view=dashboard')) ?>">Адмін-панель</a><span aria-hidden="true">/</span><strong data-admin-breadcrumb>Огляд мережі</strong></div>
                </div>
                <div class="admin-topbar__actions">
                    <form class="admin-global-search" role="search" data-admin-search-form>
                        <span aria-hidden="true"><?= icon('magnifying-glass') ?></span>
                        <input type="search" name="q" placeholder="Пошук у розділі…" aria-label="Пошук у поточному розділі" data-admin-search>
                        <kbd>↵</kbd>
                    </form>
                    <?php if (\Broken\Core\Auth::can('audit.view')): ?><a class="admin-icon-button" href="<?= e(path_url('/admin?view=audit')) ?>" aria-label="Журнал дій" title="Журнал дій"><?= icon('list') ?></a><?php endif; ?>
                    <div class="admin-user-menu">
                        <span class="admin-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) ($adminUser['username'] ?? 'K'), 0, 1))) ?></span>
                        <span class="admin-user-menu__identity"><strong><?= e((string) ($adminUser['username'] ?? 'Адміністратор')) ?></strong><small data-admin-role><?= e(\Broken\Core\Rbac::roleLabel($adminRole)) ?></small></span>
                        <a class="admin-icon-button admin-profile-link" href="<?= e(path_url('/profile')) ?>" aria-label="Профіль" title="Профіль"><?= icon('user-circle') ?></a>
                        <form method="post" action="<?= e(path_url('/logout')) ?>" class="admin-logout-form"><?= csrf_field() ?><button class="admin-icon-button" type="submit" aria-label="Вийти" title="Вийти"><?= icon('arrow-left') ?></button></form>
                    </div>
                </div>
            </header>
            <main id="content" class="admin-main-content">
                <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
                <?= $content ?>
            </main>
            <div class="admin-toast" role="status" aria-live="polite" data-admin-toast></div>
        </div>
    </div>
    <?php else: ?>
        <?php if ($maintenanceBanner['enabled'] && ($maintenanceBanner['text_uk'] !== '' || $maintenanceBanner['text_en'] !== '')): $bannerText = $locale === 'en' ? ($maintenanceBanner['text_en'] ?: $maintenanceBanner['text_uk']) : ($maintenanceBanner['text_uk'] ?: $maintenanceBanner['text_en']); ?>
        <div class="site-notice-bar" role="status"><?php if ($maintenanceBanner['link'] !== ''): ?><a href="<?= e(str_starts_with($maintenanceBanner['link'], 'http') ? $maintenanceBanner['link'] : path_url($maintenanceBanner['link'])) ?>"><?= e($bannerText) ?> <?= icon('arrow-right') ?></a><?php else: ?><span><?= e($bannerText) ?></span><?php endif; ?></div>
        <?php endif; ?>
        <a class="skip-link" href="#content"><?= e($locale === 'en' ? 'Skip to content' : 'Перейти до вмісту') ?></a>
        <?php require BASE_PATH . '/resources/views/partials/header.php'; ?>
        <?php require BASE_PATH . '/resources/views/partials/season-strip.php'; ?>
        <main id="content"><?php require BASE_PATH . '/resources/views/partials/flash.php'; ?><?= $content ?></main>
        <?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
        <?php require BASE_PATH . '/resources/views/partials/cookie-consent.php'; ?>
        <div class="toast" role="status" aria-live="polite" data-toast></div>
    <?php endif; ?>
</div>
<?php if (!$isAdminPage): ?>
    <?php $dialogEnglish = $locale === 'en'; ?>
    <dialog class="krai-dialog" data-krai-dialog aria-labelledby="krai-dialog-title" aria-describedby="krai-dialog-description">
        <div class="krai-dialog__panel">
            <button class="krai-dialog__close" type="button" data-krai-dialog-close aria-label="<?= e($dialogEnglish ? 'Close dialog' : 'Закрити вікно') ?>">×</button>
            <span class="krai-dialog__mark" aria-hidden="true"><?= icon('info') ?></span>
            <p class="krai-dialog__eyebrow">KRAI NETWORK <span>·</span> <span data-krai-dialog-eyebrow><?= e($dialogEnglish ? 'CONTACT' : 'ЗВ’ЯЗОК') ?></span></p>
            <h2 id="krai-dialog-title" data-krai-dialog-title></h2>
            <p class="krai-dialog__description" id="krai-dialog-description" data-krai-dialog-description></p>
            <div class="krai-dialog__contact-actions" data-krai-dialog-contact-actions hidden>
                <a class="button button-primary" data-krai-dialog-email href="mailto:<?= e(site_support_email()) ?>"><?= icon('envelope') ?> <?= e($dialogEnglish ? 'Write an email' : 'Написати на пошту') ?></a>
                <a class="button button-ghost" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener noreferrer"><?= icon('discord-logo') ?> <?= e($dialogEnglish ? 'Open our Discord' : 'Перейти в Discord') ?></a>
            </div>
            <div class="krai-dialog__game-content" data-krai-dialog-game-content hidden>
                <dl class="krai-dialog__facts">
                    <div><dt><?= e($dialogEnglish ? 'Creator / origin' : 'Автор / походження') ?></dt><dd data-krai-game-creator></dd></div>
                    <div><dt><?= e($dialogEnglish ? 'Developer' : 'Розробник') ?></dt><dd data-krai-game-developer></dd></div>
                    <div><dt><?= e($dialogEnglish ? 'Publisher' : 'Видавець') ?></dt><dd data-krai-game-publisher></dd></div>
                </dl>
                <p class="krai-dialog__disclaimer" data-krai-game-disclaimer><?= e($dialogEnglish ? 'KRAI NETWORK does not develop, publish, or own this game. We only host game servers on its platform. All game names and trademarks belong to their respective rights holders.' : 'KRAI NETWORK не розробляє, не видає й не володіє цією грою. Ми лише розміщуємо ігрові сервери на її платформі. Назви та торговельні марки належать відповідним правовласникам.') ?></p>
                <a class="krai-dialog__source" data-krai-game-source href="#" target="_blank" rel="noopener noreferrer"><?= e($dialogEnglish ? 'View game listing' : 'Сторінка гри') ?> <?= icon('arrow-up-right') ?></a>
            </div>
            <button class="button button-ghost krai-dialog__dismiss" type="button" data-krai-dialog-close><?= e($dialogEnglish ? 'Got it' : 'Зрозуміло') ?></button>
        </div>
    </dialog>
<?php endif; ?>
    <?php if ($maintenanceVisible): ?>
    <section class="site-maintenance-screen" data-site-maintenance-screen role="dialog" aria-modal="true" aria-labelledby="site-maintenance-title" aria-describedby="site-maintenance-description" tabindex="-1">
        <div class="site-maintenance-screen__panel">
            <div class="site-maintenance-screen__mark" aria-hidden="true"><?= icon('wrench') ?></div>
            <p class="site-maintenance-screen__eyebrow">KRAI NETWORK <span>·</span> <?= e($locale === 'en' ? 'SERVICE UPDATE' : 'ТЕХНІЧНЕ ОБСЛУГОВУВАННЯ') ?></p>
            <h1 id="site-maintenance-title"><?= e($maintenanceTitle) ?></h1>
            <p class="site-maintenance-screen__description" id="site-maintenance-description"><?= e($maintenanceDescription) ?></p>
            <div class="site-maintenance-screen__progress-label"><span><?= e($locale === 'en' ? 'RESTORING NETWORK ACCESS' : 'ВІДНОВЛЮЄМО ДОСТУП ДО МЕРЕЖІ') ?></span><strong><?= e($locale === 'en' ? 'IN PROGRESS' : 'ТРИВАЄ') ?></strong></div>
            <div class="site-maintenance-screen__progress" role="progressbar" aria-label="<?= e($locale === 'en' ? 'Maintenance progress' : 'Перебіг технічних робіт') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuetext="<?= e($locale === 'en' ? 'Maintenance is in progress' : 'Технічні роботи тривають') ?>"><span></span></div>
            <p class="site-maintenance-screen__footnote"><?= e($locale === 'en' ? 'Thank you for your patience.' : 'Дякуємо, що залишаєшся на зв’язку.') ?></p>
        </div>
    </section>
    <?php endif; ?>
    <?php if ($isAdminPage || $legacyPrivate): ?><script src="<?= e(asset('assets/js/app.js')) ?>" defer></script><?php endif; ?>
    <?php if (!$isAdminPage): ?><script type="module" src="<?= e(asset('assets/js/remaster.js')) ?>"></script><?php endif; ?>
    <?php if ($isAdminPage): ?><script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script><?php endif; ?>
</body>
</html>
