<div class="atlas-inner atlas-project">
<?php
use Broken\Core\Locale;
use Broken\Core\RemasterContent;

$en = Locale::current() === 'en';
$project = (array) ($project ?? []);
$slug = (string) ($project['slug'] ?? '');
$game = (string) ($project['game'] ?? 'KRAI NETWORK');
$name = $game . ($en ? ' at KRAI' : ' у KRAI');
$phase = $slug === 'arma-reforger' ? 'candidate' : 'development';
$modeSlugs = match ($slug) {
    'minecraft-future' => ['minecraft-survival-plus'],
    'rust-future' => ['rust-x2-vanilla', 'rust-x10-plus'],
    default => [],
};
$lead = match ($slug) {
    'minecraft-future' => $en ? 'SMP Plus is the next Minecraft concept: shared survival, building and community projects. It is still in development.' : 'SMP Plus — наступна концепція Minecraft: спільне виживання, будівництво та проєкти спільноти. Режим ще в розробці.',
    'rust-future' => $en ? 'Two planned Rust formats: the moderate pace of Core X2 and the faster sessions of Rush X10. Both are still in development.' : 'Два майбутні формати Rust: помірний темп Core X2 і швидші сесії Rush X10. Обидва режими ще в розробці.',
    'arma-reforger' => $en ? 'A candidate direction for tactical team play in Arma Reforger with the Ukrainian community. The concept is being considered; there is no public server yet.' : 'Напрям-кандидат для тактичної командної гри в Arma Reforger з українською спільнотою. Концепцію розглядаємо; публічного сервера поки немає.',
    default => localized($project, 'description'),
};
$title = $name . ($en ? ' — upcoming direction | KRAI NETWORK' : ' — майбутній напрям | KRAI NETWORK');
$description = $lead;
$structuredType = 'WebPage';
$structuredData = ['name' => $name, 'description' => $description, 'url' => url('/projects/' . $slug)];
$structuredSchemas = [];
$image = match ($slug) {
    'minecraft-future' => 'assets/img/krai/modes/survival-plus/survival-community.webp',
    'rust-future' => 'assets/img/krai/modes/editorial/rust-core.webp',
    'arma-reforger' => 'assets/img/krai/servers/arma-reforger.webp',
    default => (string) ($project['image'] ?? 'assets/img/krai/network-hero.png'),
};
?>
<section class="rm-section rc-hero"><div class="rm-shell"><nav class="rc-breadcrumbs" aria-label="<?= e($en ? 'Breadcrumbs' : 'Навігація') ?>"><a href="<?= e(path_url('/servers')) ?>"><?= e($en ? 'All directions' : 'Усі напрями') ?></a><span aria-hidden="true">/</span><span><?= e($game) ?></span></nav><div class="rc-hero-grid"><div class="rc-hero-copy"><span class="rm-kicker"><?= e($en ? 'NEXT AT KRAI' : 'МАЙБУТНЄ KRAI') ?></span><span class="rm-status rc-status" data-state="<?= e($phase) ?>"><?= e(RemasterContent::statusLabel($phase)) ?></span><h1 class="rm-title"><?= e($name) ?></h1><p class="rm-lead"><?= e($lead) ?></p><div class="rm-actions"><a class="rm-button" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener"><?= icon('discord-logo') ?> <?= e($en ? 'Join the discussion' : 'Долучитися до обговорення') ?></a><a class="rm-button rm-button--ghost" href="<?= e(path_url('/servers')) ?>"><?= e($en ? 'All servers & modes' : 'Усі сервери та режими') ?> <?= icon('arrow-right') ?></a></div></div><figure class="rc-hero-art"><img src="<?= e(webp($image)) ?>" srcset="<?= e(webp_srcset($image)) ?>" sizes="(max-width: 850px) 94vw, 55vw" width="1672" height="941" fetchpriority="high" alt="<?= e(($en ? 'Concept illustration: ' : 'Ілюстрація концепції: ') . $game) ?>"><figcaption><?= e($en ? 'Concept artwork' : 'Ілюстрація концепції') ?></figcaption></figure></div></div></section>
<?php if ($modeSlugs): ?><section class="rm-section rc-compact-top"><div class="rm-shell"><div class="rc-section-heading"><h2><?= e($en ? 'Explore the concepts' : 'Познайомся з концепціями') ?></h2><p><?= e($en ? 'The details may change as development and testing progress.' : 'Деталі можуть змінюватися під час розробки та тестування.') ?></p></div><div class="rc-related-grid"><?php foreach ($modeSlugs as $modeSlug): $item = RemasterContent::mode($modeSlug); ?><a class="rm-card rc-related-card" href="<?= e(path_url('/modes/' . $modeSlug)) ?>"><img src="<?= e(webp($item['image'])) ?>" srcset="<?= e(webp_srcset($item['image'])) ?>" sizes="(max-width: 580px) 92vw, (max-width: 1080px) 44vw, 280px" width="720" height="405" loading="lazy" alt=""><div><span class="rm-kicker"><?= e(RemasterContent::statusLabel($item['phase'])) ?></span><h3><?= e($item['name']) ?></h3><p><?= e($item['lead']) ?></p><span class="rc-subtle-link"><?= e($en ? 'Explore the mode' : 'Про режим') ?> <?= icon('arrow-right') ?></span></div></a><?php endforeach; ?></div></div></section><?php endif; ?>
<section class="rm-section"><div class="rm-shell"><div class="rm-card rc-project-note"><span class="rm-kicker"><?= e($en ? 'WHAT HAPPENS NEXT' : 'ЩО ДАЛІ') ?></span><h2><?= e($en ? 'Follow the next steps with us.' : 'Стеж за наступними кроками разом із нами.') ?></h2><p><?= e($en ? 'A launch date and public address have not been announced. We will share confirmed changes, testing opportunities and connection details on Discord.' : 'Дата запуску й публічна адреса ще не оголошені. Підтверджені зміни, можливість долучитися до тестів і деталі підключення опублікуємо в Discord.') ?></p><a class="rc-subtle-link" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener"><?= e($en ? 'KRAI NETWORK on Discord' : 'KRAI NETWORK у Discord') ?> <?= icon('arrow-right') ?></a></div></div></section>

</div>
