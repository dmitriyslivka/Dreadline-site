<div class="atlas-inner atlas-wiki">
<?php
use Broken\Core\Locale;
use Broken\Core\MonitoringService;
use Broken\Core\NetworkData;
use Broken\Core\RemasterContent;

$en = Locale::current() === 'en';
$minecraft = NetworkData::server('minecraft-anarchy-plus');
$minecraft = $minecraft ? (MonitoringService::getServerStatus('minecraft-anarchy-plus') ?? $minecraft) : [];
$address = RemasterContent::connection($minecraft);
$version = RemasterContent::serverVersion($minecraft);
$title = $en ? 'How to join KRAI — Minecraft connection guide & FAQ' : 'Як почати грати на KRAI — підключення Minecraft і FAQ';
$description = $en ? 'Join KRAI NETWORK: add the Minecraft server, check its status and find help. Access information for KRAI CITY and KRAI ZONE closed betas.' : 'Як підключитися до KRAI NETWORK: додати Minecraft-сервер, перевірити статус і знайти допомогу. Доступ до закритої бети KRAI CITY та KRAI ZONE.';
$faq = $en ? [
    ['q' => 'The server is not responding. What should I do?', 'a' => 'Check the address for extra spaces, then open the server card to check its status. If it is offline or in maintenance, look for an announcement on Discord.'],
    ['q' => 'I see an incompatible version error.', 'a' => 'Check the server version on its card. If the right client version is unclear, share the error text and your Minecraft version in Discord.'],
    ['q' => 'Can I join from Bedrock Edition?', 'a' => 'This guide covers Minecraft Java Edition. Ask the team on Discord about current Bedrock access.'],
    ['q' => 'How do I join KRAI CITY or KRAI ZONE?', 'a' => 'Both directions are in closed beta. Follow recruitment announcements on Discord. The team provides participants with connection requirements and any required content.'],
    ['q' => 'Where are the wipe dates and server changes?', 'a' => 'Confirmed changes and wipe announcements are published in the KRAI NETWORK Discord. Check announcements before a new session.'],
] : [
    ['q' => 'Сервер не відповідає. Що робити?', 'a' => 'Перевір адресу на зайві пробіли, потім відкрий картку сервера та перевір статус. Якщо він офлайн або на технічних роботах, шукай оголошення в Discord.'],
    ['q' => 'Бачу помилку несумісної версії.', 'a' => 'Перевір версію сервера в його картці. Якщо незрозуміло, який клієнт потрібен, надішли в Discord текст помилки та свою версію Minecraft.'],
    ['q' => 'Чи можна зайти з Bedrock Edition?', 'a' => 'Ця інструкція описує Minecraft Java Edition. Поточну доступність входу з Bedrock уточни в команди в Discord.'],
    ['q' => 'Як потрапити на KRAI CITY або KRAI ZONE?', 'a' => 'Обидва напрями перебувають у закритій беті. Стеж за оголошеннями про набір у Discord. Умови підключення та потрібний контент команда надає учасникам.'],
    ['q' => 'Де дізнатися про вайпи та зміни сервера?', 'a' => 'Підтверджені зміни й оголошення про вайпи публікуємо в Discord KRAI NETWORK. Перевір оголошення перед новою сесією.'],
];
$structuredType = 'WebPage';
$structuredData = ['name' => $title, 'description' => $description, 'url' => url('/wiki')];
$structuredSchemas = [RemasterContent::faqSchema($faq)];
$steps = $en ? [
    ['title' => 'Launch Minecraft Java Edition', 'text' => 'Open your Minecraft client. Check the current server card if you need version information before connecting.'],
    ['title' => 'Add the KRAI server', 'text' => 'Open Multiplayer → Add Server. Choose any server name and paste the address below into Server Address. Save the entry.'],
    ['title' => 'Join the world', 'text' => 'Select the saved server and press Join Server. Read the rules before playing; Discord is the place to ask if you get stuck.'],
] : [
    ['title' => 'Запусти Minecraft Java Edition', 'text' => 'Відкрий свій клієнт Minecraft. Якщо потрібна інформація про версію перед підключенням, перевір актуальну картку сервера.'],
    ['title' => 'Додай сервер KRAI', 'text' => 'Відкрий «Мережева гра → Додати сервер». Назву обери будь-яку, а в поле «Адреса сервера» встав адресу нижче. Збережи запис.'],
    ['title' => 'Заходь у світ', 'text' => 'Обери збережений сервер і натисни «Приєднатися». Перед грою переглянь правила; якщо щось не виходить, допоможемо в Discord.'],
];
?>
<section class="rm-section rc-hero"><div class="rm-shell">
    <div class="rc-hero-grid"><div class="rc-hero-copy"><span class="rm-kicker"><?= e($en ? 'GETTING STARTED' : 'ПЕРШИЙ КРОК') ?></span><h1 class="rm-title"><?= e($en ? 'How to join KRAI servers' : 'Як підключитися до серверів KRAI') ?></h1><p class="rm-lead"><?= e($en ? 'Start with Minecraft Anarchy Plus. Here is how to connect, check access to other games and get help.' : 'Почни з Minecraft Анархії Plus. Тут — як підключитися, перевірити доступ до інших ігор і знайти допомогу.') ?></p><?php if ($address !== ''): ?><div class="atlas-guide-quickstart"><span><?= e($en ? 'MINECRAFT JAVA · SERVER ADDRESS' : 'MINECRAFT JAVA · АДРЕСА СЕРВЕРА') ?></span><div class="rc-address"><code><?= e($address) ?></code><button class="rc-copy" type="button" data-copy="<?= e($address) ?>" aria-label="<?= e($en ? 'Copy Minecraft server address' : 'Скопіювати адресу Minecraft-сервера') ?>"><?= icon('copy') ?></button></div></div><?php endif; ?><div class="rm-actions"><a class="rm-button" href="#minecraft"><?= e($en ? 'Connect to Minecraft' : 'Підключитися до Minecraft') ?> <?= icon('arrow-right') ?></a><a class="rm-button rm-button--ghost" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener"><?= icon('discord-logo') ?> <?= e($en ? 'Get help' : 'Потрібна допомога') ?></a></div></div><figure class="rc-hero-art"><img src="<?= e(webp('assets/img/remaster/guide-arrival.webp')) ?>" srcset="<?= e(webp_srcset('assets/img/remaster/guide-arrival.webp')) ?>" sizes="(max-width: 850px) 94vw, 55vw" width="1672" height="941" alt="<?= e($en ? 'Illustration for the KRAI connection guide' : 'Ілюстрація до посібника з підключення до KRAI') ?>" fetchpriority="high"></figure></div>
    <nav class="rc-anchor-nav" aria-label="<?= e($en ? 'Guide sections' : 'Розділи інструкції') ?>"><a href="#minecraft">Minecraft</a><a href="#other-games"><?= e($en ? 'Other games' : 'Інші ігри') ?></a><a href="#help"><?= e($en ? 'Questions & help' : 'Запитання та допомога') ?></a></nav>
