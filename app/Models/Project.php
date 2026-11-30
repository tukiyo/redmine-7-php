<?php
declare(strict_types=1);

namespace Redmine\Models;

use Redmine\Core\Database;
use Redmine\Core\Permission;
use Redmine\Core\Setting;

final class Project
{
    public const STATUS_ACTIVE = 1;
    public const STATUS_CLOSED = 5;
    public const STATUS_ARCHIVED = 9;

    public static function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM projects WHERE id = ?', [$id]);
    }

    public static function findByIdentifierOrId(string $key): ?array
    {
        if (ctype_digit($key)) {
            $p = self::find((int)$key);
            if ($p) {
                return $p;
            }
        }
        return Database::fetchOne('SELECT * FROM projects WHERE identifier = ?', [$key]);
    }

    public static function isVisible(array $project, ?array $user): bool
    {
        if ($user !== null && (int)$user['admin'] === 1) {
            return true;
        }
        if ((int)$project['status'] === self::STATUS_ARCHIVED) {
            return false;
        }
        if ((int)$project['is_public'] === 1) {
            return true;
        }
        if ($user === null) {
            return false;
        }
        $member = Database::fetchOne(
            'SELECT m.id FROM members m WHERE m.project_id = ? AND (m.user_id = ? OR m.user_id IN (SELECT group_id FROM groups_users WHERE user_id = ?))',
            [$project['id'], $user['id'], $user['id']]
        );
        return $member !== null;
    }

    public static function visibleForUser(?array $user, bool $includeClosed = false, ?string $search = null): array
    {
        $where = [];
        $params = [];

        if (!$includeClosed) {
            $where[] = 'p.status = 1';
        } else {
            $where[] = 'p.status != 9';
        }

        if ($user === null) {
            $where[] = 'p.is_public = 1';
        } elseif ((int)$user['admin'] !== 1) {
            $where[] = '(p.is_public = 1 OR p.id IN (
                SELECT m.project_id FROM members m
                WHERE m.user_id = ? OR m.user_id IN (SELECT group_id FROM groups_users WHERE user_id = ?)
            ))';
            $params[] = $user['id'];
            $params[] = $user['id'];
        }

        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = '(p.name LIKE ? OR p.identifier LIKE ? OR p.description LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $sql = 'SELECT p.* FROM projects p WHERE ' . implode(' AND ', $where) . ' ORDER BY p.parent_id IS NOT NULL, p.name ASC';
        return Database::fetchAll($sql, $params);
    }

    public static function visibleProjectIds(?array $user): array
    {
        $projects = self::visibleForUser($user, true);
        return array_map(fn($p) => (int)$p['id'], $projects);
    }

    public static function create(array $data, ?array $creator = null): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $identifier = trim((string)$data['identifier']);
        $id = Database::insert('projects', [
            'name' => trim((string)$data['name']),
            'description' => (string)($data['description'] ?? ''),
            'homepage' => trim((string)($data['homepage'] ?? '')),
            'is_public' => !empty($data['is_public']) ? 1 : 0,
            'parent_id' => !empty($data['parent_id']) ? (int)$data['parent_id'] : null,
            'identifier' => $identifier,
            'status' => self::STATUS_ACTIVE,
            'inherit_members' => !empty($data['inherit_members']) ? 1 : 0,
            'created_on' => $now,
            'updated_on' => $now,
        ]);

        // Enabled modules
        $modules = $data['enabled_module_names'] ?? Setting::getArray('default_projects_modules');
        if (empty($modules)) {
            $modules = Permission::PROJECT_MODULES;
        }
        self::setEnabledModules($id, $modules);

        // Trackers
        $trackerIds = $data['tracker_ids'] ?? Setting::getArray('default_projects_tracker_ids');
        if (empty($trackerIds)) {
            $trackerIds = array_column(Database::fetchAll('SELECT id FROM trackers'), 'id');
        }
        self::setTrackers($id, $trackerIds);

        // Auto-create Wiki record
        Database::insert('wikis', [
            'project_id' => $id,
            'start_page' => 'Wiki',
            'status' => 1,
        ]);

        // Add creator as manager member if logged in
        if ($creator !== null) {
            $mgrRole = Database::fetchOne('SELECT id FROM roles WHERE builtin = 0 ORDER BY position ASC LIMIT 1');
            if ($mgrRole) {
                $memberId = Database::insert('members', [
                    'user_id' => (int)$creator['id'],
                    'project_id' => $id,
                    'created_on' => $now,
                ]);
                Database::insert('member_roles', [
                    'member_id' => $memberId,
                    'role_id' => (int)$mgrRole['id'],
                ]);
            }
        }

        return $id;
    }

    public static function update(int $id, array $data): void
    {
        $fields = ['updated_on' => gmdate('Y-m-d H:i:s')];
        if (isset($data['name'])) $fields['name'] = trim((string)$data['name']);
        if (array_key_exists('description', $data)) $fields['description'] = (string)$data['description'];
        if (array_key_exists('homepage', $data)) $fields['homepage'] = trim((string)$data['homepage']);
        if (array_key_exists('is_public', $data)) $fields['is_public'] = !empty($data['is_public']) ? 1 : 0;
        if (array_key_exists('parent_id', $data)) {
            $pid = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;
            if ($pid !== $id) {
                $fields['parent_id'] = $pid;
            }
        }
        if (array_key_exists('inherit_members', $data)) $fields['inherit_members'] = !empty($data['inherit_members']) ? 1 : 0;
        if (array_key_exists('default_version_id', $data)) $fields['default_version_id'] = !empty($data['default_version_id']) ? (int)$data['default_version_id'] : null;
        if (array_key_exists('default_assigned_to_id', $data)) $fields['default_assigned_to_id'] = !empty($data['default_assigned_to_id']) ? (int)$data['default_assigned_to_id'] : null;

        Database::update('projects', $fields, 'id = ?', [$id]);

        if (isset($data['enabled_module_names']) && is_array($data['enabled_module_names'])) {
            self::setEnabledModules($id, $data['enabled_module_names']);
        }
        if (isset($data['tracker_ids']) && is_array($data['tracker_ids'])) {
            self::setTrackers($id, $data['tracker_ids']);
        }
    }

    public static function enabledModules(int $projectId): array
    {
        return array_column(
            Database::fetchAll('SELECT name FROM enabled_modules WHERE project_id = ?', [$projectId]),
            'name'
        );
    }

    public static function moduleEnabled(array $project, string $module): bool
    {
        $row = Database::fetchOne(
            'SELECT id FROM enabled_modules WHERE project_id = ? AND name = ?',
            [$project['id'], $module]
        );
        return $row !== null;
    }

    public static function setEnabledModules(int $projectId, array $modules): void
    {
        Database::delete('enabled_modules', 'project_id = ?', [$projectId]);
        foreach (array_unique($modules) as $mod) {
            if (in_array($mod, Permission::PROJECT_MODULES, true)) {
                Database::insert('enabled_modules', ['project_id' => $projectId, 'name' => $mod]);
            }
        }
    }

    public static function trackers(int $projectId): array
    {
        $rows = Database::fetchAll(
            'SELECT t.* FROM trackers t
             INNER JOIN projects_trackers pt ON pt.tracker_id = t.id
             WHERE pt.project_id = ? ORDER BY t.position ASC',
            [$projectId]
        );
        if (empty($rows)) {
            return Database::fetchAll('SELECT * FROM trackers ORDER BY position ASC');
        }
        return $rows;
    }

    public static function setTrackers(int $projectId, array $trackerIds): void
    {
        Database::delete('projects_trackers', 'project_id = ?', [$projectId]);
        foreach (array_unique(array_map('intval', $trackerIds)) as $tid) {
            if ($tid > 0) {
                Database::insert('projects_trackers', ['project_id' => $projectId, 'tracker_id' => $tid]);
            }
        }
    }

    public static function members(int $projectId): array
    {
        $rows = Database::fetchAll(
            'SELECT m.id, m.user_id, m.project_id, m.created_on, u.login, u.firstname, u.lastname, u.type
             FROM members m
             INNER JOIN users u ON u.id = m.user_id
             WHERE m.project_id = ?
             ORDER BY u.type ASC, u.lastname ASC, u.firstname ASC',
            [$projectId]
        );
        foreach ($rows as &$row) {
            $row['roles'] = Database::fetchAll(
                'SELECT r.id, r.name FROM roles r
                 INNER JOIN member_roles mr ON mr.role_id = r.id
                 WHERE mr.member_id = ? ORDER BY r.position ASC',
                [$row['id']]
            );
        }
        return $rows;
    }

    public static function assignableUsers(int $projectId): array
    {
        $users = Database::fetchAll(
            "SELECT DISTINCT u.* FROM users u
             INNER JOIN members m ON m.user_id = u.id
             INNER JOIN member_roles mr ON mr.member_id = m.id
             INNER JOIN roles r ON r.id = mr.role_id
             WHERE m.project_id = ? AND u.status = 1 AND r.assignable = 1
             ORDER BY u.type ASC, u.lastname ASC, u.firstname ASC",
            [$projectId]
        );
        if (empty($users)) {
            return User::allActive();
        }
        return $users;
    }

    public static function subprojects(int $projectId): array
    {
        return Database::fetchAll('SELECT * FROM projects WHERE parent_id = ? AND status != 9 ORDER BY name ASC', [$projectId]);
    }
}
