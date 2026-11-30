<?php
declare(strict_types=1);

namespace Redmine\Models;

use Redmine\Core\Database;

final class User
{
    public const STATUS_ACTIVE = 1;
    public const STATUS_REGISTERED = 2;
    public const STATUS_LOCKED = 3;

    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT u.*, e.address AS mail FROM users u
             LEFT JOIN email_addresses e ON e.user_id = u.id AND e.is_default = 1
             WHERE u.id = ?',
            [$id]
        );
    }

    public static function findActive(int $id): ?array
    {
        return Database::fetchOne(
            "SELECT u.*, e.address AS mail FROM users u
             LEFT JOIN email_addresses e ON e.user_id = u.id AND e.is_default = 1
             WHERE u.id = ? AND u.status = 1 AND u.type = 'User'",
            [$id]
        );
    }

    public static function findByLogin(string $login): ?array
    {
        return Database::fetchOne(
            "SELECT u.*, e.address AS mail FROM users u
             LEFT JOIN email_addresses e ON e.user_id = u.id AND e.is_default = 1
             WHERE LOWER(u.login) = LOWER(?) AND u.type = 'User'",
            [trim($login)]
        );
    }

    public static function authenticate(string $login, string $password): ?array
    {
        $user = self::findByLogin($login);
        if (!$user || (int)$user['status'] !== self::STATUS_ACTIVE) {
            return null;
        }
        if (!password_verify($password, (string)$user['hashed_password'])) {
            return null;
        }
        return $user;
    }

    public static function all(?string $status = null, ?string $search = null): array
    {
        $where = ["u.type = 'User'"];
        $params = [];
        if ($status !== null && $status !== '' && $status !== 'all') {
            $where[] = 'u.status = ?';
            $params[] = (int)$status;
        }
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = '(u.login LIKE ? OR u.firstname LIKE ? OR u.lastname LIKE ? OR e.address LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $sql = 'SELECT u.*, e.address AS mail FROM users u
                LEFT JOIN email_addresses e ON e.user_id = u.id AND e.is_default = 1
                WHERE ' . implode(' AND ', $where) . ' ORDER BY u.login ASC';
        return Database::fetchAll($sql, $params);
    }

    public static function allActive(): array
    {
        return self::all('1');
    }

    public static function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $id = Database::insert('users', [
            'login' => trim((string)$data['login']),
            'hashed_password' => password_hash((string)$data['password'], PASSWORD_DEFAULT),
            'firstname' => trim((string)($data['firstname'] ?? '')),
            'lastname' => trim((string)($data['lastname'] ?? '')),
            'admin' => !empty($data['admin']) ? 1 : 0,
            'status' => (int)($data['status'] ?? self::STATUS_ACTIVE),
            'language' => (string)($data['language'] ?? 'ja'),
            'created_on' => $now,
            'updated_on' => $now,
            'type' => 'User',
            'mail_notification' => (string)($data['mail_notification'] ?? 'only_my_events'),
            'must_change_passwd' => !empty($data['must_change_passwd']) ? 1 : 0,
        ]);

        if (!empty($data['mail'])) {
            Database::insert('email_addresses', [
                'user_id' => $id,
                'address' => trim((string)$data['mail']),
                'is_default' => 1,
                'notify' => 1,
                'created_on' => $now,
                'updated_on' => $now,
            ]);
        }

        // Generate API token
        Database::insert('tokens', [
            'user_id' => $id,
            'action' => 'api',
            'value' => bin2hex(random_bytes(20)),
            'created_on' => $now,
            'updated_on' => $now,
        ]);

        return $id;
    }

    public static function update(int $id, array $data): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $fields = ['updated_on' => $now];
        foreach (['login', 'firstname', 'lastname', 'language', 'mail_notification'] as $col) {
            if (array_key_exists($col, $data)) {
                $fields[$col] = trim((string)$data[$col]);
            }
        }
        if (array_key_exists('admin', $data)) {
            $fields['admin'] = !empty($data['admin']) ? 1 : 0;
        }
        if (array_key_exists('status', $data)) {
            $fields['status'] = (int)$data['status'];
        }
        if (!empty($data['password'])) {
            $fields['hashed_password'] = password_hash((string)$data['password'], PASSWORD_DEFAULT);
        }
        Database::update('users', $fields, 'id = ?', [$id]);

        if (isset($data['mail'])) {
            $mail = trim((string)$data['mail']);
            $existing = Database::fetchOne('SELECT id FROM email_addresses WHERE user_id = ? AND is_default = 1', [$id]);
            if ($existing) {
                Database::update('email_addresses', ['address' => $mail, 'updated_on' => $now], 'id = ?', [$existing['id']]);
            } elseif ($mail !== '') {
                Database::insert('email_addresses', [
                    'user_id' => $id,
                    'address' => $mail,
                    'is_default' => 1,
                    'notify' => 1,
                    'created_on' => $now,
                    'updated_on' => $now,
                ]);
            }
        }
    }

    public static function apiKey(int $userId): string
    {
        $token = Database::fetchOne("SELECT value FROM tokens WHERE user_id = ? AND action = 'api'", [$userId]);
        if ($token) {
            return (string)$token['value'];
        }
        return self::resetApiKey($userId);
    }

    public static function resetApiKey(int $userId): string
    {
        $now = gmdate('Y-m-d H:i:s');
        $key = bin2hex(random_bytes(20));
        Database::delete('tokens', "user_id = ? AND action = 'api'", [$userId]);
        Database::insert('tokens', [
            'user_id' => $userId,
            'action' => 'api',
            'value' => $key,
            'created_on' => $now,
            'updated_on' => $now,
        ]);
        return $key;
    }

    public static function memberships(int $userId): array
    {
        return Database::fetchAll(
            'SELECT p.id AS project_id, p.name AS project_name, p.identifier,
                    GROUP_CONCAT(r.name, ", ") AS role_names, m.created_on
             FROM members m
             INNER JOIN projects p ON p.id = m.project_id
             LEFT JOIN member_roles mr ON mr.member_id = m.id
             LEFT JOIN roles r ON r.id = mr.role_id
             WHERE m.user_id = ? AND p.status != 9
             GROUP BY m.id
             ORDER BY p.name ASC',
            [$userId]
        );
    }
}