</div></section>
<section class="rm-section rc-compact-top" id="minecraft"><div class="rm-shell"><div class="rc-section-heading"><div><span class="rm-kicker">MINECRAFT JAVA EDITION</span><h2><?= e($en ? 'Three steps to Anarchy Plus' : 'Три кроки до Анархії Plus') ?></h2></div><a class="rc-subtle-link" href="<?= e(path_url('/servers/minecraft-anarchy-plus')) ?>"><?= e($en ? 'Check server status' : 'Перевірити статус') ?> <?= icon('arrow-right') ?></a></div>
    <ol class="rc-steps"><?php foreach ($steps as $index => $step): ?><li class="rm-card rc-feature"><span class="rc-number" aria-hidden="true"><?= e(sprintf('%02d', $index + 1)) ?></span><h3><?= e($step['title']) ?></h3><p><?= e($step['text']) ?></p><?php if ($index === 1 && $address !== ''): ?><div class="rc-address"><code><?= e($address) ?></code><button class="rc-copy" type="button" data-copy="<?= e($address) ?>" data-copy-label="<?= e($en ? 'Copied' : 'Скопійовано') ?>" aria-label="<?= e($en ? 'Copy server address' : 'Скопіювати адресу сервера') ?>"><?= icon('copy') ?></button></div><?php endif; ?></li><?php endforeach; ?></ol>
    <?php if ($version !== ''): ?><p class="rc-note"><?= icon('info') ?> <?= e($en ? 'Server version: ' : 'Версія сервера: ') ?><strong><?= e($version) ?></strong>. <?= e($en ? 'Ask on Discord if you need to confirm client compatibility.' : 'Сумісність своєї версії клієнта за потреби уточни в Discord.') ?></p><?php endif; ?>
</div></section>
<section class="rm-section" id="other-games"><div class="rm-shell"><div class="rc-section-heading"><div><span class="rm-kicker"><?= e($en ? 'MORE WORLDS' : 'ІНШІ СВІТИ') ?></span><h2><?= e($en ? 'KRAI CITY & KRAI ZONE' : 'KRAI CITY та KRAI ZONE') ?></h2></div><p><?= e($en ? 'Both projects are in closed beta. Access is arranged through the team.' : 'Обидва проєкти — у закритій беті. Доступ узгоджується з командою.') ?></p></div><div class="rc-related-grid"><?php foreach (['gmod-darkrp', 'dayz-stalker-rp'] as $modeSlug): $item = RemasterContent::mode($modeSlug); ?><a class="rm-card rc-related-card" href="<?= e(path_url('/servers/' . $item['server_slug'])) ?>"><img src="<?= e(webp($item['image'])) ?>" srcset="<?= e(webp_srcset($item['image'])) ?>" sizes="(max-width: 580px) 92vw, (max-width: 1080px) 44vw, 280px" width="720" height="405" loading="lazy" alt=""><div><span class="rm-kicker"><?= e($item['game']) ?> / <?= e(RemasterContent::statusLabel('beta')) ?></span><h3><?= e($item['name']) ?></h3><p><?= e($en ? 'Follow tester recruitment and connection instructions on Discord.' : 'Стеж за набором тестувальників та інструкціями підключення в Discord.') ?></p><span class="rc-subtle-link"><?= e($en ? 'Access details' : 'Деталі доступу') ?> <?= icon('arrow-right') ?></span></div></a><?php endforeach; ?></div></div></section>
<section class="rm-section" id="help"><div class="rm-shell rc-faq-layout"><div><span class="rm-kicker">FAQ</span><h2><?= e($en ? 'Something is not working?' : 'Щось не виходить?') ?></h2><p class="rm-muted"><?= e($en ? 'When asking for help, include the game, your client version and the error text. It helps us find the cause sooner.' : 'Коли просиш допомоги, вкажи гру, версію свого клієнта та текст помилки. Так швидше знайдемо причину.') ?></p><a class="rm-button rm-button--ghost" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener"><?= icon('discord-logo') ?> <?= e($en ? 'Open Discord' : 'Відкрити Discord') ?></a></div><div class="rc-faq"><?php foreach ($faq as $item): ?><details><summary><?= e($item['q']) ?><span aria-hidden="true">+</span></summary><p><?= e($item['a']) ?></p></details><?php endforeach; ?></div></div></section>

</div>
