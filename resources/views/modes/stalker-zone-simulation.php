<?php
$zoneFactionNames = $isEnglish ? [
    'duty' => 'Duty', 'military' => 'Military', 'free' => 'Free stalkers', 'freedom' => 'Freedom',
    'merc' => 'Mercenaries', 'science' => 'Scientists', 'bandits' => 'Bandits', 'monolith' => 'Monolith',
] : [
    'duty' => 'Долг', 'military' => 'Військові', 'free' => 'Вільні', 'freedom' => 'Свобода',
    'merc' => 'Найманці', 'science' => 'Вчені', 'bandits' => 'Бандити', 'monolith' => 'Моноліт',
];
?>
<?php
$zoneEventImages = array_combine(
    ['zone-artifact-thumb.webp', 'frontier-convoy-thumb.webp', 'zone-factions-thumb.webp', 'frontier-horde-thumb.webp', 'zone-dossier-thumb.webp', 'zone-bandits-thumb.webp'],
    array_map($storyImage, ['zone-artifact-thumb.webp', 'frontier-convoy-thumb.webp', 'zone-factions-thumb.webp', 'frontier-horde-thumb.webp', 'zone-dossier-thumb.webp', 'zone-bandits-thumb.webp'])
);
?>
<section id="events" class="zone-sim" data-zone-sim data-phase="active" data-zone-language="<?= e($isEnglish ? 'en' : 'uk') ?>" data-image-map="<?= e(json_encode($zoneEventImages, JSON_UNESCAPED_SLASHES)) ?>" aria-labelledby="zone-sim-title">
    <div class="shell zone-sim__shell">
        <header class="zone-sim__heading">
            <div class="zone-sim__intro">
                <p class="eyeline"><?= e($isEnglish ? 'FIELD SIMULATION · KRAI ZONE' : 'СИМУЛЯЦІЯ ЗОНИ · KRAI ZONE') ?></p>
                <h2 id="zone-sim-title"><?= $isEnglish ? 'The Zone never<br><span>stands still.</span>' : 'Зона ніколи<br><span>не завмирає.</span>' ?></h2>
                <p><?= e($isEnglish ? 'Follow a changing field scenario: factions cross paths, a convoy moves through the marshes, anomalies flare up and the emission forces everyone to choose a shelter.' : 'Простеж за мінливим сценарієм: угруповання перетинаються, конвой рухається крізь болота, аномалії спалахують, а викид змушує кожного шукати укриття.') ?></p>
            </div>
            <div class="zone-sim__controls">
                <span class="zone-sim__simulation-badge"><i aria-hidden="true"></i><?= e($isEnglish ? 'LOCAL SCENARIO · NOT LIVE' : 'ЛОКАЛЬНИЙ СЦЕНАРІЙ · НЕ LIVE') ?></span>
                <button class="zone-sim__replay" type="button" data-zone-sim-replay>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M6.1 9a7 7 0 0 1 11.5-2L20 12M4 12l2.4 5a7 7 0 0 0 11.5-2"/></svg>
                    <span><?= e($isEnglish ? 'New scenario' : 'Новий сценарій') ?></span>
                </button>
            </div>
        </header>

        <aside class="zone-sim__alife" aria-labelledby="zone-sim-alife-title">
            <span class="zone-sim__alife-mark" aria-hidden="true"><i></i><i></i><i></i></span>
            <div class="zone-sim__alife-copy">
                <p class="zone-sim__alife-kicker">A-LIFE / <?= e($isEnglish ? 'A LIVING, SIMULATED WORLD' : 'ЖИВИЙ СВІТ, ЩО ЖИВЕ ЗА ПРАВИЛАМИ') ?></p>
                <h3 id="zone-sim-alife-title"><?= e($isEnglish ? 'The Zone keeps moving—even when PLAYER is offline.' : 'Зона живе, навіть коли PLAYER не в мережі.') ?></h3>
                <p class="zone-sim__alife-description"><?= e($isEnglish ? 'A-Life is the idea of a world that does not wait for the player. NPCs follow their own routines: they patrol, change routes, cross paths, fight, search for supplies and run for shelter.' : 'A-Life — це принцип світу, який не чекає на гравця. NPC діють самостійно: патрулюють, змінюють маршрути, перетинаються, вступають у сутички, шукають здобич і тікають до укриттів.') ?></p>
                <p class="zone-sim__alife-note"><?= e($isEnglish ? 'Here, those moments unfold as a five-minute randomized visual presentation. This is a local concept simulation—not live server activity, real NPC behaviour or player data.' : 'Тут ці моменти розгортаються у п’ятихвилинній випадковій візуальній презентації. Це локальна симуляція концепції — не активність сервера, поведінка реальних NPC чи дані гравців.') ?></p>
            </div>
            <span class="zone-sim__alife-stamp"><i aria-hidden="true"></i><?= e($isEnglish ? 'SIMULATED · NOT LIVE' : 'СИМУЛЯЦІЯ · НЕ LIVE') ?></span>
        </aside>

        <div class="zone-sim__stage" data-zone-sim-stage data-phase="active">
            <figure class="zone-sim__map" data-zone-sim-map aria-describedby="zone-sim-disclaimer">
                <img src="<?= e($storyImage('zone-terrain.webp')) ?>" width="1672" height="941" loading="lazy" decoding="async" alt="<?= e($isEnglish ? 'Top-down illustrated map of the Zone with forest, marshland, roads and abandoned industrial sites' : 'Ілюстрована мапа Зони згори: ліси, болота, дороги та покинуті промислові об’єкти') ?>">
                <span class="zone-sim__map-shade" aria-hidden="true"></span>
                <span class="zone-sim__screen-noise" aria-hidden="true"></span>

                <div class="zone-sim__map-topline">
                    <span class="zone-sim__map-brand"><b>KRAI ZONE</b><i aria-hidden="true"></i><span data-zone-sim-live-label><?= e($isEnglish ? 'FIELD ACTIVITY' : 'ПОЛЬОВА АКТИВНІСТЬ') ?></span></span>
                    <span class="zone-sim__map-clock"><span data-zone-sim-clock>00:00</span><b aria-hidden="true">/</b><span>05:00</span><b aria-hidden="true">·</b><?= e($isEnglish ? 'LOCAL SIMULATION' : 'ЛОКАЛЬНА СИМУЛЯЦІЯ') ?></span>
                </div>

                <div class="zone-sim__region zone-sim__region--pripyat" aria-hidden="true">ПРИП’ЯТЬ</div>
                <div class="zone-sim__region zone-sim__region--reactor" aria-hidden="true">ЧАЕС</div>
                <div class="zone-sim__region zone-sim__region--forest" aria-hidden="true">РУДИЙ ЛІС</div>
                <div class="zone-sim__region zone-sim__region--yaniv" aria-hidden="true">СТАНЦІЯ ЯНІВ</div>
                <div class="zone-sim__region zone-sim__region--swamp" aria-hidden="true">БОЛОТА</div>
                <div class="zone-sim__region zone-sim__region--village" aria-hidden="true">ПОКИНУТЕ СЕЛИЩЕ</div>
                <div class="zone-sim__region zone-sim__region--oldbar" aria-hidden="true"><?= e($isEnglish ? 'OLD BAR · DUTY BASE' : 'СТАРИЙ БАР · БАЗА ДОЛГУ') ?></div>

                <svg class="zone-sim__routes" data-zone-sim-routes viewBox="0 0 1000 560" preserveAspectRatio="none" aria-hidden="true">
                    <path class="zone-sim__route zone-sim__route--convoy" data-zone-sim-convoy-route d=""/>
                    <path class="zone-sim__route zone-sim__route--mutants" data-zone-sim-mutant-route d=""/>
                    <path class="zone-sim__route zone-sim__route--defense" data-zone-sim-defense-route d=""/>
                </svg>
                <svg class="zone-sim__tracers" data-zone-sim-tracers viewBox="0 0 1000 560" preserveAspectRatio="none" aria-hidden="true"></svg>

                <div class="zone-sim__shelters" aria-hidden="true">
                    <span class="zone-sim__shelter" data-shelter data-x=".38" data-y=".30"><b><svg viewBox="0 0 24 24"><path d="m3 11 9-7 9 7M5 10v10h14V10m-9 10v-6h4v6"/></svg></b><i><?= e($isEnglish ? 'UNDERPASS' : 'ПЕРЕХІД') ?></i></span>
                    <span class="zone-sim__shelter" data-shelter data-x=".72" data-y=".56"><b><svg viewBox="0 0 24 24"><path d="M3 11 12 4l9 7M5 10v10h14V10m-9 10v-6h4v6"/></svg></b><i><?= e($isEnglish ? 'CONCRETE CELLAR' : 'БЕТОННИЙ ПІДВАЛ') ?></i></span>
                    <span class="zone-sim__shelter" data-shelter data-x=".52" data-y=".79"><b><svg viewBox="0 0 24 24"><path d="M3 11 12 4l9 7M5 10v10h14V10m-9 10v-6h4v6"/></svg></b><i><?= e($isEnglish ? 'OLD BUNKER' : 'СТАРИЙ БУНКЕР') ?></i></span>
                </div>

                <div class="zone-sim__actors" data-zone-sim-actors aria-hidden="true"></div>
                <div class="zone-sim__vehicles" data-zone-sim-vehicles aria-hidden="true"></div>
                <div class="zone-sim__events" data-zone-sim-events></div>
                <div class="zone-sim__deaths" data-zone-sim-deaths aria-label="<?= e($isEnglish ? 'Scenario casualty markers' : 'Позначки загиблих у сценарії') ?>"></div>
                <div class="zone-sim__actions" data-zone-sim-actions aria-hidden="true"></div>
                <div class="zone-sim__player" data-zone-sim-player role="img" aria-label="<?= e($isEnglish ? 'PLAYER marker' : 'Маркер PLAYER') ?>">
                    <i class="zone-sim__player-arrow" aria-hidden="true"></i>
                    <span>PLAYER</span>
                </div>
                <p class="zone-sim__map-empty" data-zone-sim-empty><?= e($isEnglish ? 'Enter the field to observe the scenario.' : 'Увійди в Зону, щоб спостерігати за сценарієм.') ?></p>

                <div class="zone-sim__emission" data-zone-sim-emission aria-hidden="true">
                    <div class="zone-sim__wave-sheet" data-zone-sim-wave-sheet>
                        <svg viewBox="0 0 1000 1120" preserveAspectRatio="none" role="presentation">
                            <defs>
                                <linearGradient id="zone-wave-wash" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ef352b" stop-opacity=".23"/><stop offset=".72" stop-color="#bd211f" stop-opacity=".19"/><stop offset="1" stop-color="#7a171b" stop-opacity=".06"/></linearGradient>
                                <linearGradient id="zone-wave-edge" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#ff594b" stop-opacity=".3"/><stop offset=".13" stop-color="#ff7860"/><stop offset=".3" stop-color="#ff493d"/><stop offset=".47" stop-color="#ffb084"/><stop offset=".62" stop-color="#ff493d"/><stop offset=".78" stop-color="#ff8062"/><stop offset="1" stop-color="#ff594b" stop-opacity=".45"/></linearGradient>
                            </defs>
                            <path class="zone-sim__wave-fill" d="M0 0H1000V510 C985 503 980 482 957 484 C928 486 925 530 892 541 C862 551 854 529 819 526 C786 523 785 499 758 491 C734 484 717 491 690 510 C665 527 650 563 616 557 C585 551 580 520 552 514 C528 508 510 482 481 487 C448 493 444 549 409 553 C370 557 365 510 333 506 C303 503 296 475 263 478 C229 481 228 534 193 539 C158 544 152 522 116 518 C82 515 81 489 58 486 C23 483 24 510 0 526Z" fill="url(#zone-wave-wash)"/>
                            <path class="zone-sim__wave-edge" d="M0 526 C24 510 23 483 58 486 C81 489 82 515 116 518 C152 522 158 544 193 539 C228 534 229 481 263 478 C296 475 303 503 333 506 C365 510 370 557 409 553 C444 549 448 493 481 487 C510 482 528 508 552 514 C580 520 585 551 616 557 C650 563 665 527 690 510 C717 491 734 484 758 491 C785 499 786 523 819 526 C854 529 862 551 892 541 C925 530 928 486 957 484 C980 482 985 503 1000 510" fill="none" stroke="url(#zone-wave-edge)" stroke-width="4" vector-effect="non-scaling-stroke"/>
                            <path class="zone-sim__wave-hot" d="M0 526 C24 510 23 483 58 486 C81 489 82 515 116 518 C152 522 158 544 193 539 C228 534 229 481 263 478 C296 475 303 503 333 506 C365 510 370 557 409 553 C444 549 448 493 481 487 C510 482 528 508 552 514 C580 520 585 551 616 557 C650 563 665 527 690 510 C717 491 734 484 758 491 C785 499 786 523 819 526 C854 529 862 551 892 541 C925 530 928 486 957 484 C980 482 985 503 1000 510" fill="none" stroke="#ffe7c9" stroke-width="2.2" vector-effect="non-scaling-stroke"/>
                            <path class="zone-sim__wave-core" d="M0 526 C24 510 23 483 58 486 C81 489 82 515 116 518 C152 522 158 544 193 539 C228 534 229 481 263 478 C296 475 303 503 333 506 C365 510 370 557 409 553 C444 549 448 493 481 487 C510 482 528 508 552 514 C580 520 585 551 616 557 C650 563 665 527 690 510 C717 491 734 484 758 491 C785 499 786 523 819 526 C854 529 862 551 892 541 C925 530 928 486 957 484 C980 482 985 503 1000 510" fill="none" stroke="#ffd2b4" stroke-width=".9" stroke-opacity=".72" vector-effect="non-scaling-stroke"/>
                        </svg>
                        <span class="zone-sim__wave-label"><?= e($isEnglish ? 'EMISSION FRONT' : 'ФРОНТ ВИКИДУ') ?></span>
                        <span class="zone-sim__wave-arrows" aria-hidden="true"><i>↓</i><i>↓</i><i>↓</i><i>↓</i><i>↓</i><i>↓</i><i>↓</i></span>
                    </div>
                </div>

                <div class="zone-sim__map-footer" aria-hidden="true">
                    <span class="zone-sim__map-note"><i></i><?= e($isEnglish ? 'SIMULATED CONTACTS · NO SERVER CONNECTION' : 'УМОВНІ КОНТАКТИ · БЕЗ ЗВ’ЯЗКУ З СЕРВЕРОМ') ?></span>
                    <span class="zone-sim__map-scale"><i></i>0 <b></b> 2 <b></b> 5 KM</span>
                </div>
                <figcaption class="zone-sim__sr-caption"><?= e($isEnglish ? 'Interactive visual simulation of fictional Zone events.' : 'Інтерактивна візуальна симуляція вигаданих подій у Зоні.') ?></figcaption>

            </figure>

            <aside class="zone-sim__hud" aria-label="<?= e($isEnglish ? 'Zone scenario controls and faction legend' : 'Керування сценарієм та легенда угруповань') ?>">
                    <div class="zone-sim__phase-card" role="status" aria-live="polite" aria-atomic="true">
                        <div class="zone-sim__phase-top"><span data-zone-sim-phase-tag><?= e($isEnglish ? 'FIELD ACTIVITY' : 'ПОЛЬОВА АКТИВНІСТЬ') ?></span><span data-zone-sim-countdown>--:--</span></div>
                        <h3 data-zone-sim-phase-title><?= e($isEnglish ? 'Listening to the Zone' : 'Зона подає сигнали') ?></h3>
                        <p data-zone-sim-phase-copy><?= e($isEnglish ? 'A local scenario will unfold when this map enters view.' : 'Локальний сценарій почнеться, щойно мапа з’явиться на екрані.') ?></p>
                        <div class="zone-sim__progress" aria-hidden="true"><i data-zone-sim-progress></i></div>
                    </div>

                    <section class="zone-sim__player-panel" aria-label="<?= e($isEnglish ? 'Player demonstration controls' : 'Дії гравця в демонстрації') ?>">
                        <div class="zone-sim__player-panel-top"><span data-zone-sim-player-state><?= e($isEnglish ? 'PLAYER · OBSERVING' : 'PLAYER · СПОСТЕРІГАЄ') ?></span><span><?= e($isEnglish ? 'LOCAL ONLY' : 'ЛОКАЛЬНО') ?></span></div>
                        <p data-zone-sim-player-copy><?= e($isEnglish ? 'Select an event on the map, then choose whether to pass by or approach.' : 'Обери подію на мапі й виріши: пройти повз чи наблизитися.') ?></p>
                        <div class="zone-sim__player-buttons">
                            <button type="button" data-zone-sim-pass disabled><?= e($isEnglish ? 'Pass by' : 'Пройти повз') ?></button>
                            <button type="button" data-zone-sim-join disabled><?= e($isEnglish ? 'Approach' : 'Наблизитися') ?></button>
                        </div>
                        <button class="zone-sim__shelter-action" type="button" data-zone-sim-seek-shelter hidden><?= e($isEnglish ? 'Run to nearest shelter' : 'Бігти до найближчого укриття') ?></button>
                    </section>

                    <fieldset class="zone-sim__filters">
                        <legend><?= e($isEnglish ? 'Show on map' : 'Події на мапі') ?></legend>
                        <label><input type="checkbox" data-zone-sim-filter="all" checked><span class="zone-sim__filter-symbol zone-sim__filter-symbol--all" aria-hidden="true">◎</span><span><?= e($isEnglish ? 'All activity' : 'Уся активність') ?></span></label>
                        <label><input type="checkbox" data-zone-sim-filter="anomaly"><span class="zone-sim__filter-symbol zone-sim__filter-symbol--anomaly" aria-hidden="true">⌘</span><span><?= e($isEnglish ? 'Anomalies' : 'Аномалії') ?></span></label>
                        <label><input type="checkbox" data-zone-sim-filter="conflict"><span class="zone-sim__filter-symbol zone-sim__filter-symbol--conflict" aria-hidden="true">⌖</span><span><?= e($isEnglish ? 'Encounters' : 'Сутички') ?></span></label>
                        <label><input type="checkbox" data-zone-sim-filter="movement"><span class="zone-sim__filter-symbol zone-sim__filter-symbol--movement" aria-hidden="true">↗</span><span><?= e($isEnglish ? 'Movement' : 'Рух' ) ?></span></label>
                        <label><input type="checkbox" data-zone-sim-filter="signals"><span class="zone-sim__filter-symbol zone-sim__filter-symbol--signals" aria-hidden="true">⌁</span><span><?= e($isEnglish ? 'Signals / trade' : 'Сигнали / торгівля') ?></span></label>
                    </fieldset>

                    <details class="zone-sim__factions" open>
                        <summary><?= e($isEnglish ? 'PDA contacts · factions' : 'Контакти ПДА · угруповання') ?><span aria-hidden="true">⌄</span></summary>
                        <ul>
                            <?php foreach ($zoneFactionNames as $id => $name): ?>
                                <li><i class="zone-sim__faction-dot zone-sim__faction-dot--<?= e($id) ?>" aria-hidden="true"></i><?= e($name) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </details>

                    <div class="zone-sim__field-log">
                        <span class="zone-sim__log-label"><?= e($isEnglish ? 'FIELD RADIO' : 'ПОЛЬОВИЙ ЖУРНАЛ') ?></span>
                        <ol data-zone-sim-log aria-live="polite" aria-relevant="additions text"><li><?= e($isEnglish ? 'Waiting for the first signal…' : 'Очікуємо на перший сигнал…') ?></li></ol>
                    </div>
            </aside>
        </div>
        <p class="zone-sim__disclaimer" id="zone-sim-disclaimer"><?= e($isEnglish ? 'This is a local visual simulation only. Faction contacts, deaths, routes and event timing are randomized examples, not live game or player data.' : 'Це лише локальна візуальна симуляція. Контакти угруповань, загибелі, маршрути й час подій створюються випадково та не є даними гри або реальних гравців.') ?></p>
    </div>
</section>
<script src="<?= e(asset('assets/js/zone-simulation.js')) ?>" defer></script>
