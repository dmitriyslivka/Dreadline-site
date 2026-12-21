<div class="atlas-inner atlas-partners">
<?php

$isEnglish = ($locale ?? \Broken\Core\Locale::current()) === 'en';
$copy = static fn (string $uk, string $en): string => $isEnglish ? $en : $uk;
$partnerInvite = 'https://discord.gg/EFWyaHawhm';
$partnershipMail = 'mailto:' . site_support_email() . '?subject=' . rawurlencode($copy('Партнерство з KRAI NETWORK', 'KRAI NETWORK partnership'));

$tiers = [
    [
        'class' => 'bronze', 'name' => $copy('Бронза', 'Bronze'), 'art' => 'tier-scene-bronze-v2.webp', 'badge' => 'assets/img/atlas/partner-bronze.webp',
        'subtitle' => $copy('Старт для нових партнерів', 'A first step together'),
        'description' => $copy('Знайомство спільнот і базова присутність у мережі KRAI.', 'Introduce each other’s communities and establish a basic presence across KRAI.'),
        'features' => [$copy('Картка партнера на сайті', 'Partner profile on the website'), $copy('Пряме посилання на спільноту', 'Direct link to the community'), $copy('Обмін анонсами за згодою', 'Announcements by mutual agreement'), $copy('Участь у спільних активностях', 'Join shared activities')],
    ],
    [
        'class' => 'silver', 'name' => $copy('Срібло', 'Silver'), 'art' => 'tier-scene-silver-v2.webp', 'badge' => 'assets/img/atlas/partner-silver.webp',
        'subtitle' => $copy('Розширені можливості', 'More shared activity'),
        'description' => $copy('Більше спільних форматів для команд, медіа та спільнот.', 'Expanded visibility and shared formats for active communities.'),
        'features' => [$copy('Розміщення на сайті й у Discord', 'Placement on the website and Discord'), $copy('Розширені рекламні інтеграції', 'Expanded promotional integrations'), $copy('Спільні івенти й розіграші', 'Joint events and giveaways'), $copy('Пріоритетна координація', 'Priority coordination')],
    ],
    [
        'class' => 'gold', 'name' => $copy('Золото', 'Gold'), 'art' => 'tier-scene-gold-v2.webp', 'badge' => 'assets/img/atlas/partner-gold.webp',
        'subtitle' => $copy('Для активних спільнот', 'Active collaboration'),
        'description' => $copy('Координуємо серії спільних подій і помітні інтеграції.', 'Recurring campaigns, media integrations, and shared gaming events.'),
        'features' => [$copy('Преміум-розміщення на сайті', 'Featured placement on the website'), $copy('Спільні розіграші та івенти', 'Joint giveaways and events'), $copy('Розширене промо в мережі', 'Expanded promotion across the network'), $copy('Персональний контакт команди', 'A dedicated team contact')],
    ],
    [
        'class' => 'diamond', 'name' => $copy('Діамант', 'Diamond'), 'art' => 'tier-scene-diamond-v2.webp', 'badge' => 'assets/img/atlas/partner-diamond.webp',
        'subtitle' => $copy('Максимальні переваги', 'Strategic collaboration'),
        'description' => $copy('Індивідуальний план для довгострокових стратегічних партнерств.', 'A tailored collaboration plan for major communities and projects.'),
        'features' => [$copy('VIP-позиціонування в мережі', 'VIP positioning across the network'), $copy('Масштабні спільні кампанії', 'Large-scale joint campaigns'), $copy('Окремий план подій і промо', 'A dedicated events and promotion plan'), $copy('Регулярна координація команди', 'Regular team coordination')],
    ],
];

$benefits = [
    ['icon' => 'paper-plane-tilt', 'title' => $copy('Промо для своєї аудиторії', 'Promotion to relevant audiences'), 'text' => $copy('Допомагаємо знайомити гравців зі спільнотами, які їм справді цікаві.', 'Help players discover communities that genuinely fit their interests.')],
    ['icon' => 'globe', 'title' => $copy('Присутність у мережі', 'A place in the network'), 'text' => $copy('Профіль партнера з коротким описом, статусом і прямим посиланням.', 'A partner profile with a clear introduction, status, and direct link.')],
    ['icon' => 'gift', 'title' => $copy('Спільні події', 'Shared events'), 'text' => $copy('Розіграші, вечори спільної гри, перегляди та інші узгоджені активності.', 'Giveaways, community game nights, watch parties, and other agreed activities.')],
    ['icon' => 'users-three', 'title' => $copy('Підтримка спільноти', 'Community support'), 'text' => $copy('Знаходимо точки перетину між гравцями, творцями та командами.', 'Connect players, creators, and teams around shared interests.')],
    ['icon' => 'chart-line-up', 'title' => $copy('Розвиток охоплення', 'Grow together'), 'text' => $copy('Підбираємо формат взаємних згадок під аудиторії та теми обох сторін.', 'Match cross-promotion to both communities and their shared topics.')],
    ['icon' => 'heart', 'title' => $copy('Довгострокова взаємодія', 'Long-term collaboration'), 'text' => $copy('Починаємо з реалістичних домовленостей і розвиваємо їх разом.', 'Start with practical agreements and build on them together.')],
];

