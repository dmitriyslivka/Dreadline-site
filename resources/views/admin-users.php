<?php require BASE_PATH . '/resources/views/partials/page-header.php'; ?>
<section class="section page-section admin-page"><div class="shell">
    <?php require BASE_PATH . '/resources/views/partials/admin-nav.php'; ?>
    <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
    <section class="admin-card">
        <div class="section-heading"><div><span class="eyebrow">Доступ та акаунти</span><h2>Користувачі</h2></div><span class="muted"><?= e((string) count($users)) ?> результатів</span></div>
        <form class="admin-filter" method="get" action="<?= e(path_url('/admin/users')) ?>"><label class="sr-only" for="admin-user-search">Пошук користувача</label><input id="admin-user-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Нікнейм, email або Discord ID"><button class="button button-primary" type="submit">Знайти</button></form>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>ID</th><th>Користувач</th><th>Discord</th><th>Роль</th><th>Останній вхід</th><th></th></tr></thead><tbody>
        <?php foreach ($users as $user): ?><tr><td><?= e($user['id']) ?></td><td><strong><?= e($user['username']) ?></strong><small><?= e($user['email'] ?? 'Email не вказано') ?></small></td><td><?= e($user['discord_id'] ?? '—') ?></td><td><span class="admin-role admin-role--<?= e((string) $user['role']) ?>"><?= e($roleLabels[$user['role']] ?? $user['role']) ?></span></td><td><?= e($user['last_login_at'] ?? '—') ?></td><td><a class="button button-ghost button-small" href="<?= e(path_url('/admin/users/' . (int) $user['id'])) ?>">Відкрити <?= icon('arrow-right') ?></a></td></tr><?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="6"><div class="empty-state"><strong>Користувачів не знайдено</strong><p>Зміни пошуковий запит.</p></div></td></tr><?php endif; ?></tbody></table></div>
    </section>
</div></section>
