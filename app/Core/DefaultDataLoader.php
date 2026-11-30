<?php
declare(strict_types=1);

namespace Redmine\Core;

final class DefaultDataLoader
{
    public static function noData(): bool
    {
        $hasRole = (int)Database::fetchValue('SELECT COUNT(*) FROM roles WHERE builtin = 0') > 0;
        $hasTracker = (int)Database::fetchValue('SELECT COUNT(*) FROM trackers') > 0;
        $hasStatus = (int)Database::fetchValue('SELECT COUNT(*) FROM issue_statuses') > 0;
        $hasEnum = (int)Database::fetchValue('SELECT COUNT(*) FROM enumerations') > 0;
        return !$hasRole && !$hasTracker && !$hasStatus && !$hasEnum;
    }

    public static function seedAdminAndBuiltins(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        // Builtin roles: Non member (builtin=1), Anonymous (builtin=2)
        if (!Database::fetchOne('SELECT id FROM roles WHERE builtin = 1')) {
            Database::insert('roles', [
                'name' => 'Non member',
                'position' => 0,
                'assignable' => 0,
                'builtin' => 1,
                'permissions' => json_encode([
                    'view_issues', 'add_issues', 'add_issue_notes', 'save_queries',
                    'view_gantt', 'view_calendar', 'view_time_entries', 'view_news',
                    'comment_news', 'view_documents', 'view_wiki_pages', 'view_wiki_edits',
                    'view_messages', 'add_messages', 'view_files',
                ]),
                'issues_visibility' => 'default',
                'users_visibility' => 'all',
                'time_entries_visibility' => 'all',
            ]);
        }

        if (!Database::fetchOne('SELECT id FROM roles WHERE builtin = 2')) {
            Database::insert('roles', [
                'name' => 'Anonymous',
                'position' => 0,
                'assignable' => 0,
                'builtin' => 2,
                'permissions' => json_encode([
                    'view_issues', 'view_gantt', 'view_calendar', 'view_time_entries',
                    'view_news', 'view_documents', 'view_wiki_pages', 'view_wiki_edits',
                    'view_messages', 'view_files',
                ]),
                'issues_visibility' => 'default',
                'users_visibility' => 'all',
                'time_entries_visibility' => 'all',
            ]);
        }

        // Default admin account: admin / admin
        if (!Database::fetchOne("SELECT id FROM users WHERE login = 'admin'")) {
            $adminId = Database::insert('users', [
                'login' => 'admin',
                'hashed_password' => password_hash('admin', PASSWORD_DEFAULT),
                'firstname' => 'Redmine',
                'lastname' => 'Admin',
                'admin' => 1,
                'status' => 1,
                'language' => 'ja',
                'created_on' => $now,
                'updated_on' => $now,
                'type' => 'User',
                'mail_notification' => 'all',
                'must_change_passwd' => 0,
            ]);
            Database::insert('email_addresses', [
                'user_id' => $adminId,
                'address' => 'admin@example.net',
                'is_default' => 1,
                'notify' => 1,
                'created_on' => $now,
                'updated_on' => $now,
            ]);
            Database::insert('tokens', [
                'user_id' => $adminId,
                'action' => 'api',
                'value' => bin2hex(random_bytes(20)),
                'created_on' => $now,
                'updated_on' => $now,
            ]);
        }
    }

