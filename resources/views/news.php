<div class="atlas-inner atlas-news">
<?php
$isEnglish = ($locale ?? \Broken\Core\Locale::current()) === 'en';
$copy = static fn(string $uk, string $en): string => $isEnglish ? $en : $uk;
$articleItems = array_values((array) ($articles ?? content('news', [])));
$articleItems = array_map(static function (array $item): array { $item['category'] = (string) ($item['category'] ?? $item['category_uk'] ?? $item['category_en'] ?? ''); return $item; }, $articleItems);
$categories = array_values(array_unique(array_filter(array_map(static fn(array $a): string => trim((string) ($a['category'] ?? '')), $articleItems))));
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
if (!in_array($category, $categories, true)) { $category = ''; }
$categoryNames = ['Оновлення' => 'Updates', 'Івенти' => 'Events', 'Технічні роботи' => 'Maintenance', 'Анонси' => 'Announcements'];
$categoryName = static fn(string $value): string => $isEnglish ? ($categoryNames[$value] ?? $value) : $value;
$visibleArticles = $category === '' ? $articleItems : array_values(array_filter($articleItems, static fn(array $a): bool => ($a['category'] ?? '') === $category));
if ($category === '') {
    $featuredIndex = null;
    foreach ($visibleArticles as $index => $item) { if (!empty($item['pinned'])) { $featuredIndex = $index; break; } }
    if ($featuredIndex === null) { foreach ($visibleArticles as $index => $item) { if (!empty($item['featured'])) { $featuredIndex = $index; break; } } }
    if ($featuredIndex !== null && $featuredIndex > 0) { $featuredItem = $visibleArticles[$featuredIndex]; array_splice($visibleArticles, $featuredIndex, 1); array_unshift($visibleArticles, $featuredItem); }
}
?>
<section class="page-hero rm-page-intro"><div class="shell"><span class="rm-kicker">KRAI NETWORK</span><h1><?= e($copy('Новини мережі', 'Network news')) ?></h1><p><?= e($copy('Оновлення серверів, оголошення запусків і події спільноти — в одному місці.', 'Server updates, launch announcements, and community events in one place.')) ?></p></div></section>
<section class="section rn-news-section"><div class="shell">
<?php if ($categories !== []): ?><nav class="rm-filter-links" aria-label="<?= e($copy('Категорії новин', 'News categories')) ?>"><a class="<?= $category === '' ? 'is-active' : '' ?>" href="<?= e(path_url('/news')) ?>" <?= $category === '' ? 'aria-current="page"' : '' ?>><?= e($copy('Усі новини', 'All news')) ?></a><?php foreach ($categories as $value): ?><a class="<?= $category === $value ? 'is-active' : '' ?>" href="<?= e(path_url('/news') . '?category=' . rawurlencode($value)) ?>" <?= $category === $value ? 'aria-current="page"' : '' ?>><?= e($categoryName($value)) ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if ($visibleArticles !== []): ?><div class="rm-news-grid"><?php foreach ($visibleArticles as $index => $item):
$featured = $index === 0 && $category === '';
$season = ($item['slug'] ?? '') === 'anarchy-plus-nich-likhtariv-rc1';
$rawDate = trim((string) ($item['date'] ?? ''));
try { $date = $rawDate !== '' ? new DateTimeImmutable($rawDate, new DateTimeZone('Europe/Kyiv')) : null; } catch (Throwable) { $date = null; }
?>
<article class="rm-news-card<?= $featured ? ' rm-news-card--featured' : '' ?><?= $season ? ' rn-season-card' : '' ?>">
<a class="rm-news-card__art" href="<?= e(path_url('/news/' . $item['slug'])) ?>"><img src="<?= e(webp($item['image'] ?? 'assets/img/krai/network-hero.png')) ?>" srcset="<?= e(webp_srcset($item['image'] ?? 'assets/img/krai/network-hero.png')) ?>" sizes="<?= $featured ? '(max-width: 760px) calc(100vw - 36px), 1280px' : '(max-width: 760px) calc(100vw - 36px), 620px' ?>" width="<?= $season ? '2172' : '960' ?>" height="<?= $season ? '724' : '540' ?>" loading="<?= $featured ? 'eager' : 'lazy' ?>" decoding="async" alt="<?= e($season ? $copy('Ілюстрація сезону «Ніч ліхтарів» KRAI MC', 'KRAI MC Night of Lanterns seasonal artwork') : localized($item, 'title')) ?>"></a>
<div class="rm-news-card__body"><div class="rn-card-copy"><div class="rm-news-meta"><span class="rn-category"><?= e($categoryName((string) ($item['category'] ?? ''))) ?></span><?php if ($date): ?><time datetime="<?= e($date->format(DATE_ATOM)) ?>"><?= e($date->format('d.m.Y')) ?></time><?php endif; ?></div><?php if (localized($item, 'subtitle') !== ''): ?><p class="rn-card-subtitle"><?= e(localized($item, 'subtitle')) ?></p><?php endif; ?><h2><a href="<?= e(path_url('/news/' . $item['slug'])) ?>"><?= e(localized($item, 'title')) ?></a></h2><p><?= e(localized($item, 'excerpt')) ?></p></div><a class="button button-ghost rn-card-link" href="<?= e(path_url('/news/' . $item['slug'])) ?>"><?= e($copy('Читати новину', 'Read article')) ?> <?= icon('arrow-right') ?></a></div>
</article><?php endforeach; ?></div>
<?php else: ?><div class="rm-illustrated-empty"><img src="<?= e(webp('assets/img/krai/news/krai-network-update.webp')) ?>" srcset="<?= e(webp_srcset('assets/img/krai/news/krai-network-update.webp')) ?>" sizes="(max-width:760px) 94vw, 48vw" width="1600" height="900" alt="<?= e($copy('Ілюстрація пов’язаних ігрових світів і новин мережі', 'Illustration of connected game worlds and network updates')) ?>" loading="lazy" decoding="async"><div><span class="rm-kicker"><?= e($copy('НОВІ ІСТОРІЇ ПОПЕРЕДУ', 'MORE STORIES AHEAD')) ?></span><h2><?= e($copy('Новини ще готуються', 'News is on the way')) ?></h2><p><?= e($copy('Поки тут немає публікацій, стеж за оголошеннями та спілкуйся з командою в Discord.', 'There are no published articles yet. Follow announcements and talk to the team on Discord.')) ?></p><a class="button button-primary" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener noreferrer"><?= icon('discord-logo') ?> Discord</a></div></div><?php endif; ?>
<aside class="rm-contact-strip"><div><h2><?= e($copy('Не пропускай важливе', 'Stay in the loop')) ?></h2><p><?= e($copy('Оголошення й обговорення KRAI — у нашій спільноті.', 'Find KRAI announcements and conversations in our community.')) ?></p></div><a class="button button-ghost" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener noreferrer"><?= icon('discord-logo') ?> Discord <?= icon('arrow-up-right') ?></a></aside>
</div></section>

</div>
