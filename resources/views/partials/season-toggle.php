<?php if (($seasonTheme ?? '') !== ''): ?>
<button class="rm-season-toggle" type="button" data-season-toggle aria-pressed="false" hidden><?= icon('sparkle') ?><span><?= e(($compactSeasonControl ?? false) ? ($locale === 'en' ? 'Effects' : 'Ефекти') : ($locale === 'en' ? 'Autumn atmosphere' : 'Осінній настрій')) ?></span><small data-season-state></small></button>
<?php endif; ?>