    public static function load(string $lang = 'ja'): bool
    {
        if (!self::noData()) {
            return false;
        }

        $prevLang = I18n::getLocale();
        I18n::setLocale($lang);

        Database::transaction(function () use ($lang): void {
            $allPerms = array_keys(Permission::ALL_PERMISSIONS);

            // Roles
            $managerId = Database::insert('roles', [
                'name' => I18n::t('default_role_manager', [], $lang),
                'position' => 1,
                'assignable' => 1,
                'builtin' => 0,
                'permissions' => json_encode($allPerms),
                'issues_visibility' => 'all',
                'users_visibility' => 'all',
                'time_entries_visibility' => 'all',
            ]);

            $devPerms = [
                'manage_versions', 'manage_categories', 'view_issues', 'add_issues',
                'edit_issues', 'copy_issues', 'view_private_notes', 'set_notes_private',
                'manage_issue_relations', 'manage_subtasks', 'add_issue_notes',
                'save_queries', 'view_gantt', 'view_calendar', 'log_time',
                'view_time_entries', 'edit_own_time_entries', 'view_news', 'comment_news',
                'view_documents', 'view_wiki_pages', 'view_wiki_edits', 'edit_wiki_pages',
                'delete_wiki_pages', 'view_messages', 'add_messages', 'edit_own_messages',
                'view_files', 'manage_files',
            ];
            $developerId = Database::insert('roles', [
                'name' => I18n::t('default_role_developer', [], $lang),
                'position' => 2,
                'assignable' => 1,
                'builtin' => 0,
                'permissions' => json_encode($devPerms),
                'issues_visibility' => 'default',
                'users_visibility' => 'all',
                'time_entries_visibility' => 'all',
            ]);

            $repPerms = [
                'view_issues', 'add_issues', 'add_issue_notes', 'save_queries',
                'view_gantt', 'view_calendar', 'log_time', 'view_time_entries',
                'view_news', 'comment_news', 'view_documents', 'view_wiki_pages',
                'view_wiki_edits', 'view_messages', 'add_messages', 'edit_own_messages',
                'view_files',
            ];
            $reporterId = Database::insert('roles', [
                'name' => I18n::t('default_role_reporter', [], $lang),
                'position' => 3,
                'assignable' => 1,
                'builtin' => 0,
                'permissions' => json_encode($repPerms),
                'issues_visibility' => 'default',
                'users_visibility' => 'all',
                'time_entries_visibility' => 'all',
            ]);

            // Issue Statuses
            $stNew = Database::insert('issue_statuses', ['name' => I18n::t('default_issue_status_new', [], $lang), 'is_closed' => 0, 'position' => 1]);
            $stInProg = Database::insert('issue_statuses', ['name' => I18n::t('default_issue_status_in_progress', [], $lang), 'is_closed' => 0, 'position' => 2]);
            $stResolved = Database::insert('issue_statuses', ['name' => I18n::t('default_issue_status_resolved', [], $lang), 'is_closed' => 0, 'position' => 3]);
            $stFeedback = Database::insert('issue_statuses', ['name' => I18n::t('default_issue_status_feedback', [], $lang), 'is_closed' => 0, 'position' => 4]);
            $stClosed = Database::insert('issue_statuses', ['name' => I18n::t('default_issue_status_closed', [], $lang), 'is_closed' => 1, 'position' => 5]);
            $stRejected = Database::insert('issue_statuses', ['name' => I18n::t('default_issue_status_rejected', [], $lang), 'is_closed' => 1, 'position' => 6]);
            $allStatuses = [$stNew, $stInProg, $stResolved, $stFeedback, $stClosed, $stRejected];

            // Trackers
            $tBug = Database::insert('trackers', ['name' => I18n::t('default_tracker_bug', [], $lang), 'default_status_id' => $stNew, 'is_in_roadmap' => 0, 'position' => 1]);
            $tFeature = Database::insert('trackers', ['name' => I18n::t('default_tracker_feature', [], $lang), 'default_status_id' => $stNew, 'is_in_roadmap' => 1, 'position' => 2]);
            $tSupport = Database::insert('trackers', ['name' => I18n::t('default_tracker_support', [], $lang), 'default_status_id' => $stNew, 'is_in_roadmap' => 0, 'position' => 3]);
            $trackers = [$tBug, $tFeature, $tSupport];

            Setting::set('default_projects_tracker_ids', array_map('strval', $trackers));

            // Workflows
            foreach ($trackers as $tid) {
                foreach ($allStatuses as $os) {
                    foreach ($allStatuses as $ns) {
                        if ($os !== $ns) {
                            Database::insert('workflows', [
                                'tracker_id' => $tid,
                                'role_id' => $managerId,
                                'old_status_id' => $os,
                                'new_status_id' => $ns,
                                'type' => 'WorkflowTransition',
                            ]);
                        }
                    }
                }
                foreach ([$stNew, $stInProg, $stResolved, $stFeedback] as $os) {
                    foreach ([$stInProg, $stResolved, $stFeedback, $stClosed] as $ns) {
                        if ($os !== $ns) {
                            Database::insert('workflows', [
                                'tracker_id' => $tid,
                                'role_id' => $developerId,
                                'old_status_id' => $os,
                                'new_status_id' => $ns,
                                'type' => 'WorkflowTransition',
                            ]);
                        }
                    }
                    Database::insert('workflows', [
                        'tracker_id' => $tid,
                        'role_id' => $reporterId,
                        'old_status_id' => $os,
                        'new_status_id' => $stClosed,
                        'type' => 'WorkflowTransition',
                    ]);
                }
                Database::insert('workflows', [
                    'tracker_id' => $tid,
                    'role_id' => $reporterId,
                    'old_status_id' => $stResolved,
                    'new_status_id' => $stFeedback,
                    'type' => 'WorkflowTransition',
                ]);
            }

            // Enumerations: IssuePriority
            Database::insert('enumerations', ['name' => I18n::t('default_priority_low', [], $lang), 'position' => 1, 'is_default' => 0, 'type' => 'IssuePriority', 'active' => 1]);
            Database::insert('enumerations', ['name' => I18n::t('default_priority_normal', [], $lang), 'position' => 2, 'is_default' => 1, 'type' => 'IssuePriority', 'active' => 1]);
            Database::insert('enumerations', ['name' => I18n::t('default_priority_high', [], $lang), 'position' => 3, 'is_default' => 0, 'type' => 'IssuePriority', 'active' => 1]);
            Database::insert('enumerations', ['name' => I18n::t('default_priority_urgent', [], $lang), 'position' => 4, 'is_default' => 0, 'type' => 'IssuePriority', 'active' => 1]);
            Database::insert('enumerations', ['name' => I18n::t('default_priority_immediate', [], $lang), 'position' => 5, 'is_default' => 0, 'type' => 'IssuePriority', 'active' => 1]);

            // Enumerations: DocumentCategory
            Database::insert('enumerations', ['name' => I18n::t('default_doc_category_user', [], $lang), 'position' => 1, 'is_default' => 1, 'type' => 'DocumentCategory', 'active' => 1]);
            Database::insert('enumerations', ['name' => I18n::t('default_doc_category_tech', [], $lang), 'position' => 2, 'is_default' => 0, 'type' => 'DocumentCategory', 'active' => 1]);

            // Enumerations: TimeEntryActivity
            Database::insert('enumerations', ['name' => I18n::t('default_activity_design', [], $lang), 'position' => 1, 'is_default' => 1, 'type' => 'TimeEntryActivity', 'active' => 1]);
            Database::insert('enumerations', ['name' => I18n::t('default_activity_development', [], $lang), 'position' => 2, 'is_default' => 0, 'type' => 'TimeEntryActivity', 'active' => 1]);

            Setting::set('default_language', $lang);
        });

        I18n::setLocale($prevLang);
        return true;
    }
}
