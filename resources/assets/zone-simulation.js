(() => {
    const copy = {
        en: {
            phases: {
                active: ['FIELD ACTIVITY', 'The Zone is moving', 'A weak signal comes from the marshes. The convoy changed course; two groups are watching the road.', 'FIELD ACTIVITY'],
                warning: ['EMISSION WARNING', 'Find cover. Now.', 'The air is breaking up. People are moving for concrete and underground shelter; exposed ground is no longer safe.', 'WARNING · SEEK SHELTER'],
                emission: ['EMISSION IN PROGRESS', 'The wave is crossing the Zone', 'The front moves unevenly across the map. Those who did not reach cover are caught in the open.', 'EMISSION · SHELTER'],
                recovery: ['AFTER THE WAVE', 'The silence feels wrong', 'Some contacts made it underground. Others did not. New traces will appear when the Zone begins moving again.', 'AFTERMATH · LISTEN'],
                complete: ['SCENARIO COMPLETE', 'The Zone keeps moving', 'This local five-minute presentation has ended. The world shown here is fictional and is not connected to the live game server.', 'SIMULATION · COMPLETE'],
            },
            events: {
                anomaly: ['Anomaly field', 'A weak detector chirp becomes a steady pulse. The safe line around the field is shifting; approach from cover and leave a marked retreat.', 'Unstable field · detector reacting', 'zone-artifact-thumb.webp'],
                convoy: ['Armored convoy', 'The column has left the paved road and is threading between the flooded lowlands. Its route can change; following too closely may expose your position.', 'Moving through the marsh · keep your distance', 'frontier-convoy-thumb.webp'],
                firefight: ['Contact on the road', 'Two groups spotted each other near the crossing. Tracers mark the exchange, but not who started it—or whether anyone will hold the ground.', 'Groups closing · outcome uncertain', 'zone-factions-thumb.webp'],
                mutants: ['Mutant pack', 'A pack is moving toward Pripyat, drawn by noise and scent. It may split around the ruins or converge on anyone forced to stay in the open.', 'Pack moving toward Pripyat', 'frontier-horde-thumb.webp'],
                helicopter: ['Helicopter overhead', 'An unstable silhouette is crossing the southern sky. The engine note falters; if it comes down, the wreck will attract every nearby group.', 'Aircraft losing altitude', 'zone-dossier-thumb.webp'],
                crash: ['Helicopter wreckage', 'The aircraft is down beyond the tree line. Smoke gives away the location; the contents are unknown and the landing area is exposed.', 'Fresh wreck · smoke visible', 'zone-dossier-thumb.webp'],
                trade: ['Smuggler contact', 'A short-range signal marks a meeting point. The other side may bring medicine, ammunition or a trap; arriving late changes the balance.', 'Meeting point · intentions unknown', 'zone-bandits-thumb.webp'],
                signal: ['Unknown transmission', 'A broken radio burst repeats a location and cuts off. It could be a request for help, a lure or a message recorded long ago.', 'Shortwave · source unverified', 'zone-dossier-thumb.webp'],
                patrol: ['Faction patrol', 'A small squad is crossing between sectors. Their route is independent of PLAYER; a chance meeting can turn a routine patrol into a tense standoff.', 'NPC patrol · crossing sectors', 'zone-factions-thumb.webp'],
                stash: ['Unclaimed supply cache', 'A sealed crate has been found near a tree line. Two nearby groups are closing in; they may split the supplies, take them first or start a fight.', 'Supply cache · contact approaching', 'zone-dossier-thumb.webp'],
                ambush: ['Convoy ambush', 'The convoy is caught at a road bend. Escorts return fire while the attackers try to break contact; vehicles and survivors may scatter.', 'Road contact · outcome uncertain', 'frontier-convoy-thumb.webp'],
                'bar-defense': ['Old Bar under attack', 'Duty is holding its base near the Old Bar. A mutant pack approaches from the forest edge; defenders take positions and try to keep the perimeter from being overrun.', 'Duty base · mutants approaching', 'frontier-horde-thumb.webp'],
            },
            factions: { duty: 'Duty', military: 'Military', free: 'Free stalkers', freedom: 'Freedom', merc: 'Mercenaries', science: 'Scientists', bandits: 'Bandits', monolith: 'Monolith' },
            eventPrefix: { anomaly: 'Detector pulse rises near', convoy: 'Column changes direction near', firefight: 'Shots heard near', mutants: 'Movement reported near', helicopter: 'Aircraft spotted above', crash: 'Smoke column visible near', trade: 'A contact signal appears near', signal: 'Radio burst picked up near', patrol: 'Patrol sighted near', stash: 'Supply cache reported near', ambush: 'Ambush breaks out near', 'bar-defense': 'Mutants approach the Duty base near' },
            locations: ['the Red Forest', 'Yaniv station', 'the northern road', 'Pripyat outskirts', 'the flooded village', 'the old research site'],
            filterNames: { all: 'All activity', anomaly: 'Anomalies', conflict: 'Encounters', movement: 'Movement', signals: 'Signals / trade' },
            death: 'LOST ·', sheltered: 'Reached cover', died: 'Lost in the open', convoy: 'The convoy turns off the main road.', helicopter: 'The helicopter is going down.', crash: 'Impact. A smoke column marks the wreck.', emission: 'The emission warning reaches the field.', allClear: 'The wave has passed. The Zone starts moving again.', newCycle: 'New traces appear beyond the tree line.', waiting: 'Listening for the first signal…', aria: 'Select event: ', newScenario: 'New scenario', playerObserving: 'PLAYER · OBSERVING', playerPass: 'PLAYER · PASSING BY', playerJoin: 'PLAYER · APPROACHING EVENT', playerShelter: 'PLAYER · SEEKING SHELTER', playerSafe: 'PLAYER · IN COVER', playerPassLabel: 'PLAYER PASSES BY', playerJoinLabel: 'PLAYER APPROACHES', barAttack: 'Mutants approach the Duty base at the Old Bar.', barHeld: 'Duty holds the Old Bar perimeter; the surviving mutants retreat toward the tree line.', barBreached: 'The mutant pack reaches the outer perimeter. Duty withdraws toward cover.', combat: 'The exchange ends. Survivors search the area.', complete: 'Five-minute presentation complete.',
        },
        uk: {
            phases: {
                active: ['ПОЛЬОВА АКТИВНІСТЬ', 'Зона рухається', 'Із боліт чути слабкий сигнал. Конвой змінив курс, а два загони стежать за дорогою.', 'ПОЛЬОВА АКТИВНІСТЬ'],
                warning: ['ПОПЕРЕДЖЕННЯ ПРО ВИКИД', 'Шукай укриття. Негайно.', 'Повітря розривається. Люди прямують до бетону й підземель; на відкритій місцевості залишатися небезпечно.', 'ПОПЕРЕДЖЕННЯ · В УКРИТТЯ'],
                emission: ['ВИКИД ТРИВАЄ', 'Хвиля перетинає Зону', 'Фронт рухається мапою нерівномірно. Тих, хто не встиг сховатися, він застає просто неба.', 'ВИКИД · УКРИТТЯ'],
                recovery: ['ПІСЛЯ ХВИЛІ', 'Тиша здається недоброю', 'Частина контактів дісталася підземель. Інші — ні. Нові сліди з’являться, коли Зона знову оживе.', 'ПІСЛЯ ВИКИДУ · СЛУХАЙ'],
                complete: ['СЦЕНАРІЙ ЗАВЕРШЕНО', 'Зона продовжує жити', 'Цю п’ятихвилинну локальну презентацію завершено. Усі показані події вигадані й не підключені до ігрового сервера.', 'СИМУЛЯЦІЮ ЗАВЕРШЕНО'],
            },
            events: {
                anomaly: ['Аномальне поле', 'Слабкий писк детектора стає рівним сигналом. Безпечна межа поля зміщується: заходь із укриття й заздалегідь познач шлях назад.', 'Нестабільне поле · реагує детектор', 'zone-artifact-thumb.webp'],
                convoy: ['Броньований конвой', 'Колона з’їхала з асфальту й пробирається між затопленими низинами. Маршрут може змінитися; надто близьке переслідування видасть твою позицію.', 'Рухається крізь болота · тримай дистанцію', 'frontier-convoy-thumb.webp'],
                firefight: ['Контакт на дорозі', 'Два загони помітили один одного біля переправи. Трасери показують перестрілку, але не те, хто почав і чи втримає хтось позицію.', 'Загони зближуються · результат невідомий', 'zone-factions-thumb.webp'],
                mutants: ['Зграя мутантів', 'Зграя рухається до Прип’яті, ведена шумом і запахом. Вона може розділитися між руїнами або зійтися на тих, хто залишився просто неба.', 'Зграя прямує до Прип’яті', 'frontier-horde-thumb.webp'],
                helicopter: ['Гелікоптер над Зоною', 'Нестійкий силует перетинає південне небо. Двигун захлинається; якщо машина впаде, уламки притягнуть усіх поблизу.', 'Борт втрачає висоту', 'zone-dossier-thumb.webp'],
                crash: ['Уламки гелікоптера', 'Машина впала за лінією дерев. Дим видає місце; вміст невідомий, а місце падіння добре проглядається.', 'Свіжі уламки · видно дим', 'zone-dossier-thumb.webp'],
                trade: ['Контакт контрабандиста', 'Короткохвильовий сигнал позначає місце зустрічі. Інша сторона може привезти ліки, набої або пастку; запізнення змінить розклад сил.', 'Місце зустрічі · наміри невідомі', 'zone-bandits-thumb.webp'],
                signal: ['Невідома передача', 'Уривчастий радіосигнал повторює координату й обривається. Це може бути прохання про допомогу, приманка або запис давнього повідомлення.', 'Коротка хвиля · джерело невідоме', 'zone-dossier-thumb.webp'],
                patrol: ['Патруль угруповання', 'Невеликий загін переходить між секторами. Його маршрут не залежить від PLAYER; випадкова зустріч може перетворити звичайний патруль на небезпечний контакт.', 'Патруль NPC · перехід між секторами', 'zone-factions-thumb.webp'],
                stash: ['Покинутий запас', 'Біля лісосмуги знайшли закритий ящик. До нього наближаються дві групи: вони можуть поділити припаси, забрати їх першими або вступити в бій.', 'Ящик із припасами · контакт наближається', 'zone-dossier-thumb.webp'],
                ambush: ['Засідка на конвой', 'Колона потрапила в засідку на повороті. Охорона відповідає вогнем, нападники намагаються відірватися; машини й ті, хто вижив, можуть розосередитися.', 'Контакт на дорозі · результат невідомий', 'frontier-convoy-thumb.webp'],
                'bar-defense': ['Атака на Старий Бар', 'Долг утримує базу біля Старого Бара. Зграя мутантів наближається з боку лісу; бійці займають позиції й намагаються не дати прорвати периметр.', 'База Долгу · мутанти наближаються', 'frontier-horde-thumb.webp'],
            },
            factions: { duty: 'Долг', military: 'Військові', free: 'Вільні', freedom: 'Свобода', merc: 'Найманці', science: 'Вчені', bandits: 'Бандити', monolith: 'Моноліт' },
            eventPrefix: { anomaly: 'Детектор посилює сигнал біля', convoy: 'Колона змінює напрямок біля', firefight: 'Постріли чути біля', mutants: 'Помічено рух біля', helicopter: 'Борт помітили над', crash: 'Стовп диму видно біля', trade: 'З’явився сигнал контакту біля', signal: 'Перехоплено радіопередачу біля', patrol: 'Патруль помітили біля', stash: 'Запас знайшли біля', ambush: 'Засідка почалася біля', 'bar-defense': 'Мутанти наближаються до бази Долгу біля' },
            locations: ['Рудого лісу', 'станції Янів', 'північної дороги', 'околиць Прип’яті', 'затопленого селища', 'старого наукового об’єкта'],
            filterNames: { all: 'Уся активність', anomaly: 'Аномалії', conflict: 'Сутички', movement: 'Рух', signals: 'Сигнали / торгівля' },
            death: 'ЗАГИНУВ ·', sheltered: 'Дістався укриття', died: 'Залишився просто неба', convoy: 'Конвой згортає з головної дороги.', helicopter: 'Гелікоптер падає.', crash: 'Удар. Дим позначає місце падіння.', emission: 'Попередження про викид досягає загонів.', allClear: 'Хвиля минула. Зона знову починає рухатися.', newCycle: 'За лінією дерев з’являються нові сліди.', waiting: 'Очікуємо на перший сигнал…', aria: 'Подія: ', newScenario: 'Новий сценарій', playerObserving: 'PLAYER · СПОСТЕРІГАЄ', playerPass: 'PLAYER · ПРОХОДИТЬ ПОВЗ', playerJoin: 'PLAYER · НАБЛИЖАЄТЬСЯ ДО ПОДІЇ', playerShelter: 'PLAYER · ШУКАЄ УКРИТТЯ', playerSafe: 'PLAYER · В УКРИТТІ', playerPassLabel: 'PLAYER ПРОХОДИТЬ ПОВЗ', playerJoinLabel: 'PLAYER НАБЛИЖАЄТЬСЯ', barAttack: 'Мутанти наближаються до бази Долгу біля Старого Бара.', barHeld: 'Долг утримує периметр Старого Бара; мутанти відступають до лісосмуги.', barBreached: 'Зграя мутантів дісталася зовнішнього периметра. Долг відходить до укриттів.', combat: 'Перестрілка стихає. Ті, хто вижив, прочісують місце.', complete: 'П’ятихвилинну презентацію завершено.',
        },
    };

    const factions = [
        { id: 'duty', start: [.42, .45] }, { id: 'military', start: [.77, .32] },
        { id: 'free', start: [.52, .69] }, { id: 'freedom', start: [.67, .57] },
        { id: 'merc', start: [.85, .68] }, { id: 'science', start: [.56, .31] },
        { id: 'bandits', start: [.35, .73] }, { id: 'monolith', start: [.82, .44] },
    ];

    const iconPaths = {
        anomaly: '<path d="M12 3c3 2.2 4.1 4.5 2.2 6.3-1.3 1.2-3.3 1.4-3.8 3.2-.6 2.2 1.7 3.1 3.2 2.1 1.6-1 1.2-3.4.3-4.8 4.4 1.5 6.4 6.1 3.8 9.4-2.9 3.7-9.5 3.3-12.2-.1-2.4-3.1-1.4-7.7 2.4-10.1-.3 2 .6 3.2 1.9 3.4 1.1.2 2-.7 1.8-1.8-.3-1.6-2.8-2.1-2.6-4.5.1-1.1.9-2.1 3-3.1Z"/>',
        convoy: '<path d="M3 7h11v10H3zM14 10h4l3 3v4h-7zM7 17a2 2 0 1 0 4 0m6 0a2 2 0 1 0 4 0M5 10h5m-5 3h3"/>',
        firefight: '<circle cx="12" cy="12" r="7.5"/><circle cx="12" cy="12" r="2"/><path d="M12 1v4m0 14v4M1 12h4m14 0h4M5 5l3 3m8 8 3 3m0-14-3 3m-8 8-3 3"/>',
        mutants: '<path d="M7 12c-2 0-3.5 1.8-3.5 4.1 0 1.6.9 2.5 2.1 2.5 1.1 0 1.5-.8 2.3-.8s1.2.8 2.3.8c1.2 0 2.1-.9 2.1-2.5 0-2.3-1.5-4.1-3.5-4.1H7Zm7 0c-2 0-3.5 1.8-3.5 4.1 0 1.6.9 2.5 2.1 2.5 1.1 0 1.5-.8 2.3-.8s1.2.8 2.3.8c1.2 0 2.1-.9 2.1-2.5 0-2.3-1.5-4.1-3.5-4.1H14ZM7 9a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm4-1a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm4 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm4 1a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z" fill="currentColor" stroke="none"/>',
        helicopter: '<path d="M2 11h8m-3-3v6m4-3 4-2 2 2-3 2h-3m0 0-3 4m3-4-2-4m7 2 3-3m-3 3 4 2m-8-2-4-4M17 13v4m-2 0h4"/>',
        crash: '<path d="m4 4 6 5-2 3 5 2-1 6m3-17-2 5 4 3-4 3m4 2 3 2M3 16l5-1m5 5h7"/><path d="M12 3c1.2 1.6 1.8 2.7 1.8 3.8A1.8 1.8 0 0 1 12 8.5a1.8 1.8 0 0 1-1.8-1.7C10.2 5.7 10.8 4.6 12 3Z"/>',
        trade: '<path d="m4 8 8-4 8 4v9l-8 4-8-4zM4 8l8 4 8-4m-8 4v9m-4-15 8 4"/>',
        signal: '<path d="M12 20V9m-4 11h8m-6-11 2-5 2 5m-6 0a5.7 5.7 0 0 0-1.7 4m9.4 0A5.7 5.7 0 0 0 14 9m-8-2a9.5 9.5 0 0 0 0 13m12 0a9.5 9.5 0 0 0 0-13"/><circle cx="12" cy="8" r="1"/>',
        patrol: '<path d="M4 19c2-5 4-7 8-7s6 2 8 7M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-9 8h18M6 16l-3-2m15 2 3-2"/>',
        stash: '<path d="M4 8h16v12H4zM3 5h18v4H3zm5 7h8m-8 3h5"/>',
        ambush: '<path d="M3 12h5m8 0h5M12 3v5m0 8v5M5 5l4 4m6 6 4 4m0-14-4 4m-6 6-4 4"/><circle cx="12" cy="12" r="5"/>',
        'bar-defense': '<path d="M12 3 20 6v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6zm0 4v10m-5-5h10"/>',
    };

    const random = (min, max) => min + Math.random() * (max - min);
    const integer = (min, max) => Math.floor(random(min, max + 1));
    const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
    const distance = (a, b, c, d) => Math.hypot(a - c, b - d);
    const eventFilter = { anomaly: 'anomaly', convoy: 'movement', firefight: 'conflict', mutants: 'conflict', helicopter: 'movement', crash: 'movement', trade: 'signals', signal: 'signals', patrol: 'movement', stash: 'signals', ambush: 'conflict', 'bar-defense': 'conflict' };
    const eventCodes = { anomaly: 'ANOMALY / FIELD-04', convoy: 'CONVOY / ROUTE-06', firefight: 'CONTACT / ROAD-12', mutants: 'MUTANT / PACK-03', helicopter: 'AIR / LOST-09', crash: 'AIR / CRASH-09', trade: 'CONTACT / TRADE-02', signal: 'RADIO / UNKNOWN-01', patrol: 'PATROL / SECTOR-05', stash: 'SUPPLY / CACHE-07', ambush: 'AMBUSH / ROAD-06', 'bar-defense': 'MUTANT / OLD-BAR-01' };

    document.querySelectorAll('[data-zone-sim]').forEach((root) => {
        const map = root.querySelector('[data-zone-sim-map]');
        const actorsLayer = root.querySelector('[data-zone-sim-actors]');
        const vehiclesLayer = root.querySelector('[data-zone-sim-vehicles]');
        const eventLayer = root.querySelector('[data-zone-sim-events]');
        const deathsLayer = root.querySelector('[data-zone-sim-deaths]');
        const tracerLayer = root.querySelector('[data-zone-sim-tracers]');
        const actionsLayer = root.querySelector('[data-zone-sim-actions]');
        const playerNode = root.querySelector('[data-zone-sim-player]');
        const playerStateNode = root.querySelector('[data-zone-sim-player-state]');
        const playerCopyNode = root.querySelector('[data-zone-sim-player-copy]');
        const passButton = root.querySelector('[data-zone-sim-pass]');
        const joinButton = root.querySelector('[data-zone-sim-join]');
        const seekShelterButton = root.querySelector('[data-zone-sim-seek-shelter]');
        const phaseCopy = root.querySelector('[data-zone-sim-phase-copy]');
        const progressBar = root.querySelector('[data-zone-sim-progress]');
        const emissionSheet = root.querySelector('[data-zone-sim-wave-sheet]');
        const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches || false;
        const en = root.dataset.zoneLanguage === 'en';
        const text = copy[en ? 'en' : 'uk'];
        if (!map || !actorsLayer || !eventLayer || !deathsLayer) return;

        const filters = [...root.querySelectorAll('[data-zone-sim-filter]')];
        const shelters = [...root.querySelectorAll('[data-shelter]')].map((node) => ({
            node, x: Number(node.dataset.x), y: Number(node.dataset.y),
        }));
        const log = root.querySelector('[data-zone-sim-log]');
        const eventRecords = new Map();
        const images = JSON.parse(root.dataset.imageMap || '{}');
        const groups = [];
        let visible = false;
        let initialized = false;
        let ticker = null;
        let phase = 'active';
        let phaseElapsed = 0;
        let phaseDuration = 28;
        let scenarioSeconds = 0;
        let cycle = 1;
        let nextSpawnAt = 5;
        let lastMoveAt = 0;
        let lastTracerAt = 0;
        let lastClockRender = -1;
        let completed = false;
        let selectedEvent = null;
        const player = { x: .49, y: .79, fromX: .49, fromY: .79, toX: .49, toY: .79, moveStart: 0, moveDuration: 0, shelterArrival: 0, heading: 0, mode: 'observing', seekingShelter: false, sheltered: false, dead: false, joined: false };
        const scenarioDuration = 300;
        let mapMetrics = { width: 0, height: 0 };

        const setText = (selector, value) => {
            const node = root.querySelector(selector);
            if (node) node.textContent = value;
        };
        const formatClock = (seconds) => `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
        const logLine = (message) => {
            if (!log) return;
            const line = document.createElement('li');
            line.textContent = message;
            log.prepend(line);
            while (log.children.length > 3) log.lastElementChild.remove();
        };
        const updatePhaseUI = () => {
            root.dataset.phase = phase;
            const [tag, title, description, mapLabel] = text.phases[phase];
            setText('[data-zone-sim-phase-tag]', tag);
            setText('[data-zone-sim-phase-title]', title);
            if (phaseCopy) phaseCopy.textContent = description;
            setText('[data-zone-sim-live-label]', mapLabel);
            setText('[data-zone-sim-countdown]', formatClock(Math.max(0, scenarioDuration - scenarioSeconds)));
            if (progressBar) progressBar.style.transform = `scaleX(${clamp(phaseElapsed / phaseDuration, 0, 1)})`;
            if (seekShelterButton) seekShelterButton.hidden = phase !== 'warning';
        };
        const updateClock = () => {
            if (lastClockRender === scenarioSeconds) return;
            lastClockRender = scenarioSeconds;
            setText('[data-zone-sim-clock]', formatClock(scenarioSeconds));
        };
        const svg = (path) => `<svg viewBox="0 0 24 24" aria-hidden="true">${path}</svg>`;
        const syncMapMetrics = () => {
            const rect = map.getBoundingClientRect();
            const width = Math.max(1, rect.width);
            const height = Math.max(1, rect.height);
            if (width === mapMetrics.width && height === mapMetrics.height) return;
            mapMetrics = { width, height };
        };
        const setNodePosition = (node, x, y) => {
            if (!mapMetrics.width || !mapMetrics.height) syncMapMetrics();
            const normalizedX = clamp(x, .04, .96);
            const normalizedY = clamp(y, .07, .94);
            node.style.setProperty('--x', `${normalizedX * 100}%`);
            node.style.setProperty('--y', `${normalizedY * 100}%`);
            node.style.setProperty('--pos-x', `${normalizedX * mapMetrics.width}px`);
            node.style.setProperty('--pos-y', `${normalizedY * mapMetrics.height}px`);
            if (node.classList.contains('zone-sim__event')) {
                node.dataset.side = normalizedX < .52 ? 'right' : 'left';
                node.dataset.vertical = normalizedY < .36 ? 'below' : 'above';
            }
        };
        const actionLabels = [];
        const addActionLabel = (x, y, message, kind = '', duration = 2.8) => {
            if (!actionsLayer) return;
            const node = document.createElement('span');
            node.className = `zone-sim__action-label${kind ? ` ${kind}` : ''}`;
            node.textContent = message;
            setNodePosition(node, x, y);
            actionsLayer.append(node);
            actionLabels.push({ node, expires: scenarioSeconds + duration });
        };
        const updateActionLabels = () => {
            for (let index = actionLabels.length - 1; index >= 0; index -= 1) {
                if (actionLabels[index].expires <= scenarioSeconds) {
                    actionLabels[index].node.remove();
                    actionLabels.splice(index, 1);
                }
            }
        };
        const playerPositionAt = () => {
            if (!player.moveDuration) return { x: player.x, y: player.y };
            const progress = clamp((scenarioSeconds - player.moveStart) / player.moveDuration, 0, 1);
            const eased = progress * progress * (3 - 2 * progress);
            return { x: player.fromX + (player.toX - player.fromX) * eased, y: player.fromY + (player.toY - player.fromY) * eased };
        };
        const movePlayerTo = (x, y, mode, message, duration = 4.8) => {
            if (!playerNode || player.dead) return;
            const current = playerPositionAt();
            const dx = x - current.x;
            const dy = y - current.y;
            const rect = map.getBoundingClientRect();
            player.heading = Math.atan2(dx * rect.width, -dy * rect.height) * 180 / Math.PI;
            playerNode.style.setProperty('--heading', `${player.heading}deg`);
            playerNode.style.setProperty('--move-duration', `${duration}s`);
            player.fromX = current.x;
            player.fromY = current.y;
            player.toX = clamp(x, .04, .96);
            player.toY = clamp(y, .07, .94);
            player.moveStart = scenarioSeconds;
            player.moveDuration = duration;
            player.shelterArrival = mode === 'shelter' ? scenarioSeconds + duration : 0;
            setNodePosition(playerNode, x, y);
            player.x = player.toX;
            player.y = player.toY;
            player.mode = mode;
            if (mode === 'joined') player.joined = true;
            if (mode === 'pass') player.joined = false;
            player.seekingShelter = mode === 'shelter';
            player.sheltered = false;
            if (playerStateNode) playerStateNode.textContent = mode === 'joined' ? text.playerJoin : mode === 'pass' ? text.playerPass : text.playerShelter;
            if (message) {
                addActionLabel(player.x, player.y - .035, message, mode === 'joined' ? 'is-player' : '', 2.8);
                logLine(message);
            }
        };
        const updatePlayerMovement = () => {
            if (player.seekingShelter && !player.dead && scenarioSeconds >= player.shelterArrival) {
                player.seekingShelter = false;
                player.sheltered = true;
                player.mode = 'shelter';
                player.pendingShelter?.classList.add('is-occupied');
                if (playerStateNode) playerStateNode.textContent = text.playerSafe;
                logLine(`${text.sheltered} · PLAYER`);
            }
        };
        const updatePlayerControls = () => {
            const available = Boolean(selectedEvent && !selectedEvent.removing && phase !== 'complete' && !player.dead);
            if (passButton) passButton.disabled = !available;
            if (joinButton) joinButton.disabled = !available;
            if (playerCopyNode) playerCopyNode.textContent = selectedEvent && !selectedEvent.removing
                ? text.events[selectedEvent.type][2]
                : (en ? 'Select an event on the map, then choose whether to pass by or approach.' : 'Обери подію на мапі й виріши: пройти повз чи наблизитися.');
            if (playerStateNode && !player.dead) playerStateNode.textContent = player.sheltered ? text.playerSafe : player.seekingShelter ? text.playerShelter : player.mode === 'joined' ? text.playerJoin : player.mode === 'pass' ? text.playerPass : text.playerObserving;
        };
        const updateActorNodes = (group, transition = 3.6) => {
            group.nodes.forEach((node, index) => {
                node.style.setProperty('--move-duration', `${transition}s`);
                if (transition === 0) {
                    setNodePosition(node, group.x + group.offsets[index][0], group.y + group.offsets[index][1]);
                }
            });
            if (transition === 0) {
                group.renderX = group.x;
                group.renderY = group.y;
            }
        };
        const addGroup = ({ faction = 'free', x = random(.33, .88), y = random(.2, .81), kind = 'human', size = integer(2, 4), destination = null } = {}) => {
            const nodes = [];
            const offsets = [];
            for (let index = 0; index < size; index += 1) {
                const actor = document.createElement('i');
                actor.className = `zone-sim__actor zone-sim__actor--${kind === 'mutant' ? 'mutant' : faction}`;
                actor.setAttribute('aria-hidden', 'true');
                const offset = [random(-.012, .012), random(-.015, .015)];
                offsets.push(offset);
                actor.classList.add('is-live-motion');
                nodes.push(actor);
                actorsLayer.append(actor);
            }
            const group = { faction, x, y, renderX: x, renderY: y, startX: x, startY: y, nodes, offsets, kind, size, target: null, shelter: null, eta: null, sheltered: false, dead: false, aliveCount: size, destination, speed: random(.72, 1.14) };
            groups.push(group);
            updateActorNodes(group, 0);
            return group;
        };
        const clearEvent = (record) => {
            if (!record || !eventRecords.has(record.id)) return;
            if (selectedEvent === record) {
                selectedEvent = null;
                updatePlayerControls();
            }
            if (document.activeElement === record.node) {
                const next = [...eventRecords.values()].find((item) => item !== record && !item.node.hidden && !item.removing);
                (next?.node || root.querySelector('[data-zone-sim-replay]'))?.focus({ preventScroll: true });
            }
            record.removing = true;
            record.node.classList.add('is-leaving');
            window.setTimeout(() => {
                record.node.remove();
                eventRecords.delete(record.id);
            }, 460);
            (record.groups || (record.group ? [record.group] : [])).forEach((group) => {
                group.nodes.forEach((node) => node.remove());
                const index = groups.indexOf(group);
                if (index >= 0) groups.splice(index, 1);
            });
            record.vehicles?.forEach((node) => node.remove());
            if (record.route) record.route.classList.remove('is-visible');
            if (record.type === 'firefight') updateTracers();
        };
        const applyFilters = () => {
            const checked = filters.filter((input) => input.checked && input.dataset.zoneSimFilter !== 'all').map((input) => input.dataset.zoneSimFilter);
            for (const record of eventRecords.values()) {
                const show = checked.length === 0 || checked.includes(record.filter);
                record.node.hidden = !show;
                if (!show && document.activeElement === record.node) record.node.blur();
            }
        };
        const eventLabel = (type, title, place) => `${text.eventPrefix[type]} ${place}.`;
        const makeEventNode = (type, x, y, id) => {
            const event = text.events[type];
            const filter = eventFilter[type];
            const node = document.createElement('button');
            node.type = 'button';
            node.className = `zone-sim__event zone-sim__event--${type}`;
            node.dataset.kind = type;
            node.dataset.filter = filter;
            node.dataset.level = ['firefight', 'crash', 'mutants', 'ambush', 'bar-defense'].includes(type) ? 'high' : 'low';
            node.dataset.id = id;
            node.dataset.side = x < .52 ? 'right' : 'left';
            node.dataset.vertical = y < .36 ? 'below' : 'above';
            node.setAttribute('aria-label', `${text.aria}${eventCodes[type]} · ${event[0]}. ${event[1]}`);
            node.setAttribute('aria-pressed', 'false');
            node.innerHTML = `<span class="zone-sim__event-glyph">${svg(iconPaths[type] || iconPaths.signal)}</span><span class="zone-sim__event-card"><img src="${images[event[3]] || ''}" width="320" height="180" loading="lazy" decoding="async" alt=""><em>${eventCodes[type]}</em><strong>${event[0]}</strong><small>${event[2]}</small></span>`;
            setNodePosition(node, x, y);
            node.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    node.setAttribute('aria-pressed', 'false');
                    node.blur();
                }
            });
            return node;
        };
        const nearestShelter = (group) => shelters.reduce((best, shelter) => {
            const d = distance(group.x, group.y, shelter.x, shelter.y);
            return !best || d < best.distance ? { shelter, distance: d } : best;
        }, null);
        const addDeathMarker = (group) => {
            const marker = document.createElement('span');
            marker.className = 'zone-sim__death';
            marker.setAttribute('role', 'img');
            marker.setAttribute('aria-label', `${text.death} ${formatClock(scenarioSeconds)}`);
            setNodePosition(marker, group.x, group.y);
            marker.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a7 7 0 0 0-7 7v2.2c0 1.2-.4 2.1-1 2.8l2 1.8c1-.5 1.7-.8 2.3-.8.8 0 1.2.7 2.2.7s1.4-.7 2.5-.7 1.5.7 2.4.7 1.3-.7 2.2-.7c.7 0 1.4.3 2.4.8l2-1.8c-.7-.7-1.1-1.6-1.1-2.8V10a7 7 0 0 0-6.9-7Z"/><path d="M9 10v2m6-2v2M9 16h6m-3 3v2"/></svg><small>${text.death} ${formatClock(scenarioSeconds)}</small>`;
            deathsLayer.append(marker);
            group.nodes.forEach((node) => node.classList.add('is-dead'));
            group.dead = true;
            group.aliveCount = 0;
            logLine(`${text.died} · ${formatClock(scenarioSeconds)}`);
        };
        const addCasualtyMarker = (x, y, caption = text.death) => {
            const marker = document.createElement('span');
            marker.className = 'zone-sim__death';
            marker.setAttribute('role', 'img');
            marker.setAttribute('aria-label', `${caption} ${formatClock(scenarioSeconds)}`);
            setNodePosition(marker, x, y);
            marker.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a7 7 0 0 0-7 7v2.2c0 1.2-.4 2.1-1 2.8l2 1.8c1-.5 1.7-.8 2.3-.8.8 0 1.2.7 2.2.7s1.4-.7 2.5-.7 1.5.7 2.4.7 1.3-.7 2.2-.7c.7 0 1.4.3 2.4.8l2-1.8c-.7-.7-1.1-1.6-1.1-2.8V10a7 7 0 0 0-6.9-7Z"/><path d="M9 10v2m6-2v2M9 16h6m-3 3v2"/></svg><small>' + caption + ' ' + formatClock(scenarioSeconds) + '</small>';
            deathsLayer.append(marker);
        };
        const killPlayer = (position) => {
            if (player.dead) return;
            player.dead = true;
            player.x = player.toX = player.fromX = position.x;
            player.y = player.toY = player.fromY = position.y;
            player.moveDuration = 0;
            playerNode?.style.setProperty('--move-duration', '0s');
            if (playerNode) setNodePosition(playerNode, position.x, position.y);
            player.seekingShelter = false;
            player.sheltered = false;
            playerNode?.classList.add('is-dead');
            playerNode?.setAttribute('aria-label', en ? 'PLAYER marker · lost in the emission' : 'Маркер PLAYER · загинув під час викиду');
            addCasualtyMarker(position.x, position.y, en ? 'PLAYER · LOST' : 'PLAYER · ЗАГИНУВ');
            if (playerStateNode) playerStateNode.textContent = en ? 'PLAYER · LOST IN THE EMISSION' : 'PLAYER · ЗАГИНУВ ПІД ЧАС ВИКИДУ';
            logLine(en ? 'PLAYER did not reach shelter before the emission.' : 'PLAYER не встиг дістатися укриття до приходу викиду.');
            updatePlayerControls();
        };
        const killOne = (group) => {
            if (!group || group.dead || !group.nodes.length) return false;
            const index = integer(0, group.nodes.length - 1);
            const node = group.nodes.splice(index, 1)[0];
            const offset = group.offsets.splice(index, 1)[0] || [0, 0];
            addCasualtyMarker(group.x + offset[0], group.y + offset[1]);
            node.remove();
            group.aliveCount = Math.max(0, group.aliveCount - 1);
            if (!group.aliveCount) group.dead = true;
            return true;
        };
        const drawTracer = (from, to, team = 'hostile') => {
            if (!tracerLayer || !from || !to) return;
            const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
            line.setAttribute('x1', String(from.x * 1000));
            line.setAttribute('y1', String(from.y * 560));
            line.setAttribute('x2', String(to.x * 1000));
            line.setAttribute('y2', String(to.y * 560));
            line.dataset.team = team;
            tracerLayer.append(line);
            window.setTimeout(() => line.remove(), 1450);
        };
        const updateTracers = () => {
            if (!tracerLayer) return;
            const fights = [...eventRecords.values()].filter((record) => record.type === 'firefight' && record.combat && !record.removing);
            fights.forEach((fight) => {
                const shooterSide = integer(0, 1);
                const shooter = fight.combat.teams[shooterSide].filter((group) => !group.dead && group.aliveCount > 0)[0];
                const target = fight.combat.teams[1 - shooterSide].filter((group) => !group.dead && group.aliveCount > 0)[0];
                if (shooter && target) drawTracer(shooter, target, shooterSide ? 'hostile' : 'friendly');
            });
        };
        const createEvent = (type, { x = random(.34, .9), y = random(.18, .83), life = integer(16, 27), initial = false, fixed = false } = {}) => {
            if (eventRecords.size >= 6) {
                const oldest = [...eventRecords.values()].filter((record) => !record.removing && !record.pinned).sort((a, b) => a.created - b.created)[0];
                if (oldest) clearEvent(oldest);
            }
            if (!fixed) for (let attempt = 0; attempt < 12; attempt += 1) {
                if ([...eventRecords.values()].every((item) => item.removing || distance(item.x, item.y, x, y) > .19)) break;
                x = random(.34, .9);
                y = random(.18, .83);
            }
            const id = `zone-event-${cycle}-${Math.random().toString(36).slice(2, 8)}`;
            const node = makeEventNode(type, x, y, id);
            const record = { id, type, filter: eventFilter[type], x, y, node, life, created: scenarioSeconds, route: null, group: null, groups: [], combat: null, pinned: type === 'bar-defense', isConvoy: ['convoy', 'ambush'].includes(type), ambushPending: type === 'convoy' && Math.random() < .28, ambushStarted: type === 'ambush', flight: 0, routeProgress: random(0, .24), participants: integer(2, 4), removing: false };
            eventRecords.set(id, record);
            eventLayer.append(node);
            if (['convoy', 'ambush'].includes(type) && vehiclesLayer) {
                record.vehicles = Array.from({ length: 4 }, (_, index) => {
                    const vehicle = document.createElement('span');
                    vehicle.className = `zone-sim__vehicle${index === 1 || index === 2 ? ' zone-sim__vehicle--truck' : ' zone-sim__vehicle--escort'}`;
                    vehiclesLayer.append(vehicle);
                    return vehicle;
                });
            }
            const route = ['convoy', 'ambush'].includes(type) ? root.querySelector('[data-zone-sim-convoy-route]') : (type === 'bar-defense' ? root.querySelector('[data-zone-sim-defense-route]') : (type === 'mutants' ? root.querySelector('[data-zone-sim-mutant-route]') : null));
            if (route) {
                record.route = route;
                route.classList.add('is-visible');
                route.setAttribute('d', ['convoy', 'ambush'].includes(type)
                    ? `M${x * 1000 - 140} ${y * 560 + 90} C${x * 1000 - 40} ${y * 560 + 120},${x * 1000 + 50} ${y * 560 - 100},${Math.min(940, x * 1000 + 230)} ${Math.max(70, y * 560 - 50)}`
                    : type === 'bar-defense'
                        ? `M${x * 1000 - 155} ${y * 560 + 95} Q${x * 1000 - 90} ${y * 560 + 35},${x * 1000} ${y * 560}`
                        : `M${x * 1000} ${y * 560} Q${x * 1000 + 100} ${y * 560 - 90},610 210`);
            }
            if (type === 'mutants') {
                record.group = addGroup({ x, y, kind: 'mutant', size: integer(3, 5), destination: [.61, .37] });
                record.groups.push(record.group);
            }
            if (type === 'firefight' || type === 'ambush') {
                const attackers = addGroup({ faction: type === 'ambush' ? 'bandits' : 'duty', x: x - .035, y: y + .018, size: integer(3, 4) });
                const defenders = addGroup({ faction: type === 'ambush' ? 'military' : 'bandits', x: x + .035, y: y - .018, size: integer(3, 4) });
                attackers.engaged = true;
                defenders.engaged = true;
                record.groups.push(attackers, defenders);
                record.combat = { context: type, teams: [[attackers], [defenders]], nextShot: scenarioSeconds + 1, endsAt: scenarioSeconds + integer(14, 21) };
                record.life = Math.max(record.life, record.combat.endsAt - scenarioSeconds + 2);
            }
            if (type === 'bar-defense') {
                const guards = addGroup({ faction: 'duty', x, y, size: integer(4, 5) });
                const pack = addGroup({ x: x - .095, y: y + .07, kind: 'mutant', size: integer(4, 6), destination: [x, y] });
                guards.engaged = true;
                pack.engaged = true;
                record.groups.push(guards, pack);
                record.guardGroup = guards;
                record.group = pack;
                record.combat = { context: type, guards, pack, nextShot: scenarioSeconds + 1, nextMelee: scenarioSeconds + 6, endsAt: scenarioSeconds + integer(18, 24) };
                record.life = Math.max(record.life, record.combat.endsAt - scenarioSeconds + 3);
                logLine(text.barAttack);
                addActionLabel(x, y, en ? 'DUTY · HOLD THE PERIMETER' : 'ДОЛГ · УТРИМУВАТИ ПЕРИМЕТР', 'is-alert', 3.1);
            }
            if (type === 'stash') {
                const first = addGroup({ faction: 'free', x: x - .06, y: y - .04, size: 3, destination: [x, y] });
                const second = addGroup({ faction: 'merc', x: x + .07, y: y + .04, size: 3, destination: [x, y] });
                first.engaged = true;
                second.engaged = true;
                record.groups.push(first, second);
                record.cacheGroups = [first, second];
                record.life = Math.max(record.life, 26);
            }
            if (type === 'patrol') {
                record.group = addGroup({ faction: ['duty', 'freedom', 'military', 'free'][integer(0, 3)], x, y, size: integer(3, 5), destination: [clamp(x + random(-.16, .16), .34, .9), clamp(y + random(-.13, .13), .2, .84)] });
                record.groups.push(record.group);
            }
            node.addEventListener('click', () => {
                for (const other of eventRecords.values()) other.node.setAttribute('aria-pressed', String(other === record));
                selectedEvent = record;
                updatePlayerControls();
            });
            if (initial) {
                const place = text.locations[integer(0, text.locations.length - 1)];
                logLine(`${eventLabel(type, text.events[type][0], place)} · ${formatClock(scenarioSeconds)}`);
            }
            applyFilters();
            return record;
        };
        const startConvoyAmbush = (record) => {
            if (record.ambushStarted || record.removing) return;
            record.ambushStarted = true;
            const attackers = addGroup({ faction: 'bandits', x: record.x - .045, y: record.y + .045, size: integer(3, 4) });
            const escorts = addGroup({ faction: 'military', x: record.x + .025, y: record.y - .02, size: integer(3, 4) });
            attackers.engaged = true;
            escorts.engaged = true;
            record.groups.push(attackers, escorts);
            record.combat = { context: 'convoy-ambush', teams: [[attackers], [escorts]], nextShot: scenarioSeconds + .8, endsAt: scenarioSeconds + integer(12, 18) };
            record.filter = 'conflict';
            record.node.dataset.filter = 'conflict';
            record.node.dataset.level = 'high';
            const code = record.node.querySelector('.zone-sim__event-card em');
            const status = record.node.querySelector('.zone-sim__event-card small');
            if (code) code.textContent = eventCodes.ambush;
            if (status) status.textContent = text.events.ambush[2];
            logLine(en ? 'The convoy column is ambushed. Escorts return fire; the drivers scatter for cover.' : 'На конвой напали із засідки. Охорона відповідає вогнем, водії шукають укриття.');
            addActionLabel(record.x, record.y, en ? 'AMBUSH · ESCORTS ENGAGED' : 'ЗАСІДКА · ОХОРОНА ВСТУПИЛА В БІЙ', 'is-alert', 3);
            applyFilters();
        };
        const randomEventType = () => {
            const available = ['anomaly', 'convoy', 'firefight', 'mutants', 'helicopter', 'trade', 'signal', 'patrol', 'stash', 'ambush', 'bar-defense'];
            const present = new Set([...eventRecords.values()].filter((item) => !item.removing).map((item) => item.type));
            const pool = available.filter((type) => !present.has(type));
            return pool.length ? pool[integer(0, pool.length - 1)] : null;
        };
        const moveActiveGroups = () => {
            groups.forEach((group) => {
                if (group.dead || group.sheltered || group.engaged || group.kind === 'mutant') return;
                group.x = clamp(group.x + random(-.045, .045), .32, .91);
                group.y = clamp(group.y + random(-.035, .035), .18, .84);
                updateActorNodes(group, random(4.5, 7));
            });
        };
        let actorMotionFrame = 0;
        let actorMotionTime = 0;
        const renderActorMotion = (time) => {
            if (!visible || document.hidden || completed) {
                actorMotionFrame = 0;
                return;
            }
            syncMapMetrics();
            const delta = actorMotionTime ? Math.min(.08, (time - actorMotionTime) / 1000) : 0;
            actorMotionTime = time;
            const blend = 1 - Math.exp(-delta * 2.15);
            groups.forEach((group) => {
                if (group.renderX === undefined) {
                    group.renderX = group.x;
                    group.renderY = group.y;
                }
                group.renderX += (group.x - group.renderX) * blend;
                group.renderY += (group.y - group.renderY) * blend;
                group.nodes.forEach((node, index) => {
                    if (!node.isConnected) return;
                    setNodePosition(node, group.renderX + group.offsets[index][0], group.renderY + group.offsets[index][1]);
                });
            });
            actorMotionFrame = window.requestAnimationFrame(renderActorMotion);
        };
        const moveConvoysAndAircraft = () => {
            for (const record of eventRecords.values()) {
                if (record.removing) continue;
                if (record.type === 'convoy') {
                    if (record.combat?.context === 'convoy-ambush') continue;
                    record.routeProgress = Math.min(1, record.routeProgress + random(.06, .13));
                    record.x += random(.014, .035);
                    record.y += random(-.018, .018);
                    if (record.x > .9 || record.routeProgress >= 1) {
                        record.x = random(.34, .42);
                        record.y = random(.4, .7);
                        record.routeProgress = 0;
                        logLine(text.convoy);
                    }
                    setNodePosition(record.node, record.x, record.y);
                    record.vehicles?.forEach((vehicle, index) => {
                        const vehicleX = clamp(record.x - index * .023, .04, .96);
                        const vehicleY = clamp(record.y - index * .005, .07, .94);
                        const rect = map.getBoundingClientRect();
                        vehicle.style.setProperty('--heading', `${Math.atan2((record.y - (record.previousY ?? record.y)) * rect.height, .023 * rect.width) * 180 / Math.PI}deg`);
                        setNodePosition(vehicle, vehicleX, vehicleY);
                    });
                    record.previousY = record.y;
                    record.route?.setAttribute('d', `M${Math.max(30, record.x * 1000 - 210)} ${record.y * 560 + 62} C${record.x * 1000 - 90} ${record.y * 560 + 125},${record.x * 1000 + 75} ${record.y * 560 - 105},${Math.min(965, record.x * 1000 + 110)} ${Math.max(70, record.y * 560 - 34)}`);
                    if (record.ambushPending && !record.ambushStarted && record.routeProgress >= .4) startConvoyAmbush(record);
                } else if (record.type === 'mutants' && record.group && !record.group.dead) {
                    const target = record.group.destination;
                    record.group.x = clamp(record.group.x + Math.sign(target[0] - record.group.x) * .018, .32, .92);
                    record.group.y = clamp(record.group.y + Math.sign(target[1] - record.group.y) * .016, .15, .88);
                    record.x = record.group.x;
                    record.y = record.group.y;
                    setNodePosition(record.node, record.x, record.y);
                    updateActorNodes(record.group, 3.5);
                } else if (record.type === 'stash' && record.cacheGroups && !record.combat) {
                    record.cacheGroups.forEach((group, index) => {
                        if (group.dead) return;
                        const target = [record.x + (index ? .015 : -.015), record.y + (index ? .012 : -.012)];
                        group.x += Math.sign(target[0] - group.x) * .018;
                        group.y += Math.sign(target[1] - group.y) * .016;
                        updateActorNodes(group, 4.5);
                    });
                    const [first, second] = record.cacheGroups;
                    if (distance(first.x, first.y, record.x, record.y) < .065 && distance(second.x, second.y, record.x, record.y) < .065) {
                        record.combat = { context: 'stash', teams: [[first], [second]], nextShot: scenarioSeconds + 2, endsAt: scenarioSeconds + integer(9, 15) };
                        logLine(en ? 'Two groups reach the cache at almost the same time.' : 'Дві групи майже одночасно дісталися ящика.');
                        addActionLabel(record.x, record.y, en ? 'CACHE · CONTESTED' : 'ЗАПАС · СПІРНИЙ', 'is-alert', 2.8);
                    }
                } else if (record.type === 'bar-defense' && record.group && !record.group.dead && record.group.destination) {
                    const target = record.group.destination;
                    record.group.x = clamp(record.group.x + Math.sign(target[0] - record.group.x) * .012, .12, .92);
                    record.group.y = clamp(record.group.y + Math.sign(target[1] - record.group.y) * .011, .15, .88);
                    updateActorNodes(record.group, 4.2);
                } else if (record.type === 'patrol' && record.group && !record.group.dead && record.group.destination) {
                    const destination = record.group.destination;
                    if (distance(record.group.x, record.group.y, destination[0], destination[1]) < .035) {
                        record.group.destination = [clamp(record.group.x + random(-.17, .17), .34, .9), clamp(record.group.y + random(-.14, .14), .2, .84)];
                    }
                    record.group.x += Math.sign(record.group.destination[0] - record.group.x) * .009;
                    record.group.y += Math.sign(record.group.destination[1] - record.group.y) * .008;
                    record.x = record.group.x;
                    record.y = record.group.y;
                    setNodePosition(record.node, record.x, record.y);
                    updateActorNodes(record.group, 4.5);
                }
            }
        };
        const finishCombat = (record) => {
            if (!record.combat || record.combat.resolved) return;
            const combat = record.combat;
            combat.resolved = true;
            if (combat.context === 'bar-defense') {
                const defendersAlive = combat.guards.aliveCount > 0;
                const mutantsAlive = combat.pack.aliveCount > 0;
                if (defendersAlive) {
                    logLine(text.barHeld);
                    addActionLabel(record.x, record.y - .04, en ? 'DUTY · PERIMETER HELD' : 'ДОЛГ · ПЕРИМЕТР УТРИМАНО', 'is-alert', 3.1);
                    if (mutantsAlive) combat.pack.destination = [clamp(record.x - .19, .08, .9), clamp(record.y - .12, .12, .88)];
                } else {
                    logLine(text.barBreached);
                    addActionLabel(record.x, record.y - .04, en ? 'PERIMETER BREACHED' : 'ПЕРИМЕТР ПРОРВАНО', 'is-alert', 3.1);
                }
                record.combat = null;
                return;
            }
            if (combat.teams) {
                const aliveCounts = combat.teams.map((team) => team.reduce((sum, group) => sum + group.aliveCount, 0));
                const outcome = aliveCounts[0] === aliveCounts[1] ? (en ? 'CONTACT BROKEN' : 'КОНТАКТ ПЕРЕРВАНО') : (en ? 'LOOTING' : 'МАРОДЕРСТВО');
                addActionLabel(record.x, record.y, outcome, 'is-loot', 3);
                logLine(text.combat);
            }
            record.combat = null;
        };
        const advanceCombat = () => {
            for (const record of eventRecords.values()) {
                const combat = record.combat;
                if (!combat || record.removing) continue;
                if (combat.context === 'bar-defense') {
                    const guardsAlive = combat.guards.aliveCount > 0;
                    const mutantsAlive = combat.pack.aliveCount > 0;
                    if (!guardsAlive || !mutantsAlive || scenarioSeconds >= combat.endsAt) {
                        finishCombat(record);
                        continue;
                    }
                    if (scenarioSeconds >= combat.nextShot) {
                        drawTracer(combat.guards, combat.pack, 'friendly');
                        addActionLabel(combat.guards.x, combat.guards.y - .02, en ? 'DUTY · FIRING' : 'ДОЛГ · ВОГОНЬ', 'is-alert', 1.9);
                        if (Math.random() < .37) killOne(combat.pack);
                        combat.nextShot = scenarioSeconds + random(1.4, 2.2);
                    }
                    if (scenarioSeconds >= combat.nextMelee && combat.pack.aliveCount && combat.guards.aliveCount) {
                        addActionLabel(combat.pack.x, combat.pack.y, en ? 'PACK · CLOSING IN' : 'ЗГРАЯ · ЗБЛИЖУЄТЬСЯ', 'is-alert', 2.2);
                        if (Math.random() < .24) killOne(combat.guards);
                        combat.nextMelee = scenarioSeconds + random(3.8, 5.4);
                    }
                    continue;
                }
                if (!combat.teams) continue;
                const activeTeams = combat.teams.map((team) => team.filter((group) => group.aliveCount > 0));
                if (!activeTeams[0].length || !activeTeams[1].length || scenarioSeconds >= combat.endsAt) {
                    finishCombat(record);
                    continue;
                }
                if (scenarioSeconds < combat.nextShot) continue;
                const shooterSide = integer(0, 1);
                const shooter = activeTeams[shooterSide][integer(0, activeTeams[shooterSide].length - 1)];
                const target = activeTeams[1 - shooterSide][integer(0, activeTeams[1 - shooterSide].length - 1)];
                drawTracer(shooter, target, shooterSide ? 'hostile' : 'friendly');
                addActionLabel(shooter.x, shooter.y, en ? 'CONTACT · FIRING' : 'КОНТАКТ · ВОГОНЬ', 'is-alert', 1.7);
                if (Math.random() < (combat.context === 'ambush' ? .34 : .3)) killOne(target);
                combat.nextShot = scenarioSeconds + random(.8, 1.6);
            }
        };
        const advanceAircraft = () => {
            for (const record of eventRecords.values()) {
                if (record.type !== 'helicopter' || record.removing) continue;
                record.flight += 1;
                record.x = clamp(record.x + .037, .34, .92);
                record.y += Math.sin(record.flight / 2) * .012;
                setNodePosition(record.node, record.x, record.y);
                if (record.flight < 8) continue;
                record.type = 'crash';
                record.filter = eventFilter.crash;
                record.node.className = 'zone-sim__event zone-sim__event--crash';
                record.node.dataset.kind = 'crash';
                record.node.dataset.filter = eventFilter.crash;
                record.node.dataset.level = 'high';
                const event = text.events.crash;
                record.node.setAttribute('aria-label', `${text.aria}${eventCodes.crash} · ${event[0]}. ${event[1]}`);
                record.node.innerHTML = `<span class="zone-sim__event-glyph">${svg(iconPaths.crash)}</span><span class="zone-sim__event-card"><img src="${images[event[3]] || ''}" width="320" height="180" loading="lazy" decoding="async" alt=""><em>${eventCodes.crash}</em><strong>${event[0]}</strong><small>${event[2]}</small></span>`;
                record.life = Math.max(record.life, 14);
                logLine(text.crash);
                if (selectedEvent === record) updatePlayerControls();
                applyFilters();
            }
        };
        const prepareShelters = () => {
            logLine(text.emission);
            groups.forEach((group) => {
                if (group.dead || group.kind === 'mutant') return;
                const nearest = nearestShelter(group);
                group.shelter = nearest.shelter;
                group.target = { x: nearest.shelter.x, y: nearest.shelter.y };
                const speed = random(31, 50) * group.speed;
                group.eta = nearest.distance * speed;
                const available = 5 + group.y * 25;
                group.canReach = group.eta <= available * random(.76, 1.08) && Math.random() < .72;
                group.moveStart = { x: group.x, y: group.y };
                group.moveStartedAt = scenarioSeconds;
                group.moveDuration = Math.max(1, group.eta + (group.canReach ? 0 : random(8, 16)));
                updateActorNodes(group, Math.min(9, Math.max(2.5, group.eta)));
            });
        };
        const updateShelterMovement = () => {
            groups.forEach((group) => {
                if (!group.target || group.dead || group.sheltered || !group.moveStart) return;
                const progress = clamp((scenarioSeconds - group.moveStartedAt) / group.moveDuration, 0, 1);
                group.x = group.moveStart.x + (group.target.x - group.moveStart.x) * progress;
                group.y = group.moveStart.y + (group.target.y - group.moveStart.y) * progress;
                updateActorNodes(group, 1.15);
                if (progress >= 1 && group.canReach) {
                    group.sheltered = true;
                    group.x = group.shelter.x;
                    group.y = group.shelter.y;
                    group.shelter.node.classList.add('is-occupied');
                    updateActorNodes(group, 1.2);
                    logLine(`${text.sheltered} · ${text.factions[group.faction]}`);
                }
            });
        };
        const waveAt = (x, progress) => clamp(progress + Math.sin(x * 13.5) * .025 + Math.sin(x * 29 + .7) * .012, 0, 1);
        const runEmissionStep = () => {
            const progress = clamp(phaseElapsed / phaseDuration, 0, 1);
            root.style.setProperty('--wave-progress', `${progress * 50}%`);
            if (reducedMotion && emissionSheet) emissionSheet.style.transform = `translate3d(0,${progress * 50}%,0)`;
            if (!player.sheltered && !player.dead) {
                const position = playerPositionAt();
                if (position.y <= waveAt(position.x, progress)) killPlayer(position);
            }
            groups.forEach((group) => {
                if (group.dead || group.kind === 'mutant') return;
                if (!group.sheltered && group.y <= waveAt(group.x, progress)) addDeathMarker(group);
            });
            groups.filter((group) => group.kind === 'mutant' && !group.dead).forEach((group) => {
                if (group.y <= waveAt(group.x, progress)) addDeathMarker(group);
            });
        };
        const clearScene = () => {
            eventRecords.forEach((record) => {
                record.node.remove();
                record.route?.classList.remove('is-visible');
                record.group?.nodes.forEach((node) => node.remove());
            });
            eventRecords.clear();
            groups.forEach((group) => group.nodes.forEach((node) => node.remove()));
            groups.length = 0;
            vehiclesLayer?.replaceChildren();
            deathsLayer.replaceChildren();
            tracerLayer?.replaceChildren();
            actionsLayer?.replaceChildren();
            actionLabels.length = 0;
            selectedEvent = null;
            updatePlayerControls();
            root.querySelector('[data-zone-sim-convoy-route]')?.setAttribute('d', '');
            root.querySelector('[data-zone-sim-mutant-route]')?.setAttribute('d', '');
            root.querySelector('[data-zone-sim-defense-route]')?.setAttribute('d', '');
            root.querySelectorAll('[data-shelter]').forEach((shelter) => {
                shelter.classList.remove('is-occupied');
            });
        };
        const populateScene = () => {
            clearScene();
            if (player.dead) addCasualtyMarker(player.x, player.y, en ? 'PLAYER · LOST' : 'PLAYER · ЗАГИНУВ');
            root.querySelector('[data-zone-sim-empty]')?.setAttribute('hidden', '');
            factions.forEach((faction) => addGroup({ faction: faction.id, x: faction.start[0] + random(-.06, .06), y: faction.start[1] + random(-.07, .07), size: integer(2, 4) }));
            ['anomaly', 'convoy', 'firefight', 'mutants', 'trade'].sort(() => Math.random() - .5).forEach((type) => createEvent(type, { initial: true, life: integer(22, 32) }));
            createEvent('bar-defense', { x: .34, y: .28, life: 31, initial: true, fixed: true });
            logLine(text.newCycle);
            nextSpawnAt = scenarioSeconds + integer(4, 7);
            lastMoveAt = scenarioSeconds;
            lastTracerAt = scenarioSeconds;
            updateTracers();
        };
        const advancePhase = () => {
            if (phase === 'active') {
                phase = 'warning';
                phaseElapsed = 0;
                phaseDuration = integer(4, 6);
                prepareShelters();
            } else if (phase === 'warning') {
                phase = 'emission';
                phaseElapsed = 0;
                phaseDuration = integer(20, 30);
                root.style.setProperty('--emission-duration', `${phaseDuration}s`);
                if (emissionSheet && reducedMotion) emissionSheet.style.transform = 'translate3d(0,0,0)';
            } else if (phase === 'emission') {
                phase = 'recovery';
                phaseElapsed = 0;
                phaseDuration = 8;
                root.style.setProperty('--wave-progress', '50%');
                if (player.sheltered && !player.dead) {
                    player.sheltered = false;
                    player.mode = 'observing';
                    player.pendingShelter = null;
                    if (playerStateNode) playerStateNode.textContent = text.playerObserving;
                }
                logLine(text.allClear);
            } else {
                cycle += 1;
                phase = 'active';
                phaseElapsed = 0;
                phaseDuration = integer(23, 31);
                populateScene();
            }
            updatePhaseUI();
        };
        const finishScenario = () => {
            completed = true;
            phase = 'complete';
            phaseElapsed = phaseDuration = 1;
            updatePhaseUI();
            updatePlayerControls();
            logLine(text.complete);
            root.classList.remove('is-running');
            if (ticker !== null) {
                window.clearInterval(ticker);
                ticker = null;
            }
        };
        const tick = () => {
            if (!visible || document.hidden || completed) return;
            scenarioSeconds += 1;
            updateClock();
            if (scenarioSeconds >= scenarioDuration) {
                finishScenario();
                return;
            }
            phaseElapsed += 1;
            advanceCombat();
            updateActionLabels();
            updatePlayerMovement();
            if (phase === 'active') {
                advanceAircraft();
                if (scenarioSeconds - lastMoveAt >= 3) {
                    moveActiveGroups();
                    moveConvoysAndAircraft();
                    lastMoveAt = scenarioSeconds;
                }
                [...eventRecords.values()].forEach((record) => {
                    if (record.removing) return;
                    record.life -= 1;
                    if (record.life <= 0) clearEvent(record);
                });
                if (scenarioSeconds >= nextSpawnAt) {
                    const nextType = randomEventType();
                    if (nextType) {
                        const x = random(.35, .89);
                        const y = random(.2, .81);
                        createEvent(nextType, { x, y, life: integer(13, 24) });
                        const place = text.locations[integer(0, text.locations.length - 1)];
                        logLine(`${eventLabel(nextType, text.events[nextType][0], place)} · ${formatClock(scenarioSeconds)}`);
                    }
                    nextSpawnAt = scenarioSeconds + integer(5, 10);
                }
                if (scenarioSeconds - lastTracerAt >= 4) {
                    updateTracers();
                    lastTracerAt = scenarioSeconds;
                }
            } else if (phase === 'warning' || phase === 'emission') {
                updateShelterMovement();
                if (phase === 'emission') {
                if (scenarioSeconds - lastMoveAt >= 1) {
                    moveConvoysAndAircraft();
                    lastMoveAt = scenarioSeconds;
                }
                runEmissionStep();
                }
            }
            updatePhaseUI();
            if (phaseElapsed >= phaseDuration) advancePhase();
        };
        const syncRunState = () => {
            const shouldRun = visible && !document.hidden && !completed;
            root.classList.toggle('is-running', shouldRun);
            if (shouldRun && !initialized) {
                initialized = true;
                syncMapMetrics();
                populateScene();
                updatePhaseUI();
                updateClock();
            }
            if (shouldRun && ticker === null) ticker = window.setInterval(tick, 1000);
            if (shouldRun && actorMotionFrame === 0) {
                actorMotionTime = 0;
                actorMotionFrame = window.requestAnimationFrame(renderActorMotion);
            }
            if (!shouldRun && ticker !== null) {
                window.clearInterval(ticker);
                ticker = null;
            }
        };

        filters.forEach((input) => input.addEventListener('change', () => {
            const all = filters.find((item) => item.dataset.zoneSimFilter === 'all');
            if (input.dataset.zoneSimFilter === 'all' && input.checked) filters.forEach((item) => { if (item !== input) item.checked = false; });
            else if (input.checked && all) all.checked = false;
            if (all) all.checked = !filters.some((item) => item.dataset.zoneSimFilter !== 'all' && item.checked);
            applyFilters();
        }));
        root.querySelector('[data-zone-sim-replay]')?.addEventListener('click', () => {
            if (!initialized) initialized = true;
            scenarioSeconds = 0;
            lastClockRender = -1;
            completed = false;
            cycle += 1;
            phase = 'active';
            phaseElapsed = 0;
            phaseDuration = integer(23, 31);
            root.style.removeProperty('--wave-progress');
            if (emissionSheet) emissionSheet.style.removeProperty('transform');
            if (log) log.replaceChildren();
            player.x = .49;
            player.y = .79;
            player.fromX = player.toX = .49;
            player.fromY = player.toY = .79;
            player.moveStart = 0;
            player.moveDuration = 0;
            player.shelterArrival = 0;
            player.seekingShelter = false;
            player.pendingShelter = null;
            player.heading = 0;
            player.mode = 'observing';
            player.dead = false;
            player.joined = false;
            player.sheltered = false;
            if (playerNode) {
                playerNode.classList.remove('is-dead');
                playerNode.style.setProperty('--heading', '0deg');
                playerNode.style.setProperty('--move-duration', '0s');
                playerNode.setAttribute('aria-label', en ? 'PLAYER marker' : 'Маркер PLAYER');
                setNodePosition(playerNode, player.x, player.y);
            }
            if (playerStateNode) playerStateNode.textContent = text.playerObserving;
            populateScene();
            updatePhaseUI();
            updateClock();
            syncRunState();
        });
        passButton?.addEventListener('click', () => {
            if (!selectedEvent || selectedEvent.removing) return;
            const direction = player.x >= selectedEvent.x ? 1 : -1;
            const targetX = clamp(selectedEvent.x + direction * random(.105, .145), .08, .92);
            const targetY = clamp(selectedEvent.y + (player.y >= selectedEvent.y ? .09 : -.09), .12, .88);
            movePlayerTo(targetX, targetY, 'pass', text.playerPassLabel, 5.2);
            player.sheltered = false;
        });
        joinButton?.addEventListener('click', () => {
            if (!selectedEvent || selectedEvent.removing) return;
            const targetX = clamp(selectedEvent.x + random(-.055, .055), .08, .92);
            const targetY = clamp(selectedEvent.y + random(.045, .075), .12, .88);
            movePlayerTo(targetX, targetY, 'joined', text.playerJoinLabel, 4.4);
        });
        seekShelterButton?.addEventListener('click', () => {
            const nearest = nearestShelter(player);
            if (!nearest) return;
            player.pendingShelter = nearest.shelter.node;
            movePlayerTo(nearest.shelter.x, nearest.shelter.y, 'shelter', en ? 'PLAYER RUNS TO COVER' : 'PLAYER БІЖИТЬ В УКРИТТЯ', 5.3);
        });
        shelters.forEach(({ node, x, y }) => {
            node.style.setProperty('--x', `${x * 100}%`);
            node.style.setProperty('--y', `${y * 100}%`);
        });
        setNodePosition(playerNode, player.x, player.y);
        updatePlayerControls();
        updatePhaseUI();

        document.addEventListener('visibilitychange', syncRunState);
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                visible = entries.some((entry) => entry.isIntersecting && entry.intersectionRatio >= .06);
                syncRunState();
            }, { threshold: [0, .06, .18] });
            observer.observe(map);
        } else {
            visible = true;
            syncRunState();
        }
    });
})();
