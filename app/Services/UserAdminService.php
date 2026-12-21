<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Audit;
use Broken\Core\Auth;
use Broken\Core\Database;
use Broken\Core\Request;
use Broken\Core\Rbac;
use Broken\Core\ValidationException;
use Broken\Core\Validator;

/**
 * Admin user management: search, full profile context (purchases, tickets,
 * linked game accounts, notes, audit trail), moderation and roles.
 */
final class UserAdminService
{
    /**
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function list(Request $request): array
    {
        $config = [
            'searchable' => ['u.username', 'u.email', 'u.discord_id', 'u.minecraft_nickname'],
            'sortable' => ['created_at' => 'u.created_at', 'last_login_at' => 'u.last_login_at', 'username' => 'u.username', 'id' => 'u.id'],
            'default_sort' => 'id',
            'filters' => ['role' => 'u.role', 'status' => 'u.status'],
            'date_column' => 'u.created_at',
        ];
        $query = \Broken\Core\ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $base = 'FROM users u';
        $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
        $rows = Database::all(
            'SELECT u.id, u.username, u.email, u.discord_id, u.minecraft_nickname, u.role, u.status, u.status_reason,
                    u.last_login_at, u.created_at
             ' . $base . $parts['where'] . $parts['order'] . $parts['limit'],
            $parts['params'],
        );
        return ['rows' => $rows, 'meta' => $query->meta($total)];
    }

    /** @return array<string, mixed> full admin profile context for one user */
    public static function detail(int $id): array
    {
        $user = ServiceHelper::findOrFail('users', $id, 'id');
        unset($user['password_hash']);
        $user['orders'] = Database::all('SELECT id, public_code, product_name, total, currency, status, payment_status, fulfillment_status, created_at FROM orders WHERE user_id = :id ORDER BY id DESC LIMIT 50', ['id' => $id]);
        $user['tickets'] = Database::all('SELECT public_code, subject, status, updated_at FROM support_tickets WHERE user_id = :id ORDER BY updated_at DESC LIMIT 50', ['id' => $id]);
        $user['entitlements'] = Database::all('SELECT product_key, server_slug, status, starts_at, expires_at FROM entitlements WHERE user_id = :id ORDER BY id DESC LIMIT 50', ['id' => $id]);
        $user['linked_accounts'] = Database::all('SELECT provider, provider_user_id, created_at FROM oauth_accounts WHERE user_id = :id', ['id' => $id]);
        $user['notes'] = Database::all('SELECT n.id, n.note, n.created_at, a.username AS author_name FROM user_notes n LEFT JOIN users a ON a.id = n.author_id WHERE n.user_id = :id ORDER BY n.id DESC LIMIT 100', ['id' => $id]);
        $user['audit_history'] = Database::all('SELECT event, entity_type, entity_id, ip_address, created_at FROM audit_logs WHERE user_id = :id ORDER BY id DESC LIMIT 20', ['id' => $id]);
        return $user;
    }

    /**
     * @return array<string, mixed> updated user
     */
    public static function ban(int $id, string $reason, Request $request, int $actorId, int $actorRoleOwner): array
    {
        $target = ServiceHelper::findOrFail('users', $id, 'id');
        if ($id === $actorId) {
            throw new ValidationException(['Дію відхилено: не можна заблокувати власний акаунт']);
        }
        if ($actorRoleOwner !== 1 && (string) $target['role'] === 'owner') {
            throw new ValidationException(['Блокувати Owner може лише Owner']);
        }
        $reason = $reason !== '' ? mb_substr(trim($reason), 0, 255) : null;
        Database::transaction(static function () use ($id, $reason): void {
            Database::execute('UPDATE users SET status = \'banned\', status_reason = :reason, status_updated_at = NOW(), updated_at = NOW() WHERE id = :id', ['reason' => $reason, 'id' => $id]);
            Database::execute('DELETE FROM remember_tokens WHERE user_id = :user_id', ['user_id' => $id]);
        });
        Audit::log('users.banned', 'user', $id, ['status' => $target['status']], ['status' => 'banned', 'reason' => $reason], $request, $actorId);
        return self::detail($id);
    }

    /**
     * @return array<string, mixed>
     */
    public static function unban(int $id, Request $request, int $actorId): array
    {
        $target = ServiceHelper::findOrFail('users', $id, 'id');
        Database::execute('UPDATE users SET status = \'active\', status_reason = NULL, status_updated_at = NOW(), updated_at = NOW() WHERE id = :id', ['id' => $id]);
        Audit::log('users.unbanned', 'user', $id, ['status' => $target['status']], ['status' => 'active'], $request, $actorId);
        return self::detail($id);
    }

    /**
     * @return array<string, mixed>
     */
    public static function setRole(int $id, string $role, Request $request, int $actorId): array
    {
        if (!Rbac::roleExists($role) && $role !== 'player') {
            throw new ValidationException(['role: недійсна роль']);
        }
        $target = ServiceHelper::findOrFail('users', $id, 'id');
        if ((string) ($target['discord_id'] ?? '') === trim((string) \Broken\Core\Config::get('admin.owner_discord_id', ''))) {
            throw new ValidationException(['Роль власника захищена і не може бути змінена з панелі']);
        }
        Database::execute('UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id', ['role' => $role, 'id' => $id]);
        Audit::log('user.role_changed', 'user', $id, ['role' => $target['role']], ['role' => $role], $request, $actorId);
        return self::detail($id);
    }

    /**
     * @return array<string, mixed> created note
     */
    public static function addNote(int $userId, string $note, Request $request, int $authorId): array
    {
        ServiceHelper::findOrFail('users', $userId, 'id');
        $note = Validator::string($note, 2, 2000, 'note');
        Database::execute('INSERT INTO user_notes (user_id, author_id, note, created_at) VALUES (:user_id, :author_id, :note, NOW())', ['user_id' => $userId, 'author_id' => $authorId > 0 ? $authorId : null, 'note' => $note]);
        $id = (int) Database::lastInsertId();
        Audit::log('user.note_added', 'user', $userId, null, ['note_id' => $id], $request, $authorId);
        return Database::one('SELECT n.*, a.username AS author_name FROM user_notes n LEFT JOIN users a ON a.id = n.author_id WHERE n.id = :id', ['id' => $id]) ?? [];
    }

    public static function revokeSessions(int $userId, Request $request, int $actorId): void
    {
        ServiceHelper::findOrFail('users', $userId, 'id');
        Database::execute('DELETE FROM remember_tokens WHERE user_id = :user_id', ['user_id' => $userId]);
        Audit::log('user.sessions_revoked', 'user', $userId, null, null, $request, $actorId);
    }
}
