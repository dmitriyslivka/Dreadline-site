<nav class="admin-nav" aria-label="Адмін-навігація" data-admin-navigation>
    <a class="admin-nav__link" href="<?= e(path_url('/admin?view=dashboard')) ?>" data-admin-link data-view="dashboard" data-permission="dashboard.view"><?= icon('chart-line-up') ?><span>Головна</span></a>
    <section class="admin-nav__group" data-nav-group>
        <h2><button type="button" data-nav-group-toggle aria-expanded="true">Контент</button></h2>
        <?php foreach ([['news', 'Новини', 'newspaper', 'news.view'], ['news-categories', 'Категорії новин', 'list', 'news.edit'], ['pages', 'Сторінки', 'book-open', 'pages.view'], ['media', 'Медіа', 'map-trifold', 'media.manage']] as [$view, $label, $icon, $permission]): if (\Broken\Core\Auth::can($permission)): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=' . $view)) ?>" data-admin-link data-view="<?= e($view) ?>" data-permission="<?= e($permission) ?>"><?= icon($icon) ?><span><?= e($label) ?></span></a><?php endif; endforeach; ?>
        <?php if (\Broken\Core\Auth::can('seo.manage')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin/seo')) ?>" aria-label="SEO"><?= icon('magnifying-glass') ?><span>SEO та редиректи</span></a><?php endif; ?>
        <?php if (\Broken\Core\Auth::can('content.manage')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin/content/rules')) ?>"><?= icon('shield-check') ?><span>Правила</span></a><?php endif; ?>
        <?php if (\Broken\Core\Auth::can('careers.manage')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=vacancies')) ?>" data-admin-link data-view="vacancies" data-permission="careers.manage"><?= icon('users-three') ?><span>Вакансії</span></a><a class="admin-nav__link" href="<?= e(path_url('/admin?view=candidates')) ?>" data-admin-link data-view="candidates" data-permission="careers.manage"><?= icon('list') ?><span>Заявки до команди</span></a><?php endif; ?>
    </section>
    <section class="admin-nav__group" data-nav-group>
        <h2><button type="button" data-nav-group-toggle aria-expanded="true">Ігрова мережа</button></h2>
        <?php foreach ([['games', 'Ігри', 'game-controller', 'games.view'], ['servers', 'Сервери', 'cube', 'servers.view'], ['monitoring', 'Моніторинг', 'chart-line-up', 'monitoring.view']] as [$view, $label, $icon, $permission]): if (\Broken\Core\Auth::can($permission)): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=' . $view)) ?>" data-admin-link data-view="<?= e($view) ?>" data-permission="<?= e($permission) ?>"><?= icon($icon) ?><span><?= e($label) ?></span></a><?php endif; endforeach; ?>
    </section>
    <section class="admin-nav__group" data-nav-group>
        <h2><button type="button" data-nav-group-toggle aria-expanded="true">Партнери</button></h2>
        <?php foreach ([['partners', 'Партнери', 'users-three', 'partners.view'], ['tiers', 'Рівні', 'shield-check', 'partners.manage_tier'], ['applications', 'Заявки', 'list', 'partners.applications']] as [$view, $label, $icon, $permission]): if (\Broken\Core\Auth::can($permission)): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=' . $view)) ?>" data-admin-link data-view="<?= e($view) ?>" data-permission="<?= e($permission) ?>"><?= icon($icon) ?><span><?= e($label) ?></span></a><?php endif; endforeach; ?>
    </section>
    <section class="admin-nav__group" data-nav-group>
        <h2><button type="button" data-nav-group-toggle aria-expanded="true">Магазин</button></h2>
        <?php foreach ([['products', 'Товари', 'package', 'products.view'], ['orders', 'Замовлення', 'shopping-cart-simple', 'orders.view']] as [$view, $label, $icon, $permission]): if (\Broken\Core\Auth::can($permission)): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=' . $view)) ?>" data-admin-link data-view="<?= e($view) ?>" data-permission="<?= e($permission) ?>"><?= icon($icon) ?><span><?= e($label) ?></span></a><?php endif; endforeach; ?>
        <?php if (\Broken\Core\Auth::can('products.view')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=categories')) ?>" data-admin-link data-view="categories" data-permission="products.view"><?= icon('tag') ?><span>Категорії</span></a><?php endif; ?>
        <?php if (\Broken\Core\Auth::can('promos.manage')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin/store/promos')) ?>"><?= icon('tag') ?><span>Промокоди</span></a><?php endif; ?>
    </section>
    <section class="admin-nav__group" data-nav-group>
        <h2><button type="button" data-nav-group-toggle aria-expanded="true">Користувачі</button></h2>
        <?php if (\Broken\Core\Auth::can('users.view')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=users')) ?>" data-admin-link data-view="users" data-permission="users.view"><?= icon('user-circle') ?><span>Користувачі</span></a><?php endif; ?>
        <?php if (\Broken\Core\Auth::can('roles.manage')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=roles')) ?>" data-admin-link data-view="roles" data-permission="roles.manage"><?= icon('shield-check') ?><span>Ролі та дозволи</span></a><?php endif; ?>
    </section>
    <section class="admin-nav__group" data-nav-group>
        <h2><button type="button" data-nav-group-toggle aria-expanded="true">Підтримка</button></h2>
        <?php if (\Broken\Core\Auth::can('support.manage')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin/tickets')) ?>"><?= icon('ticket') ?><span>Тікети</span></a><?php endif; ?>
        <?php if (\Broken\Core\Auth::can('security.manage')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin/security')) ?>"><?= icon('shield-check') ?><span>Безпека та 2FA</span></a><?php endif; ?>
    </section>
    <section class="admin-nav__group" data-nav-group>
        <h2><button type="button" data-nav-group-toggle aria-expanded="true">Система</button></h2>
        <?php if (\Broken\Core\Auth::can('settings.manage')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=settings')) ?>" data-admin-link data-view="settings" data-permission="settings.manage"><?= icon('wrench') ?><span>Налаштування</span></a><?php endif; ?>
        <?php if (\Broken\Core\Auth::can('audit.view')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=audit')) ?>" data-admin-link data-view="audit" data-permission="audit.view"><?= icon('list') ?><span>Audit Log</span></a><?php endif; ?>
        <?php if (\Broken\Core\Auth::can('system.logs.view')): ?><a class="admin-nav__link" href="<?= e(path_url('/admin?view=logs')) ?>" data-admin-link data-view="logs" data-permission="system.logs.view"><?= icon('warning-circle') ?><span>Системні логи</span></a><?php endif; ?>
    </section>
</nav>
