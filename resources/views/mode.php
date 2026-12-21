<div class="atlas-inner atlas-mode">
<?php
use Broken\Core\Locale;
use Broken\Core\MonitoringService;
use Broken\Core\NetworkData;
use Broken\Core\RemasterContent;

$en = Locale::current() === 'en';
$copy = RemasterContent::mode((string) ($mode['slug'] ?? ''));
if ($copy === null) {
    $copy = ['slug' => (string) ($mode['slug'] ?? ''), 'game' => (string) ($mode['game'] ?? ''), 'name' => localized($mode, 'name'), 'lead' => localized($mode, 'description'), 'tagline' => '', 'phase' => 'development', 'server_slug' => null, 'image' => (string) ($mode['image'] ?? 'assets/img/krai/network-hero.png'), 'points' => [], 'audience' => ''];
}
$title = $copy['title'] ?? $copy['name'] . ' | KRAI';
$description = $copy['description'] ?? $copy['lead'];
$heroImage = 'assets/img/krai/modes/' . $copy['slug'] . '.webp';
if (!is_file(PUBLIC_PATH . '/' . $heroImage)) { $heroImage = $copy['image']; }
$phase = $copy['phase'];
$currentServer = !empty($copy['server_slug']) ? NetworkData::server($copy['server_slug']) : null;
$currentServer = $currentServer ? (MonitoringService::getServerStatus($copy['server_slug']) ?? $currentServer) : null;
$connection = $phase === 'public' && $currentServer ? RemasterContent::connection($currentServer) : '';
$currentStatus = RemasterContent::serverStatus($currentServer ?? [], $phase);
$faq = $copy['faq'] ?? [
    ['q' => $en ? 'Can I play this mode now?' : 'Чи можна вже грати?', 'a' => $phase === 'beta' ? ($en ? 'This mode is in closed beta. The team announces participation requirements on Discord.' : 'Режим перебуває в закритій беті. Умови участі команда оголошує в Discord.') : ($en ? 'This mode is still in development. There is no public server address or announced launch date yet.' : 'Режим ще готується. Публічної адреси та оголошеної дати запуску поки немає.')],
    ['q' => $en ? 'Where can I follow updates?' : 'Де стежити за новинами?', 'a' => $en ? 'Follow the KRAI NETWORK Discord for development news, testing announcements and discussions with the community.' : 'У Discord KRAI NETWORK публікуємо новини розробки, оголошення про тестування та обговорюємо режим зі спільнотою.'],
];
$structuredType = 'WebPage';
$structuredData = ['name' => $copy['name'], 'description' => $description, 'url' => url('/modes/' . $copy['slug'])];
$structuredSchemas = [RemasterContent::faqSchema($faq)];
$relatedModes = array_slice(array_values(array_filter(RemasterContent::modes(), static fn (array $item): bool => $item['slug'] !== $copy['slug'] && $item['game'] === $copy['game'])), 0, 2);
?>
<section class="rm-section rc-hero">
    <div class="rm-shell">
        <nav class="rc-breadcrumbs" aria-label="<?= e($en ? 'Breadcrumbs' : 'Навігація') ?>"><a href="<?= e(path_url('/')) ?>"><?= e($en ? 'Home' : 'Головна') ?></a><span aria-hidden="true">/</span><a href="<?= e(path_url('/servers')) ?>"><?= e($en ? 'Servers & modes' : 'Сервери та режими') ?></a><span aria-hidden="true">/</span><span><?= e($copy['name']) ?></span></nav>
        <div class="rc-hero-grid">
            <div class="rc-hero-copy">
                <span class="rm-kicker"><?= e($copy['game']) ?> / KRAI NETWORK</span>
                <span class="rm-status rc-status" data-state="<?= e($currentStatus) ?>"><?= e(RemasterContent::statusLabel($currentStatus)) ?></span>
                <h1 class="rm-title"><?= e($copy['name']) ?></h1>
                <p class="rc-tagline"><?= e($copy['tagline']) ?></p>
                <p class="rm-lead"><?= e($copy['lead']) ?></p>
                <div class="rm-actions">
                    <?php if ($connection !== ''): ?><button class="rm-button" type="button" data-copy="<?= e($connection) ?>" data-copy-label="<?= e($en ? 'Address copied' : 'Адресу скопійовано') ?>"><?= icon('copy') ?> <?= e($en ? 'Copy server address' : 'Скопіювати адресу') ?></button><a class="rm-button rm-button--ghost" href="<?= e(path_url('/wiki')) ?>"><?= e($en ? 'How to join' : 'Як почати грати') ?> <?= icon('arrow-right') ?></a>
                    <?php else: ?><a class="rm-button" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener"><?= icon('discord-logo') ?> <?= e($phase === 'public' ? ($en ? 'Ask about joining' : 'Допомога з підключенням') : ($phase === 'beta' ? ($en ? 'Follow beta announcements' : 'Стежити за бетою') : ($en ? 'Follow development' : 'Стежити за розробкою'))) ?></a><?php endif; ?>
                </div>
                <?php if ($phase === 'public' && $currentServer): ?><a class="rc-subtle-link" href="<?= e(path_url('/servers/' . $currentServer['slug'])) ?>"><?= e($en ? 'Current status & connection details' : 'Поточний статус і деталі підключення') ?> <?= icon('arrow-right') ?></a><?php endif; ?>
            </div>
            <figure class="rc-hero-art"><img src="<?= e(webp($heroImage)) ?>" srcset="<?= e(webp_srcset($heroImage)) ?>" sizes="(max-width: 850px) 94vw, 55vw" width="1672" height="941" fetchpriority="high" alt="<?= e(($en ? 'Mode illustration: ' : 'Ілюстрація режиму: ') . $copy['name']) ?>"><figcaption><?= e($phase === 'public' ? ($en ? 'The world of Anarchy Plus' : 'Світ Анархії Plus') : ($en ? 'Mode concept artwork' : 'Ілюстрація концепції режиму')) ?></figcaption></figure>
        </div>
        <nav class="atlas-chapter-nav" aria-label="<?= e($en ? 'Mode sections' : 'Розділи режиму') ?>"><a href="#gameplay"><?= e($en ? 'The gameplay' : 'Ігровий досвід') ?></a><a href="#before-joining"><?= e($en ? 'Before joining' : 'Перед входом') ?></a><?php if ($currentServer): ?><a href="<?= e(path_url('/servers/' . $currentServer['slug'])) ?>"><?= e($en ? 'Status & connection' : 'Статус і підключення') ?> <?= icon('arrow-right') ?></a><?php endif; ?></nav>
    </div>
