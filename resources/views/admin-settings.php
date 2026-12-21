<?php require BASE_PATH . '/resources/views/partials/page-header.php'; $settings = (array) ($settings ?? []); $banner = is_array($settings['maintenance_banner'] ?? null) ? $settings['maintenance_banner'] : []; ?>
<section class="section page-section admin-page"><div class="shell">
    <?php require BASE_PATH . '/resources/views/partials/admin-nav.php'; ?>
    <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
    <section class="admin-card"><div class="section-heading"><div><span class="eyebrow">SITE</span><h2>Настройки сайту</h2></div><a class="text-link" href="<?= e(path_url('/admin')) ?>">← До огляду</a></div><p class="muted">Спільні налаштування мережі. Порожнє поле означає «використовувати значення за замовчуванням».</p><form class="admin-form-grid" method="post" action="<?= e(path_url('/admin/settings')) ?>"><?= csrf_field() ?>
        <div class="field"><label>Discord-інвайт</label><input name="settings[discord_invite]" value="<?= e((string) ($settings['discord_invite'] ?? '')) ?>" maxlength="300" placeholder="<?= e((string) \Broken\Core\Config::get('discord.invite_url', 'https://dsc.gg/krainw')) ?>"></div>
        <div class="field"><label>Email підтримки</label><input name="settings[support_email]" value="<?= e((string) ($settings['support_email'] ?? '')) ?>" maxlength="190" placeholder="support@krai.network" type="email"></div>
        <div class="field"><label>GA4 Measurement ID</label><input name="settings[ga4_id]" value="<?= e((string) ($settings['ga4_id'] ?? '')) ?>" maxlength="32" placeholder="G-XXXXXXXXXX"></div>
        <fieldset class="admin-fieldset full"><legend>Банер оголошення (техроботи / події)</legend><div class="admin-form-grid">
            <div class="field full"><label class="check-row"><input type="checkbox" name="settings[maintenance_banner][enabled]" value="1" <?= !empty($banner['enabled']) ? 'checked' : '' ?>> Показувати банер на всіх сторінках</label></div>
            <div class="field"><label>Текст UK</label><input name="settings[maintenance_banner][text_uk]" value="<?= e((string) ($banner['text_uk'] ?? '')) ?>" maxlength="220"></div>
            <div class="field"><label>Текст EN</label><input name="settings[maintenance_banner][text_en]" value="<?= e((string) ($banner['text_en'] ?? '')) ?>" maxlength="220"></div>
            <div class="field full"><label>Посилання (необов'язково: /support або повний URL)</label><input name="settings[maintenance_banner][link]" value="<?= e((string) ($banner['link'] ?? '')) ?>" maxlength="300"></div>
        </div></fieldset>
        <fieldset class="admin-fieldset full"><legend>Повноекранний режим технічних робіт</legend><div class="field full"><label class="check-row"><input type="checkbox" name="settings[maintenance_mode]" value="1" <?= !empty($settings['maintenance_mode']) ? 'checked' : '' ?>> Увімкнути анімовану плашку на публічних сторінках</label><p class="muted">Після збереження відвідувачі побачать повідомлення про технічні роботи замість сторінок сайту. Адмін-панель залишиться доступною.</p></div></fieldset>
        <div class="field full"><button class="button button-primary" type="submit">Зберегти налаштування <?= icon('arrow-right') ?></button></div>
    </form></section>
</div></section>
