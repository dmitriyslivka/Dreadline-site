<section class="page-hero has-art<?= !empty($pageHeroClass) ? ' ' . e((string) $pageHeroClass) : '' ?>">
    <div class="orb-mark-watermark" aria-hidden="true"></div>
    <div class="ambient-particles" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
    <div class="shell">
        <span class="eyebrow">KRAI NETWORK</span>
        <h1><?= e($title) ?></h1>
        <?php if (!empty($description)): ?><p><?= e($description) ?></p><?php endif; ?>
        <?php if (!empty($heroMeta)): ?>
            <div class="page-hero-meta" aria-label="Коротко про мережу">
                <?php foreach ($heroMeta as $item): ?>
                    <span class="page-hero-meta__item">
                        <span class="page-hero-meta__icon"><?= icon((string) ($item['icon'] ?? 'info')) ?></span>
                        <span><strong><?= e((string) ($item['value'] ?? '—')) ?></strong><small><?= e((string) ($item['label'] ?? '')) ?></small></span>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
