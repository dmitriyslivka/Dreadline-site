<div class="atlas-inner atlas-404">
<?php
$isEnglish = ($locale ?? \Broken\Core\Locale::current()) === 'en';
$copy = static fn(string $uk, string $en): string => $isEnglish ? $en : $uk;
?>
<section class="section rm-error-page"><div class="shell"><span class="rm-error-number" aria-hidden="true">404</span><span class="rm-kicker">KRAI NETWORK</span><h1><?= e($title ?? $copy('Сторінку не знайдено', 'Page not found')) ?></h1><p><?= e($description ?? $copy('Можливо, посилання застаріло або адресу введено з помилкою.', 'The link may be out of date or the address may contain a typo.')) ?></p><div class="rm-actions"><a class="button button-primary" href="<?= e(path_url('/')) ?>"><?= e($copy('На головну', 'Go home')) ?> <?= icon('arrow-right') ?></a><a class="button button-ghost" href="<?= e(path_url('/servers')) ?>"><?= e($copy('Знайти сервер', 'Find a server')) ?></a></div></div></section>

</div>
