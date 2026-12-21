<div class="atlas-inner atlas-server">
<?php
use Broken\Core\Locale;
use Broken\Core\RemasterContent;

$en = Locale::current() === 'en';
$server = [...(array) ($server ?? []), ...(array) ($monitoringStatus ?? [])];
$copy = RemasterContent::serverMode((string) ($server['slug'] ?? ''));
$name = $copy['name'] ?? localized($server, 'name');
$lead = $copy['lead'] ?? localized($server, 'description');
$beta = ($copy['phase'] ?? '') === 'beta' || ($server['status'] ?? '') === 'beta';
$serverStatus = RemasterContent::serverStatus($server, $beta ? 'beta' : 'public');
$connection = $beta ? '' : RemasterContent::connection($server);
$version = RemasterContent::serverVersion($server);
$live = ($server['source'] ?? '') === 'live' && empty($server['stale']);
$online = $live && is_numeric($server['online'] ?? null) ? (int) $server['online'] : null;
$maximum = $live && is_numeric($server['max'] ?? null) && (int) $server['max'] > 0 ? (int) $server['max'] : null;
$title = $name . ($en ? ' — status & connection | KRAI' : ' — статус і підключення | KRAI');
$description = $en ? 'Current status and connection information for ' . $name . ' at KRAI NETWORK. Check access, server details and the getting started guide.' : 'Поточний статус і підключення до ' . $name . ' у KRAI NETWORK. Перевір доступ, дані сервера та інструкцію для першого входу.';
$structuredType = 'WebPage';
$structuredData = ['name' => $title, 'description' => $description, 'url' => url('/servers/' . ($server['slug'] ?? ''))];
$structuredSchemas = [];
$heroImage = $copy['image'] ?? $server['image'] ?? 'assets/img/krai/network-hero.png';
?>
<section class="rm-section rc-hero"><div class="rm-shell">
    <nav class="rc-breadcrumbs" aria-label="<?= e($en ? 'Breadcrumbs' : 'Навігація') ?>"><a href="<?= e(path_url('/servers')) ?>"><?= e($en ? 'Servers' : 'Сервери') ?></a><span aria-hidden="true">/</span><span><?= e($name) ?></span></nav>
    <div class="rc-hero-grid"><div class="rc-hero-copy"><span class="rm-kicker"><?= e($server['game'] ?? 'KRAI NETWORK') ?> / <?= e($en ? 'SERVER' : 'СЕРВЕР') ?></span><span class="rm-status rc-status" data-state="<?= e($serverStatus) ?>"><?= e(RemasterContent::statusLabel($serverStatus)) ?></span><h1 class="rm-title"><?= e($name) ?></h1><p class="rm-lead"><?= e($lead) ?></p>
        <div class="rm-actions"><?php if ($connection !== ''): ?><button class="rm-button" type="button" data-copy="<?= e($connection) ?>" data-copy-label="<?= e($en ? 'Address copied' : 'Адресу скопійовано') ?>"><?= icon('copy') ?> <?= e($en ? 'Copy address' : 'Скопіювати адресу') ?></button><a class="rm-button rm-button--ghost" href="<?= e(path_url('/wiki')) ?>"><?= e($en ? 'Connection guide' : 'Як підключитися') ?> <?= icon('arrow-right') ?></a><?php else: ?><a class="rm-button" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener"><?= icon('discord-logo') ?> <?= e($en ? 'Announcements on Discord' : 'Оголошення в Discord') ?></a><?php endif; ?></div>
    </div><figure class="rc-hero-art"><img src="<?= e(webp($heroImage)) ?>" srcset="<?= e(webp_srcset($heroImage)) ?>" sizes="(max-width: 850px) 94vw, 55vw" width="1672" height="941" fetchpriority="high" alt="<?= e(($en ? 'World illustration: ' : 'Ілюстрація світу: ') . $name) ?>"></figure></div>
