<?php
declare(strict_types=1);

namespace Redmine\Core;

final class Permission
{
    public const ALL_PERMISSIONS = [
        // Project
        'add_project' => 'project',
        'edit_project' => 'project',
        'close_project' => 'project',
        'delete_project' => 'project',
        'select_project_modules' => 'project',
        'manage_members' => 'project',
        'manage_versions' => 'project',
        'add_subprojects' => 'project',
        // Issues
        'view_issues' => 'issue_tracking',
        'add_issues' => 'issue_tracking',
        'edit_issues' => 'issue_tracking',
        'edit_own_issues' => 'issue_tracking',
        'copy_issues' => 'issue_tracking',
        'manage_issue_relations' => 'issue_tracking',
        'manage_subtasks' => 'issue_tracking',
        'set_issues_private' => 'issue_tracking',
        'add_issue_notes' => 'issue_tracking',
        'edit_issue_notes' => 'issue_tracking',
        'edit_own_issue_notes' => 'issue_tracking',
        'view_private_notes' => 'issue_tracking',
        'set_notes_private' => 'issue_tracking',
        'delete_issues' => 'issue_tracking',
        'manage_categories' => 'issue_tracking',
        'view_issue_watchers' => 'issue_tracking',
        'add_issue_watchers' => 'issue_tracking',
        'delete_issue_watchers' => 'issue_tracking',
        'save_queries' => 'issue_tracking',
        'manage_public_queries' => 'issue_tracking',
        // Time tracking
        'log_time' => 'time_tracking',
        'view_time_entries' => 'time_tracking',
        'edit_time_entries' => 'time_tracking',
        'edit_own_time_entries' => 'time_tracking',
        'manage_project_activities' => 'time_tracking',
        // News
        'view_news' => 'news',
        'manage_news' => 'news',
        'comment_news' => 'news',
        // Documents
        'view_documents' => 'documents',
        'add_documents' => 'documents',
        'edit_documents' => 'documents',
        'delete_documents' => 'documents',
        // Files
        'view_files' => 'files',
        'manage_files' => 'files',
        // Wiki
        'manage_wiki' => 'wiki',
        'view_wiki_pages' => 'wiki',
        'view_wiki_edits' => 'wiki',
        'edit_wiki_pages' => 'wiki',
        'delete_wiki_pages' => 'wiki',
        'protect_wiki_pages' => 'wiki',
        'rename_wiki_pages' => 'wiki',
        // Boards / Forums
        'manage_boards' => 'boards',
        'view_messages' => 'boards',
        'add_messages' => 'boards',
        'edit_messages' => 'boards',
        'edit_own_messages' => 'boards',
        'delete_messages' => 'boards',
        'delete_own_messages' => 'boards',
        // Calendar & Gantt
        'view_calendar' => 'calendar',
        'view_gantt' => 'gantt',
    ];

    public const PROJECT_MODULES = [
        'issue_tracking',
        'time_tracking',
        'news',
        'documents',
        'files',
        'wiki',
        'boards',
        'calendar',
        'gantt',
    ];

    public static function allowed(string $permission, ?array $project = null, ?array $user = null): bool
    {
        $user = $user ?? Auth::user();
        if ($user !== null && (int)$user['admin'] === 1) {
            return true;
        }

        if ($project === null) {
            if ($user !== null) {
                if ($permission === 'add_project') {
                    return true;
                }
                // Check if user has the permission in any project or non-member role
                $roles = self::userRolesForGlobal($user);
                return self::rolesHavePermission($roles, $permission);
            }
            $anonRole = Database::fetchOne('SELECT permissions FROM roles WHERE builtin = 2');
            return $anonRole ? self::roleHasPermission($anonRole, $permission) : false;
        }

        // Check project visibility
        if ((int)$project['status'] === 9) { // archived
            return false;
        }

        $roles = self::userRolesForProject($user, $project);
        return self::rolesHavePermission($roles, $permission);
    }

    public static function userRolesForProject(?array $user, array $project): array
    {
        if ($user === null) {
            if ((int)$project['is_public'] === 1) {
                $r = Database::fetchOne('SELECT * FROM roles WHERE builtin = 2');
                return $r ? [$r] : [];
            }
            return [];
        }

        // Direct memberships + group memberships
        $roles = Database::fetchAll(
            'SELECT DISTINCT r.* FROM roles r
             INNER JOIN member_roles mr ON mr.role_id = r.id
             INNER JOIN members m ON m.id = mr.member_id
             WHERE m.project_id = ? AND (
                 m.user_id = ? OR m.user_id IN (SELECT group_id FROM groups_users WHERE user_id = ?)
             )',
            [$project['id'], $user['id'], $user['id']]
        );

        if (!empty($roles)) {
            return $roles;
        }

        if ((int)$project['is_public'] === 1) {
            $nonMember = Database::fetchOne('SELECT * FROM roles WHERE builtin = 1');
            return $nonMember ? [$nonMember] : [];
        }

        return [];
    }

    private static function userRolesForGlobal(array $user): array
    {
        $roles = Database::fetchAll(
            'SELECT DISTINCT r.* FROM roles r
             INNER JOIN member_roles mr ON mr.role_id = r.id
             INNER JOIN members m ON m.id = mr.member_id
             WHERE m.user_id = ? OR m.user_id IN (SELECT group_id FROM groups_users WHERE user_id = ?)',
            [$user['id'], $user['id']]
        );
        $nonMember = Database::fetchOne('SELECT * FROM roles WHERE builtin = 1');
        if ($nonMember) {
            $roles[] = $nonMember;
        }
        return $roles;
    }

    private static function rolesHavePermission(array $roles, string $permission): bool
    {
        foreach ($roles as $role) {
            if (self::roleHasPermission($role, $permission)) {
                return true;
            }
        }
        return false;
    }

    public static function roleHasPermission(array $role, string $permission): bool
    {
        $perms = json_decode((string)($role['permissions'] ?? '[]'), true);
        return is_array($perms) && in_array($permission, $perms, true);
    }
}
