<?php
declare(strict_types=1);

namespace Redmine\Models;

use Redmine\Core\Database;

final class Issue
{
    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT i.*,
                    p.name AS project_name, p.identifier AS project_identifier,
                    t.name AS tracker_name,
                    s.name AS status_name, s.is_closed AS status_is_closed,
                    pr.name AS priority_name, pr.position AS priority_position,
                    a.login AS author_login, a.firstname AS author_firstname, a.lastname AS author_lastname,
                    u.login AS assigned_login, u.firstname AS assigned_firstname, u.lastname AS assigned_lastname, u.type AS assigned_type,
                    c.name AS category_name,
                    v.name AS version_name
             FROM issues i
             INNER JOIN projects p ON p.id = i.project_id
             INNER JOIN trackers t ON t.id = i.tracker_id
             INNER JOIN issue_statuses s ON s.id = i.status_id
             INNER JOIN enumerations pr ON pr.id = i.priority_id
             INNER JOIN users a ON a.id = i.author_id
             LEFT JOIN users u ON u.id = i.assigned_to_id
             LEFT JOIN issue_categories c ON c.id = i.category_id
             LEFT JOIN versions v ON v.id = i.fixed_version_id
             WHERE i.id = ?',
            [$id]
        );
    }

    public static function search(array $filters = [], ?array $user = null, int $page = 1, int $perPage = 25): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['project_id'])) {
            $where[] = 'i.project_id = ?';
            $params[] = (int)$filters['project_id'];
        } else {
            $visibleIds = Project::visibleProjectIds($user);
            if (empty($visibleIds)) {
                return ['items' => [], 'total' => 0];
            }
            $placeholders = implode(',', array_fill(0, count($visibleIds), '?'));
            $where[] = "i.project_id IN ({$placeholders})";
            $params = array_merge($params, $visibleIds);
        }

        // Private issues visibility
        if ($user === null) {
            $where[] = 'i.is_private = 0';
        } elseif ((int)$user['admin'] !== 1) {
            $where[] = '(i.is_private = 0 OR i.author_id = ? OR i.assigned_to_id = ?)';
            $params[] = (int)$user['id'];
            $params[] = (int)$user['id'];
        }

        $statusFilter = $filters['status_id'] ?? 'open';
        if ($statusFilter === 'open') {
            $where[] = 's.is_closed = 0';
        } elseif ($statusFilter === 'closed') {
            $where[] = 's.is_closed = 1';
        } elseif (is_numeric($statusFilter)) {
            $where[] = 'i.status_id = ?';
            $params[] = (int)$statusFilter;
        }

        if (!empty($filters['tracker_id'])) {
            $where[] = 'i.tracker_id = ?';
            $params[] = (int)$filters['tracker_id'];
        }
        if (!empty($filters['priority_id'])) {
            $where[] = 'i.priority_id = ?';
            $params[] = (int)$filters['priority_id'];
        }
        if (!empty($filters['assigned_to_id'])) {
            if ($filters['assigned_to_id'] === 'me' && $user) {
                $where[] = 'i.assigned_to_id = ?';
                $params[] = (int)$user['id'];
            } elseif ($filters['assigned_to_id'] === 'none') {
                $where[] = 'i.assigned_to_id IS NULL';
            } elseif (is_numeric($filters['assigned_to_id'])) {
                $where[] = 'i.assigned_to_id = ?';
                $params[] = (int)$filters['assigned_to_id'];
            }
        }
        if (!empty($filters['author_id'])) {
            $aid = $filters['author_id'] === 'me' && $user ? (int)$user['id'] : (int)$filters['author_id'];
            $where[] = 'i.author_id = ?';
            $params[] = $aid;
        }
        if (!empty($filters['fixed_version_id'])) {
            $where[] = 'i.fixed_version_id = ?';
            $params[] = (int)$filters['fixed_version_id'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'i.category_id = ?';
            $params[] = (int)$filters['category_id'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim((string)$filters['q']) . '%';
            $where[] = '(i.subject LIKE ? OR i.description LIKE ? OR CAST(i.id AS TEXT) = ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = trim((string)$filters['q']);
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $allowedSorts = [
            'id' => 'i.id',
            'project' => 'p.name',
            'tracker' => 't.position',
            'status' => 's.position',
            'priority' => 'pr.position',
            'subject' => 'i.subject',
            'assigned_to' => 'u.lastname',
            'updated_on' => 'i.updated_on',
            'created_on' => 'i.created_on',
            'due_date' => 'i.due_date',
            'done_ratio' => 'i.done_ratio',
        ];
        $sortCol = $allowedSorts[$filters['sort'] ?? 'id'] ?? 'i.id';
        $sortDir = strtolower((string)($filters['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $countSql = "SELECT COUNT(*) FROM issues i
                     INNER JOIN projects p ON p.id = i.project_id
                     INNER JOIN issue_statuses s ON s.id = i.status_id
                     {$whereSql}";
        $total = (int)Database::fetchValue($countSql, $params);

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT i.*,
                       p.name AS project_name, p.identifier AS project_identifier,
                       t.name AS tracker_name,
                       s.name AS status_name, s.is_closed AS status_is_closed,
                       pr.name AS priority_name, pr.position AS priority_position,
                       a.login AS author_login, a.firstname AS author_firstname, a.lastname AS author_lastname,
                       u.login AS assigned_login, u.firstname AS assigned_firstname, u.lastname AS assigned_lastname, u.type AS assigned_type,
                       v.name AS version_name,
                       c.name AS category_name
                FROM issues i
                INNER JOIN projects p ON p.id = i.project_id
                INNER JOIN trackers t ON t.id = i.tracker_id
                INNER JOIN issue_statuses s ON s.id = i.status_id
                INNER JOIN enumerations pr ON pr.id = i.priority_id
                INNER JOIN users a ON a.id = i.author_id
                LEFT JOIN users u ON u.id = i.assigned_to_id
                LEFT JOIN versions v ON v.id = i.fixed_version_id
                LEFT JOIN issue_categories c ON c.id = i.category_id
                {$whereSql}
                ORDER BY {$sortCol} {$sortDir}, i.id DESC
                LIMIT ? OFFSET ?";

        $items = Database::fetchAll($sql, array_merge($params, [$perPage, $offset]));
        return ['items' => $items, 'total' => $total];
    }

    public static function create(array $data, int $authorId): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $statusId = (int)($data['status_id'] ?? Database::fetchValue('SELECT id FROM issue_statuses ORDER BY position ASC LIMIT 1'));
        $isClosed = (int)Database::fetchValue('SELECT is_closed FROM issue_statuses WHERE id = ?', [$statusId]) === 1;

        $parentId = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;
        $rootId = null;
        if ($parentId) {
            $parent = Database::fetchOne('SELECT id, root_id FROM issues WHERE id = ?', [$parentId]);
            $rootId = $parent ? (int)($parent['root_id'] ?: $parent['id']) : null;
        }

        $id = Database::insert('issues', [
            'project_id' => (int)$data['project_id'],
            'tracker_id' => (int)$data['tracker_id'],
            'subject' => trim((string)$data['subject']),
            'description' => (string)($data['description'] ?? ''),
            'status_id' => $statusId,
            'priority_id' => (int)$data['priority_id'],
            'author_id' => $authorId,
            'assigned_to_id' => !empty($data['assigned_to_id']) ? (int)$data['assigned_to_id'] : null,
            'category_id' => !empty($data['category_id']) ? (int)$data['category_id'] : null,
            'fixed_version_id' => !empty($data['fixed_version_id']) ? (int)$data['fixed_version_id'] : null,
            'start_date' => !empty($data['start_date']) ? (string)$data['start_date'] : null,
            'due_date' => !empty($data['due_date']) ? (string)$data['due_date'] : null,
            'done_ratio' => max(0, min(100, (int)($data['done_ratio'] ?? 0))),
            'estimated_hours' => ($data['estimated_hours'] ?? '') !== '' ? (float)$data['estimated_hours'] : null,
            'parent_id' => $parentId,
            'root_id' => $rootId,
            'is_private' => !empty($data['is_private']) ? 1 : 0,
            'closed_on' => $isClosed ? $now : null,
            'created_on' => $now,
            'updated_on' => $now,
        ]);

        if ($rootId === null) {
            Database::update('issues', ['root_id' => $id], 'id = ?', [$id]);
        }

        if (!empty($data['custom_field_values']) && is_array($data['custom_field_values'])) {
            CustomField::saveValues('Issue', $id, $data['custom_field_values']);
        }

        return $id;
    }

    public static function updateWithJournal(int $id, array $data, int $userId, string $notes = '', bool $privateNotes = false): void
    {
        $old = Database::fetchOne('SELECT * FROM issues WHERE id = ?', [$id]);
        if (!$old) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $trackedFields = [
            'tracker_id', 'subject', 'description', 'status_id', 'priority_id',
            'assigned_to_id', 'category_id', 'fixed_version_id', 'start_date',
            'due_date', 'done_ratio', 'estimated_hours', 'parent_id', 'is_private',
        ];

        $updates = [];
        $changes = [];

        foreach ($trackedFields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $newVal = $data[$field];
            if (in_array($field, ['assigned_to_id', 'category_id', 'fixed_version_id', 'parent_id'], true)) {
                $newVal = ($newVal !== '' && $newVal !== null) ? (int)$newVal : null;
            } elseif (in_array($field, ['tracker_id', 'status_id', 'priority_id', 'done_ratio'], true)) {
                $newVal = (int)$newVal;
            } elseif ($field === 'is_private') {
                $newVal = !empty($newVal) ? 1 : 0;
            } elseif ($field === 'estimated_hours') {
                $newVal = ($newVal !== '' && $newVal !== null) ? (float)$newVal : null;
            } elseif (in_array($field, ['start_date', 'due_date'], true)) {
                $newVal = ($newVal !== '' && $newVal !== null) ? (string)$newVal : null;
            } else {
                $newVal = (string)$newVal;
            }

            $oldVal = $old[$field];
            if ((string)($oldVal ?? '') !== (string)($newVal ?? '')) {
                $updates[$field] = $newVal;
                $changes[] = [
                    'property' => 'attr',
                    'prop_key' => $field,
                    'old_value' => $oldVal !== null ? (string)$oldVal : null,
                    'value' => $newVal !== null ? (string)$newVal : null,
                ];
            }
        }

        if (isset($updates['status_id'])) {
            $isClosed = (int)Database::fetchValue('SELECT is_closed FROM issue_statuses WHERE id = ?', [$updates['status_id']]) === 1;
            if ($isClosed && empty($old['closed_on'])) {
                $updates['closed_on'] = $now;
            } elseif (!$isClosed) {
                $updates['closed_on'] = null;
            }
        }

        if (!empty($updates)) {
            $updates['updated_on'] = $now;
            $updates['lock_version'] = ((int)$old['lock_version']) + 1;
            Database::update('issues', $updates, 'id = ?', [$id]);
        }

        if (!empty($data['custom_field_values']) && is_array($data['custom_field_values'])) {
            $cfChanges = CustomField::saveValues('Issue', $id, $data['custom_field_values']);
            foreach ($cfChanges as $cf) {
                $changes[] = $cf;
            }
        }

        if (!empty($changes) || trim($notes) !== '') {
            Journal::create('Issue', $id, $userId, $notes, $changes, $privateNotes);
            if (empty($updates)) {
                Database::update('issues', ['updated_on' => $now], 'id = ?', [$id]);
            }
        }
    }

    public static function children(int $issueId): array
    {
        return Database::fetchAll(
            'SELECT i.*, t.name AS tracker_name, s.name AS status_name, s.is_closed AS status_is_closed,
                    u.firstname AS assigned_firstname, u.lastname AS assigned_lastname, u.login AS assigned_login
             FROM issues i
             INNER JOIN trackers t ON t.id = i.tracker_id
             INNER JOIN issue_statuses s ON s.id = i.status_id
             LEFT JOIN users u ON u.id = i.assigned_to_id
             WHERE i.parent_id = ? ORDER BY i.id ASC',
            [$issueId]
        );
    }

    public static function relations(int $issueId): array
    {
        return Database::fetchAll(
            'SELECT r.*,
                    CASE WHEN r.issue_from_id = ? THEN r.issue_to_id ELSE r.issue_from_id END AS other_issue_id,
                    i.subject AS other_subject, t.name AS other_tracker, s.name AS other_status, s.is_closed AS other_closed
             FROM issue_relations r
             INNER JOIN issues i ON i.id = (CASE WHEN r.issue_from_id = ? THEN r.issue_to_id ELSE r.issue_from_id END)
             INNER JOIN trackers t ON t.id = i.tracker_id
             INNER JOIN issue_statuses s ON s.id = i.status_id
             WHERE r.issue_from_id = ? OR r.issue_to_id = ?
             ORDER BY r.id ASC',
            [$issueId, $issueId, $issueId, $issueId]
        );
    }

    public static function watchers(int $issueId): array
    {
        return Database::fetchAll(
            "SELECT u.* FROM watchers w INNER JOIN users u ON u.id = w.user_id
             WHERE w.watchable_type = 'Issue' AND w.watchable_id = ? ORDER BY u.lastname ASC",
            [$issueId]
        );
    }

    public static function isWatchedBy(int $issueId, ?int $userId): bool
    {
        if (!$userId) {
            return false;
        }
        return Database::fetchOne(
            "SELECT id FROM watchers WHERE watchable_type = 'Issue' AND watchable_id = ? AND user_id = ?",
            [$issueId, $userId]
        ) !== null;
    }

    public static function spentHours(int $issueId): float
    {
        return (float)(Database::fetchValue('SELECT COALESCE(SUM(hours), 0) FROM time_entries WHERE issue_id = ?', [$issueId]) ?? 0);
    }
}
