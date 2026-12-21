<?php require BASE_PATH . '/resources/views/partials/page-header.php'; $promos = (array) ($promos ?? []); ?>
<section class="section page-section admin-page"><div class="shell">
    <?php require BASE_PATH . '/resources/views/partials/admin-nav.php'; ?>
    <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
    <section class="admin-card"><div class="section-heading"><div><span class="eyebrow">Магазин / Промокоди</span><h2>Промокоди</h2></div><a class="text-link" href="<?= e(path_url('/admin/store')) ?>">← До магазину</a></div><p class="muted">Перевірка промокодів працює в checkout уже зараз. Лічильник використань почне списуватися після підключення реальної оплати.</p>
        <form class="admin-form-grid" method="post" action="<?= e(path_url('/admin/store/promos')) ?>"><?= csrf_field() ?>
            <div class="field"><label>Код</label><input name="promo[code]" required maxlength="40" pattern="[A-Za-z0-9_-]{3,40}" placeholder="SEASON1"></div>
            <div class="field"><label>Тип знижки</label><select name="promo[discount_type]"><option value="percent">Відсоток %</option><option value="fixed">Фіксована сума ₴</option></select></div>
            <div class="field"><label>Значення</label><input name="promo[discount_value]" type="number" min="0" max="100000" step="0.01" required placeholder="10"></div>
            <div class="field"><label>Ліміт використань (порожньо = без ліміту)</label><input name="promo[max_uses]" type="number" min="1" max="1000000" placeholder="100"></div>
            <div class="field"><label>Діє до (порожньо = безстроково)</label><input name="promo[expires_at]" type="datetime-local"></div>
            <div class="field"><button class="button button-primary" type="submit">Додати <?= icon('plus') ?></button></div>
        </form>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Код</th><th>Знижка</th><th>Використано</th><th>Діє до</th><th>Статус</th><th></th></tr></thead><tbody>
        <?php foreach ($promos as $promo): ?><tr><td><code><?= e($promo['code']) ?></code></td><td><?= $promo['discount_type'] === 'fixed' ? e((string) $promo['discount_value']) . ' ₴' : e((string) $promo['discount_value']) . ' %' ?></td><td><?= e((string) $promo['used_count']) ?><?= $promo['max_uses'] !== null ? ' / ' . e((string) $promo['max_uses']) : '' ?></td><td><?= e($promo['expires_at'] ?? '—') ?></td><td><span class="admin-role<?= empty($promo['is_active']) ? ' admin-role--player' : '' ?>"><?= empty($promo['is_active']) ? 'Виключений' : 'Активний' ?></span></td><td><form method="post" action="<?= e(path_url('/admin/store/promos/delete')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string) $promo['id']) ?>"><button class="button button-ghost button-small" type="submit">Видалити</button></form></td></tr><?php endforeach; ?>
        <?php if (!$promos): ?><tr><td colspan="6"><div class="empty-state"><strong>Промокодів ще немає</strong><p>Створи перший код, наприклад SEASON1 на 10%.</p></div></td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</div></section>
