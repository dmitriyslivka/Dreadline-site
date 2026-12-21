<?php

declare(strict_types=1);

// Editorial content only. Addresses, version and live status come from NetworkData / MonitoringService.
return [
    'modes' => [
        'minecraft-anarchy-plus' => [
            'game' => 'Minecraft', 'phase' => 'public', 'server_slug' => 'minecraft-anarchy-plus',
            'image' => 'assets/img/krai/modes/home-picker/anarchy-plus.webp',
            'uk' => [
                'name' => 'Анархія Plus', 'tagline' => 'Твій шлях. Твій ризик. Твій край.',
                'lead' => 'Український Minecraft із виживанням, кланами й торгівлею. Розвивай базу, знаходь союзників і проходь сезонні завдання Battlepass.',
                'title' => 'Minecraft Анархія Plus — український сервер | KRAI',
                'description' => 'Анархія Plus у KRAI NETWORK: український Minecraft, виживання та суперництво. Перевір статус, адресу сервера й інструкцію підключення.',
                'audience' => 'Для гравців, яким цікаві ризик, суперництво та гра з друзями.',
                'points' => [
                    ['title' => 'Виживання та клани', 'text' => 'Збирай ресурси, розвивай базу самостійно або з командою. Союзники й суперники визначають твою історію у світі.'],
                    ['title' => 'Магазин, скупник та аукціон', 'text' => 'Купуй потрібне, продавай ресурси скупнику або торгуй із гравцями через аукціон. Ціна й кількість доступні в ігрових меню.'],
                    ['title' => 'Battlepass на 200 рівнів', 'text' => 'В оновленні RC1 сезонні завдання приносять досвід і прогрес Battlepass. Активне завдання можна відстежувати через HUD.'],
                ],
                'faq' => [
                    ['q' => 'Як зайти на Анархію Plus?', 'a' => 'Відкрий сторінку сервера, перевір поточний статус і скопіюй адресу. У Minecraft Java Edition додай її через «Мережева гра → Додати сервер».'],
                    ['q' => 'Яку версію Minecraft обрати?', 'a' => 'Поточну версію сервера дивись у його картці. Якщо клієнт не підключається, уточни сумісність у Discord — версія сервера не завжди дорівнює всьому переліку підтримуваних клієнтів.'],
                    ['q' => 'Коли наступний вайп?', 'a' => 'Перевір оголошення в Discord. Фіксованого розкладу на цій сторінці немає.'],
                ],
            ],
            'en' => [
                'name' => 'Anarchy Plus', 'tagline' => 'Your path. Your risk. Your KRAI.',
                'lead' => 'Ukrainian Minecraft with survival, clans and trading. Build your base, find allies and progress through seasonal Battlepass quests.',
                'title' => 'Minecraft Anarchy Plus — Ukrainian server | KRAI',
                'description' => 'Anarchy Plus at KRAI NETWORK: a Ukrainian Minecraft survival server. Check its current status, address and connection guide.',
                'audience' => 'For players who enjoy risk, rivalry and playing with friends.',
                'points' => [
                    ['title' => 'Survival & clans', 'text' => 'Gather resources and build your base solo or with a team. Allies and rivals shape your story in the world.'],
                    ['title' => 'Shop, buyer & auction', 'text' => 'Buy supplies, sell resources to the buyer or trade with other players through the auction. Prices and quantities are shown in the game menus.'],
                    ['title' => '200-level Battlepass', 'text' => 'In the RC1 update, seasonal quests earn experience and Battlepass progress. Track your active quest through the on-screen HUD.'],
                ],
                'faq' => [
                    ['q' => 'How do I join Anarchy Plus?', 'a' => 'Open the server page, check its current status and copy the address. In Minecraft Java Edition, add it through “Multiplayer → Add Server”.'],
                    ['q' => 'Which Minecraft version should I use?', 'a' => 'The server card shows its current server version. Ask in Discord if your client cannot connect: a server version does not necessarily describe every supported client version.'],
                    ['q' => 'When is the next wipe?', 'a' => 'Check the announcements in Discord. This page does not publish a fixed wipe schedule.'],
                ],
            ],
        ],
        'minecraft-survival-plus' => [
            'game' => 'Minecraft', 'phase' => 'development', 'server_slug' => null,
            'image' => 'assets/img/krai/modes/home-picker/smp-plus.webp',
            'uk' => [
                'name' => 'SMP Plus', 'tagline' => 'Світ, до якого хочеться повертатися.',
                'lead' => 'Майбутній Minecraft SMP із фокусом на спільне виживання, будівництво та життя спільноти. Режим ще готується.',
                'title' => 'Minecraft SMP Plus — майбутній режим | KRAI',
                'description' => 'Концепція SMP Plus у KRAI NETWORK: спільне виживання та будівництво в Minecraft. Режим у розробці; новини й обговорення — у Discord.',
                'audience' => 'Для тих, хто любить будувати й поступово розвивати світ разом із друзями.',
                'points' => [
                    ['title' => 'Спільне виживання', 'text' => 'У центрі концепції — сусіди, спільні пригоди й розвиток світу.'],
                    ['title' => 'Місце для будівництва', 'text' => 'Плануємо дати гравцям простір для власних баз і спільних проєктів.'],
                    ['title' => 'Обговорення зі спільнотою', 'text' => 'Деталі механік і правила ще можуть змінюватися під час підготовки.'],
                ],
            ],
            'en' => [
                'name' => 'SMP Plus', 'tagline' => 'A world worth coming back to.',
                'lead' => 'An upcoming Minecraft SMP focused on shared survival, building and community life. The mode is still in development.',
                'title' => 'Minecraft SMP Plus — upcoming mode | KRAI',
                'description' => 'Explore the SMP Plus concept at KRAI NETWORK: shared Minecraft survival and building. In development; follow news and discussion on Discord.',
                'audience' => 'For players who like building and developing a world together over time.',
                'points' => [
                    ['title' => 'Shared survival', 'text' => 'Neighbours, shared adventures and a growing world are central to the concept.'],
                    ['title' => 'Room to build', 'text' => 'The plan is to give players space for their own bases and community projects.'],
                    ['title' => 'Community discussion', 'text' => 'Mechanics and rules may change while the mode is being prepared.'],
                ],
            ],
        ],
        'gmod-darkrp' => [
            'game' => 'Garry’s Mod', 'phase' => 'beta', 'server_slug' => 'gmod-krai-city',
            'image' => 'assets/img/krai/modes/home-picker/darkrp.webp',
            'uk' => [
                'name' => 'KRAI CITY · DarkRP', 'tagline' => 'Місто починається з людей.',
                'lead' => 'Український DarkRP у Garry’s Mod: місто, ролі та історії, які створюють гравці. KRAI CITY проходить закрите бета-тестування.',
                'title' => 'KRAI CITY — український DarkRP у Garry’s Mod | KRAI',
                'description' => 'KRAI CITY — український DarkRP-сервер Garry’s Mod на стадії закритої бети. Дізнайся про формат міста та стеж за набором тестувальників.',
                'audience' => 'Для тих, кому подобаються міські ролі, взаємодія та ситуаційний рольовий відіграш.',
                'points' => [
                    ['title' => 'Обери свою роль', 'text' => 'В основі DarkRP — професії та різні способи знайти своє місце в місті.'],
                    ['title' => 'Створюй ситуації', 'text' => 'Цікаві історії народжуються із взаємодії гравців і правил міста.'],
                    ['title' => 'Допоможи під час бети', 'text' => 'Доступ і умови тестування команда оголошує в Discord.'],
                ],
            ],
            'en' => [
                'name' => 'KRAI CITY · DarkRP', 'tagline' => 'A city starts with its people.',
                'lead' => 'Ukrainian DarkRP in Garry’s Mod: a city, roles and stories made by players. KRAI CITY is in closed beta.',
                'title' => 'KRAI CITY — Ukrainian Garry’s Mod DarkRP | KRAI',
                'description' => 'KRAI CITY is a Ukrainian Garry’s Mod DarkRP server in closed beta. Explore its city roleplay concept and follow tester announcements.',
                'audience' => 'For players who enjoy city roles, interaction and spontaneous roleplay.',
                'points' => [
                    ['title' => 'Choose your role', 'text' => 'Professions and different ways to find your place in the city sit at the heart of DarkRP.'],
                    ['title' => 'Create situations', 'text' => 'Interesting stories grow from player interaction and the rules of the city.'],
                    ['title' => 'Help during beta', 'text' => 'The team announces access and testing requirements on Discord.'],
                ],
            ],
        ],
        'rust-x2-vanilla' => [
            'game' => 'Rust', 'phase' => 'development', 'server_slug' => null,
            'image' => 'assets/img/krai/modes/home-picker/core-x2.webp',
            'uk' => [
                'name' => 'Core X2', 'tagline' => 'База. Команда. Наступний ризик.',
                'lead' => 'Концепція Rust із помірним темпом і запланованим рейтом ×2: виживання, будівництво та суперництво команд. Сервер ще не відкритий.',
                'title' => 'Rust Core X2 — режим у розробці | KRAI',
                'description' => 'Майбутній Rust Core X2 у KRAI NETWORK: концепція виживання з темпом ×2. Сервер у розробці, дата запуску ще не оголошена.',
                'audience' => 'Для гравців Rust, яким потрібен помірний темп розвитку бази та командної гри.',
                'points' => [
                    ['title' => 'Помірний темп', 'text' => '×2 — запланований напрям налаштувань. Остаточні параметри з’являться перед тестуванням.'],
                    ['title' => 'Командне виживання', 'text' => 'База, ресурси й відносини із сусідами — основа концепції.'],
                    ['title' => 'Підготовка до запуску', 'text' => 'Карту, правила, обмеження команд і розклад вайпів оголосимо окремо.'],
                ],
            ],
            'en' => [
                'name' => 'Core X2', 'tagline' => 'A base. A team. The next risk.',
                'lead' => 'A Rust concept with a moderate pace and planned ×2 rates: survival, building and team rivalry. The server is not open yet.',
                'title' => 'Rust Core X2 — in development | KRAI',
                'description' => 'Upcoming Rust Core X2 at KRAI NETWORK: a survival concept with planned ×2 rates. In development; no launch date has been announced.',
                'audience' => 'For Rust players who want a moderate pace of base progression and team play.',
                'points' => [
                    ['title' => 'A moderate pace', 'text' => '×2 is the intended direction. Final settings will be published before testing.'],
                    ['title' => 'Team survival', 'text' => 'Bases, resources and relationships with neighbours are the foundation of the concept.'],
                    ['title' => 'Preparing for launch', 'text' => 'The map, rules, team limits and wipe schedule will be announced separately.'],
                ],
            ],
        ],
        'rust-x10-plus' => [
            'game' => 'Rust', 'phase' => 'development', 'server_slug' => null,
            'image' => 'assets/img/krai/modes/home-picker/rush-x10.webp',
            'uk' => [
                'name' => 'Rush X10', 'tagline' => 'Менше очікування. Більше дії.',
                'lead' => 'Майбутній швидкий формат Rust із запланованим рейтом ×10. Ідея — скоротити підготовку та швидше переходити до активної гри.',
                'title' => 'Rust Rush X10 — майбутній швидкий режим | KRAI',
                'description' => 'Rush X10 — концепція швидкого Rust у KRAI NETWORK із запланованим темпом ×10. Поки у розробці; набір на тести оголосимо в Discord.',
                'audience' => 'Для гравців, які хочуть швидше розвиватися й частіше вступати в конфлікти.',
                'points' => [
                    ['title' => 'Швидший старт', 'text' => 'Плануємо темп ×10, щоб зменшити час на початковий збір ресурсів.'],
                    ['title' => 'Активні сесії', 'text' => 'Концепція орієнтована на гравців, яким цікаві часті сутички та повернення в гру.'],
                    ['title' => 'Деталі після тестів', 'text' => 'Баланс, команди й графік вайпів ще готуються. Публічної адреси поки немає.'],
                ],
            ],
            'en' => [
                'name' => 'Rush X10', 'tagline' => 'Less waiting. More action.',
                'lead' => 'An upcoming fast-paced Rust format with planned ×10 rates. The idea is to shorten preparation and get into active play sooner.',
                'title' => 'Rust Rush X10 — upcoming fast-paced mode | KRAI',
                'description' => 'Rush X10 is a fast-paced Rust concept at KRAI NETWORK with planned ×10 rates. In development; testing announcements will appear on Discord.',
                'audience' => 'For players who want faster progression and more frequent encounters.',
                'points' => [
                    ['title' => 'A faster start', 'text' => 'Planned ×10 rates aim to reduce the initial time spent gathering resources.'],
                    ['title' => 'Active sessions', 'text' => 'The concept is aimed at players who enjoy frequent encounters and getting back into the action.'],
                    ['title' => 'Details after testing', 'text' => 'Balance, commands and the wipe schedule are still being prepared. There is no public address yet.'],
                ],
            ],
        ],
        'dayz-vanilla' => [
            'game' => 'DayZ', 'phase' => 'development', 'server_slug' => null,
            'image' => 'assets/img/krai/modes/home-picker/frontier-plus.webp',
            'uk' => [
                'name' => 'Frontier++', 'tagline' => 'Кожна зустріч має значення.',
                'lead' => 'Майбутній напрям DayZ із фокусом на виживання, дослідження та непередбачувані зустрічі. Режим ще на стадії концепції.',
                'title' => 'DayZ Frontier++ — майбутній режим виживання | KRAI',
                'description' => 'Frontier++ — концепція DayZ-сервера KRAI NETWORK про виживання та дослідження. Публічний запуск і остаточні налаштування ще не оголошені.',
                'audience' => 'Для тих, хто цінує напружене виживання та історії, які виникають у дорозі.',
                'points' => [
                    ['title' => 'Виживання насамперед', 'text' => 'У центрі ідеї — ресурси, спорядження й рішення, від яких залежить наступний день.'],
                    ['title' => 'Зустрічі без сценарію', 'text' => 'Мандрівка стає цікавішою завдяки людям, яких зустрічаєш на шляху.'],
                    ['title' => 'Концепція в роботі', 'text' => 'Карта, набір модів і правила з’являться після підготовки напряму.'],
                ],
            ],
            'en' => [
                'name' => 'Frontier++', 'tagline' => 'Every encounter matters.',
                'lead' => 'An upcoming DayZ direction focused on survival, exploration and unpredictable encounters. The mode is still at the concept stage.',
                'title' => 'DayZ Frontier++ — upcoming survival mode | KRAI',
                'description' => 'Frontier++ is a KRAI NETWORK DayZ concept focused on survival and exploration. Public launch and final settings have not been announced.',
                'audience' => 'For players who value tense survival and the stories that happen along the way.',
                'points' => [
                    ['title' => 'Survival first', 'text' => 'Resources, equipment and decisions that shape the next day are central to the idea.'],
                    ['title' => 'Unscripted encounters', 'text' => 'The people you meet make the journey more interesting.'],
                    ['title' => 'A concept in progress', 'text' => 'The map, mod list and rules will be published when the direction is ready.'],
                ],
            ],
        ],
        'dayz-stalker-rp' => [
            'game' => 'DayZ', 'phase' => 'beta', 'server_slug' => 'dayz-krai-zone',
            'image' => 'assets/img/krai/modes/home-picker/stalker-rp.webp',
            'uk' => [
                'name' => 'KRAI ZONE · STALKER RP', 'tagline' => 'У Зони є історія. Додай свою.',
                'lead' => 'Український STALKER RP у DayZ: рольовий відіграш і виживання в атмосфері Зони. KRAI ZONE проходить закрите бета-тестування.',
                'title' => 'KRAI ZONE — український DayZ STALKER RP | KRAI',
                'description' => 'KRAI ZONE — український DayZ STALKER RP на стадії закритої бети. Дізнайся про формат, підготовку до гри та оголошення для тестувальників.',
                'audience' => 'Для шанувальників STALKER, які хочуть створювати історії разом з іншими гравцями.',
                'points' => [
                    ['title' => 'Роль і характер', 'text' => 'Історія персонажа та його вчинки важливіші за список здобутого спорядження.'],
                    ['title' => 'Атмосфера Зони', 'text' => 'Концепція поєднує виживання DayZ зі світом і настроєм STALKER.'],
                    ['title' => 'Закрите тестування', 'text' => 'Правила, потрібні моди й умови доступу команда повідомляє учасникам у Discord.'],
                ],
            ],
            'en' => [
                'name' => 'KRAI ZONE · STALKER RP', 'tagline' => 'The Zone has a story. Add yours.',
                'lead' => 'Ukrainian STALKER RP in DayZ: roleplay and survival in the atmosphere of the Zone. KRAI ZONE is in closed beta.',
                'title' => 'KRAI ZONE — Ukrainian DayZ STALKER RP | KRAI',
                'description' => 'KRAI ZONE is a Ukrainian DayZ STALKER RP server in closed beta. Explore the format, preparation advice and announcements for testers.',
                'audience' => 'For STALKER fans who want to create stories together with other players.',
                'points' => [
                    ['title' => 'A role and a character', 'text' => 'Your character’s story and choices matter more than a list of collected equipment.'],
                    ['title' => 'The atmosphere of the Zone', 'text' => 'The concept combines DayZ survival with the world and mood of STALKER.'],
                    ['title' => 'Closed testing', 'text' => 'The team shares rules, required mods and access requirements with participants on Discord.'],
                ],
            ],
        ],
    ],
    'landings' => [
        'minecraft-servers-ukraine' => [
            'game' => 'Minecraft', 'image' => 'assets/img/krai/games/minecraft.webp',
            'server_slug' => 'minecraft-anarchy-plus', 'mode_slugs' => ['minecraft-anarchy-plus', 'minecraft-survival-plus'],
            'uk' => [
                'title' => 'Український сервер Minecraft — Анархія Plus | KRAI',
                'description' => 'Шукаєш український сервер Minecraft? Познайомся з Анархією Plus у KRAI NETWORK: адреса, поточний статус, правила й допомога з підключенням.',
                'heading' => 'Український Minecraft-сервер «Анархія Plus»',
                'intro' => 'Український Minecraft у KRAI починається з Анархії Plus — виживання, союзників і суперництва. Обери режим, перевір статус і зроби перший крок.',
                'overview_title' => 'З чого почати?',
                'overview' => 'Для підключення потрібна Minecraft Java Edition. Актуальну адресу та версію сервера дивись у його картці; правила прочитай перед першим входом. SMP Plus — окремий майбутній режим, який ще готується.',
                'faq' => [
                    ['q' => 'Яка адреса Minecraft-сервера KRAI?', 'a' => 'Адреса Анархії Plus доступна в картці сервера та в інструкції підключення. Там же перевір поточний статус перед входом.'],
                    ['q' => 'На якій версії можна грати?', 'a' => 'Поточну версію сервера показує його картка. Якщо потрібне уточнення щодо сумісності клієнта, звернися в Discord.'],
                    ['q' => 'Чи відкритий SMP Plus?', 'a' => 'Ні. SMP Plus перебуває в розробці. Оголошення про тестування й запуск з’являться в Discord.'],
                ],
            ],
            'en' => [
                'title' => 'Ukrainian Minecraft server — Anarchy Plus | KRAI',
                'description' => 'Discover KRAI NETWORK’s Ukrainian Minecraft server, Anarchy Plus: current status, server address, rules and help with your first connection.',
                'heading' => 'Anarchy Plus, a Ukrainian Minecraft server',
                'intro' => 'Ukrainian Minecraft at KRAI starts with Anarchy Plus: survival, allies and rivalry. Explore the modes, check the status and take your first step.',
                'overview_title' => 'Where should I start?',
                'overview' => 'You need Minecraft Java Edition to connect. The server card contains its current address and server version; read the rules before your first visit. SMP Plus is a separate upcoming mode still in development.',
                'faq' => [
                    ['q' => 'What is KRAI’s Minecraft server address?', 'a' => 'Find the Anarchy Plus address on its server card and in the connection guide. Check its current status before joining.'],
                    ['q' => 'Which version can I play on?', 'a' => 'The server card shows the current server version. Ask on Discord if you need to confirm client compatibility.'],
                    ['q' => 'Is SMP Plus open?', 'a' => 'No. SMP Plus is in development. Testing and launch announcements will appear on Discord.'],
                ],
            ],
        ],
        'garrys-mod-server-ukraine' => [
            'game' => 'Garry’s Mod', 'image' => 'assets/img/krai/games/gmod.webp',
            'server_slug' => 'gmod-krai-city', 'mode_slugs' => ['gmod-darkrp'],
            'uk' => [
                'title' => 'Український Garry’s Mod DarkRP — KRAI CITY | KRAI',
                'description' => 'KRAI CITY — український DarkRP у Garry’s Mod. Зараз закрита бета: коротко про місто, рольовий формат і де стежити за доступом до тестування.',
                'heading' => 'KRAI CITY — український DarkRP у Garry’s Mod',
                'intro' => 'Garry’s Mod DarkRP українською: обирай роль, знайомся із сусідами та створюй міські історії. Зараз KRAI CITY проходить закриту бету.',
                'overview_title' => 'Місто ще проходить тестування',
                'overview' => 'KRAI CITY — наш напрям DarkRP у Garry’s Mod. Під час закритої бети команда перевіряє режим разом з учасниками. Публічної адреси немає: набір тестувальників, правила та потрібний контент оголошуються в Discord.',
                'faq' => [
                    ['q' => 'Чи можна вже зайти на KRAI CITY?', 'a' => 'Доступ обмежений закритою бетою. Стеж за оголошеннями про набір у Discord KRAI NETWORK.'],
                    ['q' => 'Що потрібно для гри?', 'a' => 'Потрібна Garry’s Mod. Перелік контенту та точні умови підключення команда надає учасникам тестування.'],
                    ['q' => 'Коли відкритий запуск?', 'a' => 'Дата публічного запуску ще не оголошена. Стеж за новинами проєкту.'],
                ],
            ],
            'en' => [
                'title' => 'Ukrainian Garry’s Mod DarkRP — KRAI CITY | KRAI',
                'description' => 'KRAI CITY is Ukrainian Garry’s Mod DarkRP in closed beta. Explore the city roleplay concept and find announcements about testing access.',
                'heading' => 'KRAI CITY, a Ukrainian DarkRP server for Garry’s Mod',
                'intro' => 'Garry’s Mod DarkRP with a Ukrainian community: choose a role, meet your neighbours and create city stories. KRAI CITY is currently in closed beta.',
                'overview_title' => 'The city is still being tested',
                'overview' => 'KRAI CITY is our Garry’s Mod DarkRP direction. During closed beta, the team tests the mode with its participants. There is no public address: tester recruitment, rules and required content are announced on Discord.',
                'faq' => [
                    ['q' => 'Can I join KRAI CITY now?', 'a' => 'Access is limited to closed beta participants. Follow tester recruitment announcements in the KRAI NETWORK Discord.'],
                    ['q' => 'What do I need to play?', 'a' => 'You need Garry’s Mod. The team provides the content list and exact connection requirements to testing participants.'],
                    ['q' => 'When is the public launch?', 'a' => 'A public launch date has not been announced. Follow the project news for updates.'],
                ],
            ],
        ],
        'dayz-stalker-rp-ukraine' => [
            'game' => 'DayZ', 'image' => 'assets/img/krai/games/dayz.webp',
            'server_slug' => 'dayz-krai-zone', 'mode_slugs' => ['dayz-stalker-rp', 'dayz-vanilla'],
            'uk' => [
                'title' => 'Український DayZ STALKER RP — KRAI ZONE | KRAI',
                'description' => 'Український DayZ STALKER RP у KRAI ZONE: атмосфера Зони, рольовий відіграш і виживання. Закрита бета; доступ та новини — у Discord.',
                'heading' => 'KRAI ZONE — український STALKER RP у DayZ',
                'intro' => 'KRAI ZONE поєднує виживання DayZ з атмосферою STALKER і рольовим відіграшем. Напрям проходить закрите бета-тестування.',
                'overview_title' => 'Підготуйся до своєї ролі',
                'overview' => 'Тут важливі характер персонажа, взаємодія з іншими та правила рольової гри. Під час закритої бети доступ обмежений. Команда повідомляє учасникам потрібні моди й порядок підключення в Discord. Frontier++ — окремий майбутній формат DayZ.',
                'faq' => [
                    ['q' => 'Чи відкритий DayZ STALKER RP?', 'a' => 'KRAI ZONE перебуває в закритій беті. Участь залежить від умов набору, які команда публікує в Discord.'],
                    ['q' => 'Де знайти потрібні моди?', 'a' => 'Поточний список модів і порядок підключення надає команда учасникам тестування. Користуйся посиланнями з офіційного Discord.'],
                    ['q' => 'Чим Frontier++ відрізняється від KRAI ZONE?', 'a' => 'KRAI ZONE — STALKER RP у закритій беті. Frontier++ — окрема концепція виживання DayZ, яка ще готується.'],
                ],
            ],
            'en' => [
                'title' => 'Ukrainian DayZ STALKER RP — KRAI ZONE | KRAI',
                'description' => 'Explore Ukrainian DayZ STALKER RP at KRAI ZONE: the Zone’s atmosphere, roleplay and survival. In closed beta; access and news are on Discord.',
                'heading' => 'KRAI ZONE, Ukrainian STALKER roleplay in DayZ',
                'intro' => 'KRAI ZONE combines DayZ survival with the atmosphere of STALKER and roleplay. The direction is currently in closed beta.',
                'overview_title' => 'Prepare for your role',
                'overview' => 'Your character, interaction with others and roleplay rules matter here. Access is limited during closed beta. The team shares required mods and connection instructions with participants on Discord. Frontier++ is a separate upcoming DayZ format.',
                'faq' => [
                    ['q' => 'Is DayZ STALKER RP open?', 'a' => 'KRAI ZONE is in closed beta. Participation depends on recruitment requirements published by the team on Discord.'],
                    ['q' => 'Where do I find the required mods?', 'a' => 'The team provides testing participants with the current mod list and connection instructions. Use links from the official Discord.'],
                    ['q' => 'How is Frontier++ different from KRAI ZONE?', 'a' => 'KRAI ZONE is STALKER RP in closed beta. Frontier++ is a separate DayZ survival concept still in preparation.'],
                ],
            ],
        ],
    ],
];