$criteria = [
    ['icon' => 'users-three', 'title' => $copy('Жива спільнота', 'An active community'), 'text' => $copy('Цінуємо участь людей, доброзичливе спілкування та регулярні активності.', 'We value real participation, welcoming conversation, and regular activity.')],
    ['icon' => 'game-controller', 'title' => $copy('Спільні інтереси', 'Shared interests'), 'text' => $copy('Ігри, творчість, медіа й українська геймерська культура.', 'Gaming, creativity, media, and Ukrainian gaming culture.')],
    ['icon' => 'shield-check', 'title' => $copy('Повага й правила', 'Respect and clear rules'), 'text' => $copy('Безпека учасників і прозорі правила важливі для обох спільнот.', 'Member safety and clear rules matter to both communities.')],
    ['icon' => 'chat-circle', 'title' => $copy('Готовність домовлятися', 'Ready to coordinate'), 'text' => $copy('Обговорюємо формат, строки, відповідальність і очікування до старту.', 'Agree on format, timing, responsibilities, and expectations before launch.')],
];
$partnerItems = (array) ($partners ?? []);
$knownTierKeys = array_column($tiers, 'class');
?>
<div class="rm-partners">
    <section class="rm-art-hero" aria-labelledby="partners-heading">
        <picture class="rm-art-hero__image"><source media="(max-width:760px)" srcset="<?= e(asset('assets/img/krai/partners/partners-hero-960.webp')) ?>"><img src="<?= e(asset('assets/img/krai/partners/partners-hero.webp')) ?>" width="1800" height="791" alt="" fetchpriority="high"></picture>
        <div class="shell rm-art-hero__copy">
            <span class="rm-kicker"><?= e($copy('СПІЛЬНОТИ · СЕРВЕРИ · АВТОРИ', 'COMMUNITIES · SERVERS · CREATORS')) ?></span>
            <h1 id="partners-heading"><?= e($copy('Партнерська програма', 'Partnership program')) ?> <span>KRAI NETWORK</span></h1>
            <p><?= e($copy('Знайомимо українські ігрові спільноти, проводимо спільні події та підтримуємо проєкти одне одного. Обери масштаб співпраці — конкретні кроки погодимо разом.', 'We introduce Ukrainian gaming communities, organise shared events, and support each other’s projects. Explore the partnership levels — we will agree on the practical steps together.')) ?></p>
            <div class="rm-actions"><a class="button button-primary" href="<?= e(path_url('/partners/application')) ?>"><?= e($copy('Стати партнером', 'Become a partner')) ?> <?= icon('arrow-right') ?></a><a class="button button-ghost" href="#partnership-levels"><?= e($copy('Порівняти рівні', 'Compare levels')) ?></a></div>
        </div>
    </section>

    <div class="shell"><nav class="atlas-chapter-nav" aria-label="<?= e($copy('Розділи партнерства', 'Partnership sections')) ?>"><a href="#partnership-levels"><?= e($copy('Чотири рівні', 'Four levels')) ?></a><a href="#collaboration-formats"><?= e($copy('Формати співпраці', 'Ways to collaborate')) ?></a><a href="#our-partners"><?= e($copy('Наші партнери', 'Our partners')) ?></a><a href="#partnership-fit"><?= e($copy('Чи підходимо одне одному', 'A good fit?')) ?></a></nav></div>
    <section class="section" id="partnership-levels" aria-labelledby="partners-levels-heading">
        <div class="shell">
            <div class="rm-section-heading"><span class="rm-kicker"><?= e($copy('ЧОТИРИ РІВНІ СПІВПРАЦІ', 'FOUR PARTNERSHIP LEVELS')) ?></span><h2 id="partners-levels-heading"><?= e($copy('Що дає кожен статус', 'What each level offers')) ?></h2><p><?= e($copy('Від першого знайомства спільнот до спільного плану подій і промо. Рівень позначає формат співпраці, який ми узгоджуємо з партнером.', 'From introducing our communities to a shared events and promotion plan. Each level describes a partnership format agreed with the partner.')) ?></p></div>
            <div class="rm-tier-grid">
                <?php foreach ($tiers as $index => $tier): ?>
                <article class="rm-tier-card rm-tier-card--<?= e($tier['class']) ?>" data-partner-tier="<?= e($tier['class']) ?>">
                    <div class="rm-tier-visual">
                        <picture class="rm-tier-scene"><source media="(max-width:600px)" srcset="<?= e(asset('assets/img/krai/partners/tier-scene-' . $tier['class'] . '-mobile-v2.webp')) ?>"><img src="<?= e(asset('assets/img/krai/partners/' . $tier['art'])) ?>" width="640" height="427" loading="lazy" alt=""></picture>
                        <img class="rm-tier-badge" src="<?= e(asset($tier['badge'])) ?>" srcset="<?= e(webp_srcset($tier['badge'])) ?>" sizes="150px" width="360" height="360" loading="lazy" alt="<?= e($copy('Бейдж партнера: ', 'Partner badge: ') . $tier['name']) ?>">
                    </div>
                    <div class="rm-tier-body"><span class="rm-tier-subtitle"><?= e($tier['subtitle']) ?></span><h3><?= e($tier['name']) ?></h3><p class="rm-tier-description"><?= e($tier['description']) ?></p><ul class="rm-tier-features"><?php foreach ($tier['features'] as $feature): ?><li data-partner-feature><?= icon('check-circle') ?><span><?= e($feature) ?></span></li><?php endforeach; ?></ul></div>
                </article>
                <?php endforeach; ?>
            </div>
            <p class="rm-data-note rm-partner-program-note"><?= icon('info') ?><span><?= e($copy('Це можливі формати, а не автоматичний пакет послуг чи гарантоване охоплення. Конкретні розміщення, активності та строки погоджуємо окремо до початку співпраці.', 'These are possible formats, not an automatic service package or guaranteed audience reach. Placements, activities, and timing are agreed individually before collaboration begins.')) ?></span></p>
        </div>
    </section>

    <section class="section rm-partners-formats" id="collaboration-formats" aria-labelledby="partners-formats-heading"><div class="shell">
        <div class="rm-section-heading"><span class="rm-kicker"><?= e($copy('ШІСТЬ ФОРМАТІВ ВЗАЄМОДІЇ', 'SIX WAYS TO COLLABORATE')) ?></span><h2 id="partners-formats-heading"><?= e($copy('Що дає партнерство', 'What partnership offers')) ?></h2></div>
        <div class="rm-partner-formats"><?php foreach ($benefits as $benefit): ?><article class="rm-partner-format" data-partner-format><span class="rm-partner-format__icon"><?= icon($benefit['icon']) ?></span><div><h3><?= e($benefit['title']) ?></h3><p><?= e($benefit['text']) ?></p></div></article><?php endforeach; ?></div>
    </div></section>

    <section class="section" id="our-partners" aria-labelledby="our-partners-heading"><div class="shell">
        <div class="rm-section-heading"><span class="rm-kicker"><?= e($copy('СПІЛЬНОТИ ПОРУЧ', 'OUR COMMUNITY CONNECTIONS')) ?></span><h2 id="our-partners-heading"><?= e($copy('Партнери KRAI NETWORK', 'KRAI NETWORK partners')) ?></h2></div>
        <div class="rm-partner-layout">
            <article class="rm-partner-card" data-current-partner-tier="bronze"><div class="rm-partner-cover"><picture><source media="(max-width:620px)" srcset="<?= e(asset('assets/img/krai/partners/ugc-banner-640.webp')) ?>"><img class="rm-partner-banner" src="<?= e(asset('assets/img/krai/partners/ugc-banner.webp')) ?>" width="1200" height="450" loading="lazy" alt=""></picture><span class="rm-partner-level"><img src="<?= e(asset('assets/img/atlas/partner-bronze.webp')) ?>" width="360" height="360" loading="lazy" alt=""><span><?= e($copy('Партнер · Бронза', 'Partner · Bronze')) ?></span></span></div><div class="rm-partner-body"><img class="rm-partner-avatar" src="<?= e(asset('assets/img/krai/partners/ugc-avatar-controller.webp')) ?>" width="112" height="112" loading="lazy" alt="Ukrainian Gamers Community"><span class="rm-kicker"><?= e($copy('ІГРОВА СПІЛЬНОТА · DISCORD', 'GAMING COMMUNITY · DISCORD')) ?></span><h3>Ukrainian Gamers Community</h3><p><?= e($copy('Українська геймерська спільнота для пошуку тіммейтів, спілкування, спільних переглядів і нових знайомств.', 'A Ukrainian gaming community for finding teammates, chatting, watching together, and meeting new people.')) ?></p><a class="button button-primary" href="<?= e($partnerInvite) ?>" target="_blank" rel="noopener noreferrer"><?= e($copy('Долучитися до Discord', 'Join the Discord')) ?> <?= icon('arrow-up-right') ?></a></div></article>
            <aside class="rm-card rm-partner-invite"><img src="<?= e(asset('assets/img/krai/partners/krai-partner-mark-v2.webp')) ?>" width="180" height="180" loading="lazy" alt=""><span class="rm-kicker"><?= e($copy('ЗРОБІМО ЩОСЬ РАЗОМ', 'LET’S CREATE TOGETHER')) ?></span><h3><?= e($copy('Наступним партнером можеш стати ти', 'Your community could be next')) ?></h3><p><?= e($copy('Розвиваєш спільноту, ігровий сервер або створюєш контент? Розкажи про свій проєкт і те, що хочеш реалізувати разом.', 'Building a community, running a game server, or creating content? Tell us about your project and what you would like to create together.')) ?></p><a class="text-link" href="<?= e(path_url('/partners/application')) ?>"><?= e($copy('Обговорити партнерство', 'Discuss a partnership')) ?> <?= icon('arrow-right') ?></a></aside>
        </div>
        <?php foreach ($partnerItems as $partner):
            if (stripos((string) ($partner['name'] ?? ''), 'Ukrainian Gamers Community') !== false) { continue; }
            $links = (array) ($partner['links'] ?? []); $partnerTier = localized($partner, 'tier'); $tierKey = (string) ($partner['tier_slug'] ?? '');
            $linkLabels = ['website' => $copy('Сайт', 'Website'), 'discord' => 'Discord', 'youtube' => 'YouTube', 'twitch' => 'Twitch', 'telegram' => 'Telegram', 'other' => $copy('Посилання', 'Link')];
        ?><article class="rm-card rm-additional-partner"><?php if (!empty($partner['logo']['src'])): ?><img src="<?= e(asset($partner['logo']['src'])) ?>" width="96" height="96" loading="lazy" alt="<?= e($partner['logo']['alt'] ?? '') ?>"><?php endif; ?><div><?php if ($partnerTier !== ''): ?><span class="rm-partner-db-tier"><?php if (in_array($tierKey, $knownTierKeys, true)): ?><img src="<?= e(asset('assets/img/atlas/partner-' . $tierKey . '.webp')) ?>" width="360" height="360" loading="lazy" alt=""><?php endif; ?><?= e($partnerTier) ?></span><?php endif; ?><h3><?= e($partner['name'] ?? '') ?></h3><p><?= e(localized($partner, 'short_description')) ?></p><div class="rm-actions"><?php foreach ($links as $key => $partnerUrl): if (!is_string($partnerUrl) || !preg_match('~^https?://~i', $partnerUrl)) { continue; } ?><a class="text-link" href="<?= e($partnerUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($linkLabels[$key] ?? $copy('Відвідати', 'Visit')) ?> <?= icon('arrow-up-right') ?></a><?php endforeach; ?></div></div></article><?php endforeach; ?>
    </div></section>

    <section class="section rm-partners-criteria" id="partnership-fit" aria-labelledby="partner-criteria-heading"><div class="shell">
        <div class="rm-section-heading"><span class="rm-kicker"><?= e($copy('ЩО ВАЖЛИВО ДЛЯ ОБОХ СТОРІН', 'WHAT MATTERS TO BOTH SIDES')) ?></span><h2 id="partner-criteria-heading"><?= e($copy('Кому підходить партнерство', 'Who partnership is for')) ?></h2></div>
        <div class="rm-partner-criteria"><?php foreach ($criteria as $criterion): ?><article data-partner-criterion><span><?= icon($criterion['icon']) ?></span><h3><?= e($criterion['title']) ?></h3><p><?= e($criterion['text']) ?></p></article><?php endforeach; ?></div>
        <aside class="rm-contact-strip"><div><h2><?= e($copy('Почнемо зі знайомства', 'Let’s start with an introduction')) ?></h2><p><?= e($copy('Надішли назву й посилання на свій проєкт, коротко розкажи про спільноту та бажаний формат. Умови, строки й відповідальність узгодимо до старту.', 'Send your project name and links, a short community introduction, and the format you have in mind. We will agree on terms, timing, and responsibilities before starting.')) ?></p></div><div class="rm-partner-contact-actions"><a class="button button-primary" href="<?= e(path_url('/partners/application')) ?>"><?= e($copy('Стати партнером', 'Become a partner')) ?> <?= icon('arrow-right') ?></a><a class="text-link" href="<?= e($partnershipMail) ?>"><?= e($copy('Написати на email', 'Contact us by email')) ?></a><a class="text-link" href="<?= e(discord_invite_url()) ?>" target="_blank" rel="noopener noreferrer"><?= icon('discord-logo') ?> <?= e($copy('Або напиши в Discord', 'Or contact us on Discord')) ?></a></div></aside>
    </div></section>
</div>

</div>
