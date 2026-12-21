<div class="atlas-inner atlas-list-page">
<?php
$isEnglish = ($locale ?? \Broken\Core\Locale::current()) === 'en';
$copy = static fn(string $uk, string $en): string => $isEnglish ? $en : $uk;
$items = (array) ($sections ?? []);
?>
<section class="page-hero rm-page-intro"><div class="shell"><span class="rm-kicker">KRAI NETWORK</span><h1><?= e($title) ?></h1><p><?= e($description) ?></p></div></section><section class="section"><div class="shell rm-rules-layout"><?php if ($items !== []): ?><nav class="rm-rules-nav" aria-label="<?= e($copy('Розділи', 'Sections')) ?>"><?php foreach ($items as $index => $item): ?><a href="#section-<?= e($index + 1) ?>"><?= e($item['title'] ?? '') ?></a><?php endforeach; ?><a class="text-link" href="<?= e(path_url('/support')) ?>"><?= e($copy('Потрібна допомога?', 'Need help?')) ?> <?= icon('arrow-right') ?></a></nav><div class="rm-rule-stack"><?php foreach ($items as $index => $item): ?><details class="rm-rule" id="section-<?= e($index + 1) ?>" open><summary><span><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span><h2><?= e($item['title'] ?? '') ?></h2><?= icon('caret-down') ?></summary><div><?php foreach ((array) ($item['items'] ?? []) as $line): ?><p><?= e((string) $line) ?></p><?php endforeach; ?></div></details><?php endforeach; ?></div><?php else: ?><div class="empty-state"><h2><?= e($copy('Матеріали ще готуються', 'Content is being prepared')) ?></h2><p><?= e($copy('Якщо маєш запитання, звернися до команди в Discord.', 'If you have a question, contact the team on Discord.')) ?></p><a class="button button-primary" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener noreferrer">Discord <?= icon('arrow-up-right') ?></a></div><?php endif; ?></div></section>

</div>
