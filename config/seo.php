<?php

declare(strict_types=1);

/**
 * Search landing pages are intentionally kept separate from the visual copy
 * of the home page. Each page targets one clear search intent and links to
 * real KRAI pages instead of creating thin keyword-only URLs.
 */
return [
    'minecraft-servers-ukraine' => [
        'image' => 'assets/img/krai/minecraft-anarchy-plus.png',
        'server_slugs' => ['minecraft-anarchy-plus'],
        'mode_slugs' => ['minecraft-anarchy-plus'],
        'uk' => [
            'title' => 'Український Minecraft сервер Анархія Plus',
            'description' => 'KRAI MC — український Minecraft сервер у режимі Анархія Plus: рейди баз, клани, рейтинг, кастомні предмети та щомісячний вайп.',
            'eyebrow' => 'MINECRAFT / УКРАЇНА / АНАРХІЯ PLUS',
            'heading' => 'Український Minecraft сервер, де кожен сезон має значення.',
            'intro' => 'KRAI MC — напрям KRAI NETWORK для гравців, яким потрібні не порожні обіцянки, а зрозумілий ризик, боротьба за ресурси та власна історія у світі Minecraft.',
            'facts' => [
                ['label' => 'Режим', 'value' => 'Анархія Plus', 'icon' => 'cube'],
                ['label' => 'Формат', 'value' => 'Java', 'icon' => 'game-controller'],
                ['label' => 'Фокус', 'value' => 'Рейди та клани', 'icon' => 'crosshair'],
                ['label' => 'Сезон', 'value' => 'Щомісячний вайп', 'icon' => 'calendar'],
            ],
            'sections' => [
                ['eyebrow' => '01 / ОСНОВА РЕЖИМУ', 'title' => 'Анархія з реальним ризиком', 'text' => 'Будуй базу, захищай ресурси приват-ядром і вирішуй, коли варто ризикнути. Жодна підготовка не гарантує спокою назавжди: для рейдів існують ТНТ: Заряд I та ТНТ: Заряд II.'],
                ['eyebrow' => '02 / КОНКУРЕНЦІЯ', 'title' => 'Клани, рейтинг і нагороди', 'text' => 'Гравці та клани змагаються за перші місця протягом вайпу. Наприкінці сезону особистий рейтинг і кланова таблиця отримують окремі нагороди.'],
                ['eyebrow' => '03 / ПРОГРЕСІЯ', 'title' => 'Більше шляхів до розвитку', 'text' => 'Кастомні предмети, зачарування, власна економіка та події у відкритому світі створюють різні способи розвиватися — через торгівлю, ризик, бій або командну гру.'],
            ],
            'faq_title' => 'Поширені запитання про Minecraft сервер',
            'faq' => [
                ['q' => 'Який режим у KRAI MC?', 'a' => 'KRAI MC — Minecraft Анархія Plus із рейдами баз, приват-ядрами, клановим рейтингом, кастомними предметами та щомісячним вайпом.'],
                ['q' => 'Як відбуваються рейди баз?', 'a' => 'Захист створюється приват-ядром, але база не є недоторканною. Для рейдів передбачені ТНТ: Заряд I та ТНТ: Заряд II.'],
                ['q' => 'Коли буде вайп?', 'a' => 'Цикл режиму — щомісячний. Точну дату наступного вайпу та умови сезону команда оголошує в Discord.'],
                ['q' => 'Де знайти IP та актуальний статус?', 'a' => 'Сторінка сервера та актуальні оголошення KRAI NETWORK містять тільки підтверджені дані. Перед запуском перевіряй сторінку сервера й Discord.'],
            ],
            'related_title' => 'Дивись далі',
            'related' => [
                ['label' => 'Детально про Анархію Plus', 'path' => '/modes/minecraft-anarchy-plus'],
                ['label' => 'Сторінка сервера KRAI MC', 'path' => '/servers/minecraft-anarchy-plus'],
                ['label' => 'Моніторинг мережі', 'path' => '/monitoring'],
            ],
            'cta' => 'Перейти до сервера',
        ],
        'en' => [
            'title' => 'Ukrainian Minecraft Anarchy Plus server',
            'description' => 'KRAI MC is a Ukrainian Minecraft Anarchy Plus server with base raids, clans, rankings, custom items and a monthly wipe.',
            'eyebrow' => 'MINECRAFT / UKRAINE / ANARCHY PLUS',
            'heading' => 'A Ukrainian Minecraft server where every season matters.',
            'intro' => 'KRAI MC is a KRAI NETWORK direction for players who want clear risk, resource competition and their own story in a Minecraft world.',
            'facts' => [
                ['label' => 'Mode', 'value' => 'Anarchy Plus', 'icon' => 'cube'],
                ['label' => 'Format', 'value' => 'Java', 'icon' => 'game-controller'],
                ['label' => 'Focus', 'value' => 'Raids and clans', 'icon' => 'crosshair'],
                ['label' => 'Season', 'value' => 'Monthly wipe', 'icon' => 'calendar'],
            ],
            'sections' => [
                ['eyebrow' => '01 / THE CORE', 'title' => 'Anarchy with real risk', 'text' => 'Build a base, protect resources with a private core and decide when to take a risk. TNT: Charge I and TNT: Charge II are available for raids.'],
                ['eyebrow' => '02 / COMPETITION', 'title' => 'Clans, rankings and rewards', 'text' => 'Players and clans compete for the top places throughout the wipe. Personal and clan rankings have separate end-of-season rewards.'],
                ['eyebrow' => '03 / PROGRESSION', 'title' => 'More ways to progress', 'text' => 'Custom items, enchantments, an own economy and open-world events create different paths through trade, risk, combat and teamwork.'],
            ],
            'faq_title' => 'Minecraft server FAQ',
            'faq' => [
                ['q' => 'What mode is KRAI MC?', 'a' => 'KRAI MC is a Minecraft Anarchy Plus server with base raids, private cores, clan rankings, custom items and a monthly wipe.'],
                ['q' => 'How do base raids work?', 'a' => 'A private core protects a base, but it is not untouchable. Raids use TNT: Charge I and TNT: Charge II.'],
                ['q' => 'Where can I find the current status?', 'a' => 'The KRAI NETWORK server page and Discord publish confirmed launch and status information.'],
            ],
            'related_title' => 'Explore KRAI NETWORK',
            'related' => [
                ['label' => 'About Anarchy Plus', 'path' => '/modes/minecraft-anarchy-plus'],
                ['label' => 'KRAI MC server page', 'path' => '/servers/minecraft-anarchy-plus'],
                ['label' => 'Network monitoring', 'path' => '/monitoring'],
            ],
            'cta' => 'Open server page',
        ],
    ],
    'garrys-mod-server-ukraine' => [
        'image' => 'assets/img/krai/servers/krai-city.jpg',
        'server_slugs' => ['gmod-krai-city'],
        'mode_slugs' => ['gmod-darkrp'],
        'uk' => [
            'title' => 'Garry’s Mod сервер Україна — KRAI City RP',
            'description' => 'KRAI City — український Garry’s Mod RP сервер із міськими історіями, ролями, подіями та підготовкою до ЗБТ.',
            'eyebrow' => 'GARRY’S MOD / УКРАЇНА / RP',
            'heading' => 'Garry’s Mod сервер, де місто створюють гравці.',
            'intro' => 'KRAI City — рольова пісочниця Garry’s Mod про міські конфлікти, ролі та сцени, які народжуються прямо під час гри. Сервер готується до ЗБТ.',
            'facts' => [
                ['label' => 'Гра', 'value' => 'Garry’s Mod', 'icon' => 'game-controller'],
                ['label' => 'Режим', 'value' => 'RP / Sandbox', 'icon' => 'cube'],
                ['label' => 'Статус', 'value' => 'ЗБТ', 'icon' => 'calendar'],
                ['label' => 'Регіон', 'value' => 'Україна', 'icon' => 'map-trifold'],
            ],
            'sections' => [
                ['eyebrow' => '01 / МІСЬКІ ІСТОРІЇ', 'title' => 'Ролі, сцени та власні правила', 'text' => 'KRAI City розвивається навколо живої взаємодії: гравці обирають ролі, будують сцени, створюють конфлікти та наповнюють місто власними історіями.'],
                ['eyebrow' => '02 / ПІСОЧНИЦЯ', 'title' => 'Фізика та простір для гри', 'text' => 'Формат Garry’s Mod дає місце для пропів, експериментів і нестандартних сценаріїв — від спокійної міської сцени до великої події.'],
                ['eyebrow' => '03 / СТАТУС', 'title' => 'Сервер готується до ЗБТ', 'text' => 'Поточний статус — ЗБТ. Адреса підключення прихована до оголошення умов тестування; стеж за оновленнями KRAI NETWORK у Discord.'],
            ],
            'faq_title' => 'Поширені запитання про KRAI City',
            'faq' => [
                ['q' => 'Що таке KRAI City?', 'a' => 'KRAI City — майбутній український Garry’s Mod RP сервер KRAI NETWORK із міськими ролями та історіями гравців.'],
                ['q' => 'Що означає статус ЗБТ?', 'a' => 'ЗБТ означає закрите бета-тестування. Сервер уже готується до тесту, але умови та доступ оголосять окремо.'],
                ['q' => 'Де дізнатися про старт?', 'a' => 'Актуальні анонси тестування та умови доступу публікуються в Discord KRAI NETWORK.'],
            ],
            'related_title' => 'Дивись далі',
            'related' => [
                ['label' => 'Сторінка KRAI City', 'path' => '/servers/gmod-krai-city'],
                ['label' => 'Усі сервери мережі', 'path' => '/servers'],
                ['label' => 'Приєднатися до Discord', 'path' => 'https://dsc.gg/krainw'],
            ],
            'cta' => 'Відкрити сторінку KRAI City',
        ],
        'en' => [
            'title' => 'Garry’s Mod server in Ukraine — KRAI City RP',
            'description' => 'KRAI City is a Ukrainian Garry’s Mod RP server with city stories, roles, events and closed beta preparation.',
            'eyebrow' => 'GARRY’S MOD / UKRAINE / RP',
            'heading' => 'A Garry’s Mod server where players build the city.',
            'intro' => 'KRAI City is a Garry’s Mod roleplay sandbox about city conflicts, roles and scenes created during play. The server is preparing for closed beta.',
            'facts' => [
                ['label' => 'Game', 'value' => 'Garry’s Mod', 'icon' => 'game-controller'],
                ['label' => 'Mode', 'value' => 'RP / Sandbox', 'icon' => 'cube'],
                ['label' => 'Status', 'value' => 'Closed beta', 'icon' => 'calendar'],
                ['label' => 'Region', 'value' => 'Ukraine', 'icon' => 'map-trifold'],
            ],
            'sections' => [
                ['eyebrow' => '01 / CITY STORIES', 'title' => 'Roles, scenes and player-made rules', 'text' => 'KRAI City is built around live interaction: players choose roles, create scenes, start conflicts and fill the city with their own stories.'],
                ['eyebrow' => '02 / SANDBOX', 'title' => 'Physics and room to play', 'text' => 'The Garry’s Mod format leaves space for props, experiments and unexpected scenarios, from a quiet city scene to a large event.'],
                ['eyebrow' => '03 / STATUS', 'title' => 'Preparing for closed beta', 'text' => 'The current status is closed beta preparation. Connection details will be published with the testing conditions.'],
            ],
            'faq_title' => 'KRAI City FAQ',
            'faq' => [
                ['q' => 'What is KRAI City?', 'a' => 'KRAI City is an upcoming Ukrainian Garry’s Mod RP server by KRAI NETWORK with city roles and player-made stories.'],
                ['q' => 'What does closed beta mean?', 'a' => 'The server is preparing for a closed test. Access conditions and the start announcement will be published separately.'],
                ['q' => 'Where are announcements posted?', 'a' => 'Follow KRAI NETWORK on Discord for testing updates and access details.'],
            ],
            'related_title' => 'Explore KRAI NETWORK',
            'related' => [
                ['label' => 'KRAI City server page', 'path' => '/servers/gmod-krai-city'],
                ['label' => 'All network servers', 'path' => '/servers'],
                ['label' => 'Join Discord', 'path' => 'https://dsc.gg/krainw'],
            ],
            'cta' => 'Open KRAI City page',
        ],
    ],
    'dayz-stalker-rp-ukraine' => [
        'image' => 'assets/img/krai/servers/krai-zone.jpg',
        'server_slugs' => ['dayz-krai-zone'],
        'mode_slugs' => ['dayz-stalker-rp'],
        'uk' => [
            'title' => 'DayZ Stalker RP сервер Україна — KRAI ZONE',
            'description' => 'KRAI ZONE — український DayZ Stalker RP сервер про Зону, мутантів, аномалії, артефакти та небезпечні експедиції.',
            'eyebrow' => 'DAYZ / STALKER RP / УКРАЇНА',
            'heading' => 'DayZ сервер про Зону, мутантів і артефакти.',
            'intro' => 'KRAI ZONE — сталкерська історія KRAI NETWORK на базі DayZ. Тут головне не просто вижити, а дослідити Зону, повернутися з артефактом і не втратити себе на небезпечному маршруті.',
            'facts' => [
                ['label' => 'Гра', 'value' => 'DayZ', 'icon' => 'game-controller'],
                ['label' => 'Режим', 'value' => 'Stalker RP', 'icon' => 'crosshair'],
                ['label' => 'Світ', 'value' => 'Зона', 'icon' => 'map-trifold'],
                ['label' => 'Статус', 'value' => 'ЗБТ', 'icon' => 'calendar'],
            ],
            'sections' => [
                ['eyebrow' => '01 / ВИЖИВАННЯ', 'title' => 'Зона не пробачає помилок', 'text' => 'Небезпечні маршрути, обмежені ресурси та зустрічі з мутантами змушують планувати кожен вихід. У Зоні навіть коротка експедиція має ціну.'],
                ['eyebrow' => '02 / ДОСЛІДЖЕННЯ', 'title' => 'Аномалії та пошук артефактів', 'text' => 'Гравці досліджують небезпечні локації, шукають артефакти та вирішують, чи варта знахідка ризику.'],
                ['eyebrow' => '03 / СТАТУС', 'title' => 'KRAI ZONE готується до ЗБТ', 'text' => 'Сервер працює у форматі підготовки до ЗБТ. Умови тестування та деталі підключення команда оголосить через офіційні канали KRAI NETWORK.'],
            ],
            'faq_title' => 'Поширені запитання про KRAI ZONE',
            'faq' => [
                ['q' => 'Що таке KRAI ZONE?', 'a' => 'KRAI ZONE — DayZ Stalker RP сервер KRAI NETWORK про Зону, мутантів, аномалії та пошук артефактів.'],
                ['q' => 'Чи це звичайний DayZ Vanilla?', 'a' => 'Ні. Концепція KRAI ZONE побудована навколо сталкерської атмосфери, дослідження Зони та рольових ситуацій.'],
                ['q' => 'Коли буде доступ?', 'a' => 'Сервер готується до ЗБТ. Старт і умови доступу оголосять у Discord KRAI NETWORK.'],
            ],
            'related_title' => 'Дивись далі',
            'related' => [
                ['label' => 'Сторінка KRAI ZONE', 'path' => '/servers/dayz-krai-zone'],
                ['label' => 'Режим Stalker RP', 'path' => '/modes/dayz-stalker-rp'],
                ['label' => 'Приєднатися до Discord', 'path' => 'https://dsc.gg/krainw'],
            ],
            'cta' => 'Відкрити сторінку KRAI ZONE',
        ],
        'en' => [
            'title' => 'DayZ Stalker RP server in Ukraine — KRAI ZONE',
            'description' => 'KRAI ZONE is a Ukrainian DayZ Stalker RP server about the Zone, mutants, anomalies, artifacts and dangerous expeditions.',
            'eyebrow' => 'DAYZ / STALKER RP / UKRAINE',
            'heading' => 'A DayZ server about the Zone, mutants and artifacts.',
            'intro' => 'KRAI ZONE is a KRAI NETWORK Stalker story built on DayZ. The goal is not only to survive, but to explore the Zone and return from a dangerous route with an artifact.',
            'facts' => [
                ['label' => 'Game', 'value' => 'DayZ', 'icon' => 'game-controller'],
                ['label' => 'Mode', 'value' => 'Stalker RP', 'icon' => 'crosshair'],
                ['label' => 'World', 'value' => 'The Zone', 'icon' => 'map-trifold'],
                ['label' => 'Status', 'value' => 'Closed beta', 'icon' => 'calendar'],
            ],
            'sections' => [
                ['eyebrow' => '01 / SURVIVAL', 'title' => 'The Zone does not forgive mistakes', 'text' => 'Dangerous routes, limited resources and mutant encounters make every expedition a decision. Even a short trip has a price.'],
                ['eyebrow' => '02 / EXPLORATION', 'title' => 'Anomalies and artifact hunting', 'text' => 'Explore dangerous locations, hunt for artifacts and decide whether a find is worth the risk.'],
                ['eyebrow' => '03 / STATUS', 'title' => 'KRAI ZONE is preparing for closed beta', 'text' => 'The server is being prepared for closed beta. Testing conditions and connection details will be announced through KRAI NETWORK channels.'],
            ],
            'faq_title' => 'KRAI ZONE FAQ',
            'faq' => [
                ['q' => 'What is KRAI ZONE?', 'a' => 'KRAI ZONE is a DayZ Stalker RP server by KRAI NETWORK about the Zone, mutants, anomalies and artifact hunting.'],
                ['q' => 'Is it standard DayZ Vanilla?', 'a' => 'No. KRAI ZONE is built around a Stalker atmosphere, Zone exploration and roleplay situations.'],
                ['q' => 'When will it be accessible?', 'a' => 'The server is preparing for closed beta. The start and access conditions will be announced on Discord.'],
            ],
            'related_title' => 'Explore KRAI NETWORK',
            'related' => [
                ['label' => 'KRAI ZONE server page', 'path' => '/servers/dayz-krai-zone'],
                ['label' => 'Stalker RP mode', 'path' => '/modes/dayz-stalker-rp'],
                ['label' => 'Join Discord', 'path' => 'https://dsc.gg/krainw'],
            ],
            'cta' => 'Open KRAI ZONE page',
        ],
    ],
];
