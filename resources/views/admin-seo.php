<?php require BASE_PATH . '/resources/views/partials/page-header.php'; $redirects = (array) ($redirects ?? []); ?>
<section class="section page-section admin-page"><div class="shell">
    <?php require BASE_PATH . '/resources/views/partials/admin-nav.php'; ?>
    <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
    <section class="admin-card"><div class="section-heading"><div><span class="eyebrow">SEO</span><h2>Редиректи</h2></div><a class="text-link" href="<?= e(path_url('/admin/content')) ?>">← До CMS</a></div><p class="muted">301/302-перенаправлення для старих адрес. Застосовуються до всіх мов до обробки маршруту.</p>
        <form class="admin-form-grid" method="post" action="<?= e(path_url('/admin/seo/redirects')) ?>"><?= csrf_field() ?>
            <div class="field"><label>Звідки (наприклад /old-page)</label><input name="redirect[from]" required maxlength="300" placeholder="/old-page"></div>
            <div class="field"><label>Куди (/new-page або https://…)</label><input name="redirect[to]" required maxlength="500" placeholder="/new-page"></div>
            <div class="field"><label>Код</label><select name="redirect[code]"><option value="301">301 — назавжди</option><option value="302">302 — тимчасово</option></select></div>
            <div class="field"><button class="button button-primary" type="submit">Додати <?= icon('plus') ?></button></div>
        </form>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Звідки</th><th>Куди</th><th>Код</th><th></th></tr></thead><tbody>
        <?php foreach ($redirects as $index => $redirect): ?><tr><td><code><?= e((string) ($redirect['from'] ?? '')) ?></code></td><td><code><?= e((string) ($redirect['to'] ?? '')) ?></code></td><td><?= e((string) ($redirect['code'] ?? '301')) ?></td><td><form method="post" action="<?= e(path_url('/admin/seo/redirects/delete')) ?>"><?= csrf_field() ?><input type="hidden" name="index" value="<?= e((string) $index) ?>"><button class="button button-ghost button-small" type="submit">Видалити</button></form></td></tr><?php endforeach; ?>
        <?php if (!$redirects): ?><tr><td colspan="4"><div class="empty-state"><strong>Редиректів ще немає</strong><p>Додай перший перенос, наприклад /start → /servers/minecraft-anarchy-plus.</p></div></td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</div></section>