<nav class="atlas-chapter-nav" aria-label="<?= e($en ? 'Server sections' : 'Розділи сервера') ?>"><a href="#connection"><?= e($en ? 'Connection' : 'Підключення') ?></a><a href="#current-status"><?= e($en ? 'Current status' : 'Поточний стан') ?></a><a href="#before-playing"><?= e($en ? 'Before you play' : 'Перед грою') ?></a></nav></div></section>
<section class="rm-section rc-compact-top" id="connection"><div class="rm-shell rc-detail-layout">
    <div class="rm-card rc-server-panel"><span class="rm-kicker"><?= e($en ? 'CONNECTION' : 'ПІДКЛЮЧЕННЯ') ?></span><h2><?= e($beta ? ($en ? 'Access through closed beta' : 'Доступ через закриту бету') : ($en ? 'Your next step' : 'Твій наступний крок')) ?></h2>
        <?php if ($connection !== ''): ?><div class="rc-address"><code><?= e($connection) ?></code><button type="button" class="rc-copy" data-copy="<?= e($connection) ?>" data-copy-label="<?= e($en ? 'Copied' : 'Скопійовано') ?>" aria-label="<?= e($en ? 'Copy server address' : 'Скопіювати адресу сервера') ?>"><?= icon('copy') ?></button></div><p><?= e($en ? 'In Minecraft Java Edition, open Multiplayer → Add Server and paste this address.' : 'У Minecraft Java Edition відкрий «Мережева гра → Додати сервер» і встав цю адресу.') ?></p><?php else: ?><p><?= e($beta ? ($en ? 'There is no public address. The team shares participation requirements and connection details with testers on Discord.' : 'Публічної адреси немає. Умови участі й деталі підключення команда повідомляє тестувальникам у Discord.') : ($en ? 'A public connection address is currently unavailable. Check the announcements on Discord.' : 'Публічна адреса підключення зараз недоступна. Перевір оголошення в Discord.')) ?></p><?php endif; ?>
        <dl class="rc-specs"><div><dt><?= e($en ? 'Game' : 'Гра') ?></dt><dd><?= e($server['game'] ?? '—') ?></dd></div><div><dt><?= e($en ? 'Access' : 'Доступ') ?></dt><dd><?= e($beta ? ($en ? 'Closed beta participants' : 'Учасники закритої бети') : ($connection !== '' ? ($en ? 'Public address' : 'Публічна адреса') : ($en ? 'Check announcements' : 'Перевір оголошення'))) ?></dd></div><?php if (!$beta): ?><div><dt><?= e($en ? 'Server version' : 'Версія сервера') ?></dt><dd><?= e($version !== '' ? $version : ($en ? 'Check before joining' : 'Уточни перед входом')) ?></dd></div><?php endif; ?></dl>
        <?php if (!$beta): ?><p class="rc-fine-print"><?= e($en ? 'For client compatibility and wipe announcements, check Discord. A server version alone does not list every compatible client.' : 'Сумісність клієнта й оголошення про вайпи уточнюй у Discord. Версія сервера сама по собі не визначає всі сумісні клієнти.') ?></p><?php endif; ?>
    </div>
    <aside class="rm-card rc-server-panel" id="current-status"><span class="rm-kicker"><?= e($en ? 'RIGHT NOW' : 'ЗАРАЗ') ?></span><h2><?= e($en ? 'Server status' : 'Статус сервера') ?></h2><span class="rm-status rc-status" data-state="<?= e($serverStatus) ?>"><?= e(RemasterContent::statusLabel($serverStatus)) ?></span>
        <?php if (!$beta && $live): ?><dl class="rc-specs"><div><dt><?= e($en ? 'Players online' : 'Гравців онлайн') ?></dt><dd><?= e($online !== null ? (string) $online . ($maximum !== null ? ' / ' . $maximum : '') : '—') ?></dd></div><?php if (is_numeric($server['ping'] ?? null)): ?><div><dt>Ping</dt><dd><?= e((string) $server['ping']) ?> <?= e($en ? 'ms' : 'мс') ?></dd></div><?php endif; ?></dl><?php elseif (!$beta): ?><p><?= e($en ? 'A fresh server response is unavailable. Check Discord announcements if you cannot connect.' : 'Свіжої відповіді сервера немає. Якщо не вдається зайти, перевір оголошення в Discord.') ?></p><?php else: ?><p><?= e($en ? 'The mode is being tested. Testing access and changes are announced by the team.' : 'Режим проходить тестування. Про доступ і зміни повідомляє команда.') ?></p><?php endif; ?>
        <?php if (!$beta && !empty($server['checked_at'])): ?><p class="rc-fine-print"><?= e($en ? 'Last response' : 'Остання відповідь') ?>: <time datetime="<?= e((string) $server['checked_at']) ?>"><?= e((string) $server['checked_at']) ?></time></p><?php endif; ?>
        <a class="rc-subtle-link" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener"><?= e($en ? 'Ask the community' : 'Запитати спільноту') ?> <?= icon('arrow-right') ?></a>
    </aside>
</div></section>
<section class="rm-section" id="before-playing"><div class="rm-shell rc-next-links"><?php if ($copy): ?><a class="rm-card" href="<?= e(path_url('/modes/' . $copy['slug'])) ?>"><span class="rm-kicker"><?= e($en ? 'THE MODE' : 'ПРО РЕЖИМ') ?></span><h2><?= e($en ? 'Is this your kind of game?' : 'Це твій формат гри?') ?></h2><p><?= e($copy['tagline']) ?></p><span class="rc-subtle-link"><?= e($en ? 'Explore ' . $name : 'Дізнатися про ' . $name) ?> <?= icon('arrow-right') ?></span></a><?php endif; ?><a class="rm-card" href="<?= e(path_url('/rules')) ?>"><span class="rm-kicker"><?= e($en ? 'BEFORE YOU PLAY' : 'ПЕРЕД ГРОЮ') ?></span><h2><?= e($en ? 'Read the rules' : 'Переглянь правила') ?></h2><p><?= e($en ? 'Know the community rules and how to ask for help.' : 'Дізнайся правила спільноти та як звернутися по допомогу.') ?></p><span class="rc-subtle-link"><?= e($en ? 'Open rules' : 'Відкрити правила') ?> <?= icon('arrow-right') ?></span></a></div></section>

</div>