</section>
<section class="rm-section rc-compact-top" id="gameplay">
    <div class="rm-shell">
        <div class="rc-section-heading"><div><span class="rm-kicker"><?= e($en ? 'THE ESSENTIALS' : 'НАЙГОЛОВНІШЕ') ?></span><h2><?= e($en ? 'What kind of game is this?' : 'Що це за гра?') ?></h2></div><p><?= e($copy['audience']) ?></p></div>
        <div class="rc-feature-grid"><?php foreach ($copy['points'] as $index => $point): ?><article class="rm-card rc-feature"><span class="rc-number"><?= e(sprintf('%02d', $index + 1)) ?></span><h3><?= e($point['title']) ?></h3><p><?= e($point['text']) ?></p></article><?php endforeach; ?></div>
        <?php if ($copy['slug'] === 'minecraft-anarchy-plus'): ?><a class="rc-subtle-link" href="<?= e(path_url('/news/anarchy-plus-nich-likhtariv-rc1')) ?>"><?= e($en ? 'Explore the RC1 update and its gameplay changes' : 'Докладніше про RC1 та зміни в грі') ?> <?= icon('arrow-right') ?></a><?php endif; ?>
        <?php if ($phase !== 'public'): ?><p class="rc-note"><?= icon('info') ?> <?= e($en ? 'The format is still being prepared. Features and settings may change during testing; follow confirmed announcements on Discord.' : 'Формат ще готується. Механіки та налаштування можуть змінюватися під час тестування; підтверджені новини публікуємо в Discord.') ?></p><?php else: ?><p class="rc-note"><?= icon('info') ?> <a href="<?= e(path_url('/rules')) ?>"><?= e($en ? 'Read the server rules before joining.' : 'Перед входом ознайомся з правилами сервера.') ?></a></p><?php endif; ?>
    </div>
</section>
<section class="rm-section">
    <div class="rm-shell rc-faq-layout" id="before-joining"><div><span class="rm-kicker">FAQ</span><h2><?= e($en ? 'Before you join' : 'Перед першим входом') ?></h2><p class="rm-muted"><?= e($en ? 'Short answers to the practical questions.' : 'Короткі відповіді на практичні запитання.') ?></p></div><div class="rc-faq"><?php foreach ($faq as $item): ?><details><summary><?= e($item['q']) ?><span aria-hidden="true">+</span></summary><p><?= e($item['a']) ?></p></details><?php endforeach; ?></div></div>
</section>
<?php if ($relatedModes): ?>
<section class="rm-section"><div class="rm-shell"><div class="rc-section-heading"><h2><?= e($en ? 'More in ' . $copy['game'] : 'Ще у ' . $copy['game']) ?></h2><a class="rc-subtle-link" href="<?= e(path_url('/servers')) ?>"><?= e($en ? 'All directions' : 'Усі напрями') ?> <?= icon('arrow-right') ?></a></div><div class="rc-related-grid"><?php foreach ($relatedModes as $related): ?><a class="rm-card rc-related-card" href="<?= e(path_url('/modes/' . $related['slug'])) ?>"><img src="<?= e(webp($related['image'])) ?>" srcset="<?= e(webp_srcset($related['image'])) ?>" sizes="(max-width: 580px) 92vw, (max-width: 1080px) 44vw, 280px" width="720" height="405" loading="lazy" alt=""><div><span class="rm-kicker"><?= e(RemasterContent::statusLabel($related['phase'])) ?></span><h3><?= e($related['name']) ?></h3><p><?= e($related['tagline']) ?></p><span class="rc-subtle-link"><?= e($en ? 'Explore the mode' : 'Про режим') ?> <?= icon('arrow-right') ?></span></div></a><?php endforeach; ?></div></div></section>
<?php endif; ?>

</div>
