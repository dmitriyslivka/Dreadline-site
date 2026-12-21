<?php
$zonePrototypeUrl = asset('assets/zone-pda-prototype/index.html');
?>
<link rel="stylesheet" href="<?= e(asset('assets/css/zone-pda-embed.min.css')) ?>">
<section class="zone-pda-prototype-embed" aria-label="<?= e($isEnglish ? 'KRAI ZONE local A-Life simulation' : 'Локальна A-Life-симуляція KRAI ZONE') ?>">
    <iframe
        class="zone-pda-prototype-embed__frame"
        data-zone-pda-prototype-frame
        src="<?= e($zonePrototypeUrl) ?>"
        title="<?= e($isEnglish ? 'Interactive local simulation of events in the Zone' : 'Інтерактивна локальна симуляція подій у Зоні') ?>"
        loading="lazy"
        referrerpolicy="no-referrer"
        sandbox="allow-scripts allow-same-origin"
    ></iframe>
</section>
<script src="<?= e(asset('assets/js/zone-pda-embed.js')) ?>" defer></script>
