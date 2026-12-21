<div class="atlas-inner atlas-article">
<?php
$isEnglish = ($locale ?? \Broken\Core\Locale::current()) === 'en';
$copy = static fn(string $uk, string $en): string => $isEnglish ? $en : $uk;
$article = (array) ($article ?? []);
$body = (array) ($article['body_' . ($isEnglish ? 'en' : 'uk')] ?? $article['body_uk'] ?? []);
$category = (string) ($article['category'] ?? $article['category_uk'] ?? $article['category_en'] ?? '');
$categoryNames = ['Оновлення' => 'Updates', 'Івенти' => 'Events', 'Технічні роботи' => 'Maintenance', 'Анонси' => 'Announcements'];
if ($isEnglish) { $category = $categoryNames[$category] ?? $category; }
$bodyHtml = '';
foreach ($body as $paragraph) {
    // Only ContentDocument's whitelisted renderer supplies trusted HTML blocks.
    if (is_array($paragraph) && isset($paragraph['html'])) { $bodyHtml .= $paragraph['html']; }
    elseif (is_scalar($paragraph)) { $bodyHtml .= '<p>' . e((string) $paragraph) . '</p>'; }
}
$contents = [];
$bodyHtml = preg_replace_callback('~<h2\b([^>]*)>(.*?)</h2>~s', static function (array $match) use (&$contents): string {
    $id = 'section-' . (count($contents) + 1);
    $contents[] = ['id' => $id, 'title' => html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')];
    return '<h2 id="' . $id . '" tabindex="-1"' . $match[1] . '>' . $match[2] . '</h2>';
}, $bodyHtml) ?? $bodyHtml;
$wordCount = preg_match_all('~[\p{L}\p{N}]+~u', strip_tags($bodyHtml));
$minutes = max(1, (int) ceil((int) $wordCount / 190));
$rawDate = trim((string) ($article['date'] ?? ''));
try { $date = $rawDate !== '' ? new DateTimeImmutable($rawDate, new DateTimeZone('Europe/Kyiv')) : null; } catch (Throwable) { $date = null; }
$subtitle = localized($article, 'subtitle');
$isSeasonRelease = ($article['slug'] ?? '') === 'anarchy-plus-nich-likhtariv-rc1';
$toc = static function (array $items): void {
    foreach ($items as $item) { ?><a href="#<?= e($item['id']) ?>"><?= e($item['title']) ?></a><?php }
};
?>
<article class="rm-article rn-article">
<header class="rn-hero"><div class="shell">
<a class="text-link rn-back" href="<?= e(path_url('/news')) ?>"><?= icon('arrow-left') ?> <?= e($copy('Усі новини', 'All news')) ?></a>
<div class="rn-hero__copy">
<div class="rm-news-meta"><span class="rn-category"><?= e($category) ?></span><?php if ($subtitle !== ''): ?><span class="rn-release-tag"><?= e($subtitle) ?></span><?php endif; ?></div>
<h1><?= e(localized($article, 'title')) ?></h1><p class="rn-deck"><?= e(localized($article, 'excerpt')) ?></p>
<div class="rn-byline"><span><?= e($article['author'] ?? 'KRAI NETWORK') ?></span><?php if ($date): ?><time datetime="<?= e($date->format(DATE_ATOM)) ?>"><?= e($date->format('d.m.Y')) ?></time><?php endif; ?><span><?= e($copy('≈ ' . $minutes . ' хв читання', '≈ ' . $minutes . ' min read')) ?></span></div>
</div>
<figure class="rn-cover"><img src="<?= e(webp($article['image'] ?? 'assets/img/krai/network-hero.png')) ?>" srcset="<?= e(webp_srcset($article['image'] ?? 'assets/img/krai/network-hero.png')) ?>" sizes="(max-width: 760px) calc(100vw - 36px), (max-width: 1360px) calc(100vw - 80px), 1280px" width="<?= e($coverWidth ?? 1600) ?>" height="<?= e($coverHeight ?? 900) ?>" alt="<?= e(localized($article, 'title')) ?>" fetchpriority="high" decoding="async"><?php if ($isSeasonRelease): ?><figcaption><?= e($copy('Ілюстрація сезону «Ніч ліхтарів»', 'Night of Lanterns seasonal artwork')) ?></figcaption><?php endif; ?></figure>
</div></header>
<div class="shell rn-article-layout">
<?php if (count($contents) > 2): ?><aside class="rn-sidebar" aria-label="<?= e($copy('Навігація статтею', 'Article navigation')) ?>"><div class="rn-sidebar__sticky"><span class="rm-kicker"><?= e($copy('У ЦІЙ НОВИНІ', 'IN THIS ARTICLE')) ?></span><nav><?php $toc($contents); ?></nav><?php if ($isSeasonRelease): ?><div class="rn-sidebar-note"><span>KRAI MC</span><strong><?= e($copy('Твоя наступна пригода.', 'Your next adventure.')) ?></strong><a class="text-link" href="<?= e(path_url('/servers/minecraft-anarchy-plus')) ?>"><?= e($copy('Як приєднатися', 'How to join')) ?> →</a></div><?php endif; ?></div></aside><?php endif; ?>
<div class="rn-reading">
<?php if (count($contents) > 2): ?><details class="rn-mobile-toc"><summary><?= e($copy('Зміст статті', 'Article contents')) ?><span aria-hidden="true">+</span></summary><nav aria-label="<?= e($copy('Зміст статті', 'Article contents')) ?>"><?php $toc($contents); ?></nav></details><?php endif; ?>
<div class="doc-content rn-article-body"><?= $bodyHtml ?></div>
<footer class="rn-article-footer"><a class="button button-ghost" href="<?= e(path_url('/news')) ?>"><?= icon('arrow-left') ?> <?= e($copy('До новин', 'Back to news')) ?></a><a class="text-link" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener noreferrer"><?= e($copy('Обговорити в Discord', 'Discuss on Discord')) ?> <?= icon('arrow-up-right') ?></a></footer>
</div></div></article>

</div>
