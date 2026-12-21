<?php

declare(strict_types=1);

use Broken\Core\AdminStore;
use Broken\Core\Database;
use Broken\Core\Rbac;

test('rbac: registry contains legacy and new permissions', function () {
    $slugs = Rbac::permissionSlugs();
    foreach (['dashboard.view', 'content.manage', 'servers.manage', 'news.publish', 'orders.refund', 'partners.manage_tier', 'system.logs.view'] as $legacy) {
        assert_true(in_array($legacy, $slugs, true), "missing permission {$legacy}");
    }
});

test('rbac: all task roles exist', function () {
    foreach (['owner', 'admin', 'content_manager', 'smm_manager', 'support', 'moderator', 'developer', 'partner_manager', 'store_manager'] as $slug) {
        assert_true(Rbac::roleExists($slug), "missing role {$slug}");
    }
    assert_true(!Rbac::roleExists('player'));
});

test('rbac: owner resolves every permission, unknown role none', function () {
    assert_equal(Rbac::permissionSlugs(), Rbac::rolePermissions('owner'));
    assert_equal([], Rbac::rolePermissions('nope'));
    assert_true(Rbac::can('owner', 'anything-unknown-is-not-in-registry') === false);
});

test('rbac: default role sets are sensible', function () {
    assert_true(Rbac::can('smm_manager', 'news.create'));
    assert_true(!Rbac::can('smm_manager', 'news.publish'));
    assert_true(Rbac::can('auditor', 'audit.view'));
    assert_true(!Rbac::can('auditor', 'users.manage'));
    assert_true(Rbac::can('store_manager', 'orders.manage'));
    assert_true(!Rbac::can('store_manager', 'news.publish'));
});

test('rbac: saveMatrix overrides only submitted roles and validates slugs', function () {
    $original = AdminStore::json('rbac.permissions', null);
    try {
        Rbac::saveMatrix(['support' => ['dashboard.view', 'users.view', 'support.manage', 'HACKED_PERMISSION'], 'auditor' => []]);
        assert_true(Rbac::can('support', 'support.manage'));
        assert_true(!Rbac::can('support', 'users.manage'), 'override replaced defaults');
        assert_true(!Rbac::can('support', 'HACKED_PERMISSION'), 'unknown permission dropped');
        assert_true(!Rbac::can('auditor', 'audit.view'), 'empty override clears role');
        // Untouched roles keep their defaults.
        assert_true(Rbac::can('store_manager', 'orders.manage'));
    } finally {
        // Restore the pre-test state (or clear it if none existed).
        if (is_array($original)) {
            AdminStore::putJson('rbac.permissions', $original);
        } else {
            Database::execute("DELETE FROM settings WHERE setting_key = 'rbac.permissions'");
        }
    }
});
