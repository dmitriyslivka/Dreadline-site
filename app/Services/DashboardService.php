<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Database;

/**
 * One aggregate endpoint for the admin dashboard: the frontend never needs
 * a dozen requests to render the overview.
 */
final class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public static function aggregate(): array
    {
        // Opportunistic scheduler: publishes due articles on dashboard loads.
        NewsService::publishDue();

        $stats = [
            'monitored_servers' => (int) (Database::one('SELECT COUNT(*) AS total FROM server_monitoring WHERE queried_at >= UTC_TIMESTAMP() - INTERVAL 120 SECOND')['total'] ?? 0),
            'total_users' => (int) (Database::one('SELECT COUNT(*) AS total FROM users')['total'] ?? 0),
            'new_users' => (int) (Database::one('SELECT COUNT(*) AS total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')['total'] ?? 0),
            'banned_users' => (int) (Database::one("SELECT COUNT(*) AS total FROM users WHERE status = 'banned'")['total'] ?? 0),
            'total_servers' => (int) (Database::one('SELECT COUNT(*) AS total FROM game_servers WHERE visible = 1 AND archived_at IS NULL')['total'] ?? 0),
            'online_servers' => (int) (Database::one('SELECT COUNT(*) AS total FROM server_monitoring WHERE online = 1 AND queried_at >= UTC_TIMESTAMP() - INTERVAL 120 SECOND')['total'] ?? 0),
            'current_players' => (int) (Database::one('SELECT COALESCE(SUM(current_players), 0) AS total FROM server_monitoring WHERE online = 1 AND queried_at >= UTC_TIMESTAMP() - INTERVAL 120 SECOND')['total'] ?? 0),
            'draft_news' => (int) (Database::one("SELECT COUNT(*) AS total FROM news_articles WHERE status IN ('draft', 'review')")['total'] ?? 0),
            'scheduled_news' => (int) (Database::one("SELECT COUNT(*) AS total FROM news_articles WHERE status = 'scheduled'")['total'] ?? 0),
            'published_news' => (int) (Database::one("SELECT COUNT(*) AS total FROM news_articles WHERE status = 'published'")['total'] ?? 0),
            'open_tickets' => (int) (Database::one("SELECT COUNT(*) AS total FROM support_tickets WHERE status NOT IN ('closed', 'resolved')")['total'] ?? 0),
            'pending_partner_applications' => (int) (Database::one("SELECT COUNT(*) AS total FROM partner_applications WHERE status IN ('pending', 'reviewing')")['total'] ?? 0),
            'visible_partners' => (int) (Database::one('SELECT COUNT(*) AS total FROM partners WHERE visible = 1 AND archived_at IS NULL')['total'] ?? 0),
            'orders_pending' => (int) (Database::one("SELECT COUNT(*) AS total FROM orders WHERE status IN ('pending', 'pending_ticket', 'paid')")['total'] ?? 0),
            'orders_paid_total' => (float) (Database::one("SELECT COALESCE(SUM(total), 0) AS total FROM orders WHERE payment_status = 'paid'")['total'] ?? 0),
        ];
        if ($stats['monitored_servers'] === 0) {
            $stats['online_servers'] = null;
            $stats['current_players'] = null;
        }

        return [
            'stats' => $stats,
            'latest_orders' => Database::all(
                'SELECT o.public_code, o.product_name, o.total, o.currency, o.status, o.payment_status, o.created_at, u.username
                 FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.updated_at DESC LIMIT 10',
            ),
            'open_ticket_list' => Database::all(
                'SELECT t.public_code, t.subject, t.status, t.updated_at, u.username FROM support_tickets t LEFT JOIN users u ON u.id = t.user_id
                 WHERE t.status NOT IN (\'closed\', \'resolved\') ORDER BY t.updated_at DESC LIMIT 10',
            ),
            'server_states' => Database::all(
                'SELECT gs.slug, gs.name, gs.release_status, gs.maintenance_mode, sm.online, sm.current_players, sm.max_players, sm.ping, sm.queried_at, sm.failure_count
                 FROM game_servers gs LEFT JOIN server_monitoring sm ON sm.server_id = gs.id
                 WHERE gs.visible = 1 AND gs.archived_at IS NULL ORDER BY gs.sort_order LIMIT 50',
            ),
            'recent_admin_actions' => Database::all(
                'SELECT a.id, a.event, a.entity_type, a.entity_id, a.ip_address, a.created_at, u.username
                 FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 10',
            ),
            'system_warnings' => self::warnings(),
            'generated_at' => date('c'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function warnings(): array
    {
        $warnings = [];
        if (!Database::available()) {
            $warnings[] = ['code' => 'db_unavailable', 'message' => 'База даних недоступна'];
            return $warnings;
        }
        if (!is_writable(BASE_PATH . '/storage/logs')) {
            $warnings[] = ['code' => 'logs_not_writable', 'message' => 'Каталог storage/logs недоступний для запису'];
        }
        $stale = (int) (Database::one(
            "SELECT COUNT(*) AS total FROM game_servers gs JOIN server_monitoring sm ON sm.server_id = gs.id
             WHERE gs.release_status IN ('online', 'maintenance') AND (sm.queried_at IS NULL OR sm.queried_at < UTC_TIMESTAMP() - INTERVAL 120 SECOND)",
        )['total'] ?? 0);
        if ($stale > 0) {
            $warnings[] = ['code' => 'monitoring_stale', 'message' => "{$stale} сервер(и) не надсилають актуальні дані моніторингу"];
        }
        $staffWithout2fa = (int) (Database::one(
            "SELECT COUNT(*) AS total FROM users u WHERE u.role IN ('admin','content_manager','content_editor','smm_manager','support','moderator','developer','partner_manager','store_manager','auditor','monitoring_operator')
             AND NOT EXISTS (SELECT 1 FROM settings s WHERE s.setting_key = CONCAT('admin.2fa.', u.id) AND JSON_UNQUOTE(JSON_EXTRACT(s.setting_value, '$.enabled')) = '1')",
        )['total'] ?? 0);
        if ($staffWithout2fa > 0) {
            $warnings[] = ['code' => 'staff_without_2fa', 'message' => "{$staffWithout2fa} співробітник(ів) без увімкненої 2FA"];
        }
        $settings = (array) \Broken\Core\AdminStore::json('cms.settings', []);
        if (!(bool) ($settings['payments_enabled'] ?? false)) {
            $warnings[] = ['code' => 'payments_disabled', 'message' => 'Платежі вимкнені — замовлення обробляються вручну'];
        }
        return $warnings;
    }
}
