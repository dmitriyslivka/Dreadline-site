<?php
$cardLang = (($opportunityCardLang ?? 'uk') === 'en') ? 'en' : 'uk';
$opportunityCards = [
    [
        'slug' => 'franchise',
        'number' => '01',
        'class' => 'franchise',
        'eyebrow' => ['uk' => 'СВІЙ СЕРВЕР · БРЕНД KRAI', 'en' => 'YOUR SERVER · THE KRAI BRAND'],
        'title' => ['uk' => 'Франшиза', 'en' => 'Franchise'],
        'body' => ['uk' => 'Запусти сервер під брендом KRAI: обговоримо збірку, рекламу, ролі та підтримку до старту.', 'en' => 'Launch a server under the KRAI brand. We agree on the build, promotion, roles, and support before launch.'],
        'cta' => ['uk' => 'Як це працює', 'en' => 'How it works'],
    ],
    [
        'slug' => 'sponsorship',
        'number' => '02',
        'class' => 'sponsorship',
        'eyebrow' => ['uk' => 'ПІДТРИМКА · УЧАСТЬ', 'en' => 'SUPPORT · PARTICIPATION'],
        'title' => ['uk' => 'Спонсорство', 'en' => 'Sponsorship'],
        'body' => ['uk' => 'Підтримай розвиток мережі та обговори формат участі й потенційного доходу без щоденного керування сервером.', 'en' => 'Support the network and discuss a participation model and potential income without running a server day to day.'],
        'cta' => ['uk' => 'Обговорити формат', 'en' => 'Explore the model'],
    ],
    [
        'slug' => 'careers',
        'number' => '03',
        'class' => 'careers',
        'eyebrow' => ['uk' => 'РОЗРОБКА · СВІТИ · СПІЛЬНОТА', 'en' => 'DEVELOPMENT · WORLDS · COMMUNITY'],
        'title' => ['uk' => 'Команда й ролі', 'en' => 'Team and roles'],
        'body' => ['uk' => 'Від Java, GLua та C# до моддингу, маппінгу, QA, інфраструктури й підтримки гравців.', 'en' => 'From Java, GLua, and C# to modding, mapping, QA, infrastructure, and player support.'],
        'cta' => ['uk' => 'Подивитися ролі', 'en' => 'Explore roles'],
    ],
];
?>
<div class="opportunity-directory-grid<?= !empty($opportunityCardsHome) ? ' opportunity-directory-grid--home' : '' ?>">
    <?php foreach ($opportunityCards as $card): ?>
        <a class="opportunity-directory-card opportunity-directory-card--<?= e($card['class']) ?> glass-panel" href="<?= e(path_url('/opportunities/' . $card['slug'])) ?>">
            <div class="opportunity-card-visual opportunity-card-visual--<?= e($card['class']) ?>" aria-hidden="true">
                <?php if ($card['class'] === 'franchise'): ?>
                    <span class="opportunity-card-brand">KRAI <i>NETWORK</i></span>
                    <span class="opportunity-card-orbit opportunity-card-orbit--one"></span>
                    <span class="opportunity-card-orbit opportunity-card-orbit--two"></span>
                    <span class="opportunity-card-node"></span>
                    <span class="opportunity-card-node opportunity-card-node--second"></span>
                    <span class="opportunity-card-visual-label">PARTNER NODE</span>
                <?php elseif ($card['class'] === 'sponsorship'): ?>
                    <span class="opportunity-card-chart-label">NETWORK GROWTH <i>·</i> KRAI</span>
                    <span class="opportunity-card-chart"><i></i><i></i><i></i><i></i><i></i><b></b></span>
                    <span class="opportunity-card-chart-base"></span>
                <?php else: ?>
                    <span class="opportunity-card-team-label">BUILD WITH THE TEAM</span>
                    <span class="opportunity-card-team-images">
                        <span><b>01</b>QA / TEST</span>
                        <span><b>02</b>MAP / MODS</span>
                        <span><b>03</b>CODE / OPS</span>
                    </span>
                    <span class="opportunity-card-team-tags">CODE <i>·</i> WORLDS <i>·</i> COMMUNITY</span>
                <?php endif; ?>
            </div>
            <div class="opportunity-directory-copy">
                <span class="opportunity-directory-eyebrow"><i><?= e($card['number']) ?></i><?= e($card['eyebrow'][$cardLang]) ?></span>
                <h2><?= e($card['title'][$cardLang]) ?></h2>
                <p><?= e($card['body'][$cardLang]) ?></p>
                <span class="opportunity-directory-link"><?= e($card['cta'][$cardLang]) ?><b aria-hidden="true">↗</b></span>
            </div>
        </a>
    <?php endforeach; ?>
</div>
