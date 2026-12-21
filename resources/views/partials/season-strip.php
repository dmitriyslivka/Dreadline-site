<?php if (($seasonTheme ?? '') === 'halloween'): ?>
<div class="rm-season-strip"><div class="rm-shell rm-actions">
  <span class="rm-season-strip__label"><img src="<?= e(asset('assets/img/remaster/halloween-pumpkins-240.webp')) ?>" width="60" height="40" decoding="async" fetchpriority="low" alt="" aria-hidden="true"><span>HALLOWEEN<span class="rm-season-strip__brand"> / KRAI</span></span></span>
  <?php $compactSeasonControl = true; require BASE_PATH . '/resources/views/partials/season-toggle.php'; unset($compactSeasonControl); ?>
</div></div>
<?php endif; ?>
