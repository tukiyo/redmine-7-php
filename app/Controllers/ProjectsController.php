<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Permission;
use Redmine\Core\Response;
use Redmine\Core\Setting;
use Redmine\Models\CustomField;
use Redmine\Models\Project;
use Redmine\Models\User;

final class ProjectsController extends Controller
{
    public function index(): Response
    {
        $includeClosed = $this->request->get('closed') === '1';
        $q = (string)$this->request->get('q', '');
        $projects = Project::visibleForUser(Auth::user(), $includeClosed, $q);

        if ($this->request->isJson()) {
            return Response::json([
                'projects' => array_map(fn($p) => [
                    'id' => (int)$p['id'],
                    'name' => $p['name'],
                    'identifier' => $p['identifier'],
                    'description' => $p['description'],
                    'homepage' => $p['homepage'],
                    'status' => (int)$p['status'],
                    'is_public' => (bool)$p['is_public'],
                    'parent_id' => $p['parent_id'] ? (int)$p['parent_id'] : null,
                    'created_on' => $p['created_on'],
                    'updated_on' => $p['updated_on'],
                ], $projects),
                'total_count' => count($projects),
            ]);
        }

        return $this->render('projects/index', [
            'pageTitle' => l('label_project_plural'),
            'projects' => $projects,
            'includeClosed' => $includeClosed,
            'searchQuery' => $q,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->requirePermission('add_project')) {
            return $resp;
        }
        return $this->render('projects/new', [
            'pageTitle' => l('label_project_new'),
            'data' => [
                'name' => '',
                'identifier' => '',
                'description' => '',
                'homepage' => '',
                'is_public' => Setting::getBool('default_projects_public') ? 1 : 0,
                'parent_id' => $this->request->get('parent_id', ''),
                'inherit_members' => 0,
                'enabled_module_names' => Setting::getArray('default_projects_modules') ?: Permission::PROJECT_MODULES,
                'tracker_ids' => array_map('intval', Setting::getArray('default_projects_tracker_ids')),
            ],
            'parentProjects' => Project::visibleForUser(Auth::user()),
            'allTrackers' => Database::fetchAll('SELECT * FROM trackers ORDER BY position ASC'),
            'customFields' => CustomField::forType('ProjectCustomField'),
            'customValues' => [],
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->requirePermission('add_project')) {
            return $resp;
        }

        $input = $this->request->isJson() ? (array)($this->request->post('project') ?? $this->request->body) : $this->request->body;
        $name = trim((string)($input['name'] ?? ''));
        $identifier = strtolower(trim((string)($input['identifier'] ?? '')));

        $errors = [];
        if ($name === '') {
            $errors[] = l('field_name') . ' ' . l('activerecord_error_blank');
        }
        if ($identifier === '' || !preg_match('/^[a-z0-9][a-z0-9\-_]{0,99}$/', $identifier)) {
            $errors[] = l('field_identifier') . ' ' . l('activerecord_error_invalid');
        } elseif (Database::fetchOne('SELECT id FROM projects WHERE identifier = ?', [$identifier])) {
            $errors[] = l('field_identifier') . ' ' . l('activerecord_error_taken');
        }

        if (!empty($errors)) {
            if ($this->request->isJson()) {
                return Response::json(['errors' => $errors], 422);
            }
            return $this->render('projects/new', [
                'pageTitle' => l('label_project_new'),
                'data' => $input,
                'parentProjects' => Project::visibleForUser(Auth::user()),
                'allTrackers' => Database::fetchAll('SELECT * FROM trackers ORDER BY position ASC'),
                'customFields' => CustomField::forType('ProjectCustomField'),
                'customValues' => $input['custom_field_values'] ?? [],
                'errors' => $errors,
            ], 'layouts/base', 422);
        }

        $projectId = Project::create([
            'name' => $name,
            'identifier' => $identifier,
            'description' => (string)($input['description'] ?? ''),
            'homepage' => (string)($input['homepage'] ?? ''),
            'is_public' => !empty($input['is_public']),
            'parent_id' => $input['parent_id'] ?? null,
            'inherit_members' => !empty($input['inherit_members']),
            'enabled_module_names' => $input['enabled_module_names'] ?? Permission::PROJECT_MODULES,
            'tracker_ids' => $input['tracker_ids'] ?? [],
        ], Auth::user());

        if (!empty($input['custom_field_values']) && is_array($input['custom_field_values'])) {
            CustomField::saveValues('Project', $projectId, $input['custom_field_values']);
        }

        $project = Project::find($projectId);
        if ($this->request->isJson()) {
            return Response::json(['project' => $project], 201);
        }

        return $this->redirect('/projects/' . rawurlencode($project['identifier']) . '/settings', l('notice_successful_create'));
    }

    public function show(): Response
    {
        if ($resp = $this->findProject('id')) {
            return $resp;
        }
        $this->currentMenuItem = 'overview';
        $pid = (int)$this->project['id'];

        if ($this->request->isJson()) {
            return Response::json([
                'project' => array_merge($this->project, [
                    'enabled_modules' => Project::enabledModules($pid),
                    'trackers' => Project::trackers($pid),
                ]),
            ]);
        }

        $trackerStats = Database::fetchAll(
            'SELECT t.id, t.name,
                    SUM(CASE WHEN s.is_closed = 0 THEN 1 ELSE 0 END) AS open_count,
                    SUM(CASE WHEN s.is_closed = 1 THEN 1 ELSE 0 END) AS closed_count,
                    COUNT(i.id) AS total_count
             FROM trackers t
             INNER JOIN projects_trackers pt ON pt.tracker_id = t.id AND pt.project_id = ?
             LEFT JOIN issues i ON i.tracker_id = t.id AND i.project_id = ?
             LEFT JOIN issue_statuses s ON s.id = i.status_id
             GROUP BY t.id
             ORDER BY t.position ASC',
            [$pid, $pid]
        );

        $members = Project::members($pid);
        $membersByRole = [];
        foreach ($members as $m) {
            foreach ($m['roles'] as $r) {
                $membersByRole[$r['name']][] = $m;
            }
        }

        $latestNews = Database::fetchAll(
            'SELECT n.*, u.login, u.firstname, u.lastname FROM news n
             INNER JOIN users u ON u.id = n.author_id
             WHERE n.project_id = ? ORDER BY n.created_on DESC LIMIT 5',
            [$pid]
        );

        $subprojects = Project::subprojects($pid);
        $totalSpentHours = (float)(Database::fetchValue('SELECT COALESCE(SUM(hours), 0) FROM time_entries WHERE project_id = ?', [$pid]) ?? 0);
        $totalEstimatedHours = (float)(Database::fetchValue('SELECT COALESCE(SUM(estimated_hours), 0) FROM issues WHERE project_id = ?', [$pid]) ?? 0);

        return $this->render('projects/show', [
            'pageTitle' => l('label_overview'),
            'trackerStats' => $trackerStats,
            'membersByRole' => $membersByRole,
            'latestNews' => $latestNews,
            'subprojects' => $subprojects,
            'totalSpentHours' => $totalSpentHours,
            'totalEstimatedHours' => $totalEstimatedHours,
            'customFields' => CustomField::forType('ProjectCustomField'),
            'customValues' => CustomField::valuesFor('Project', $pid),
        ]);
    }

    public function settings(): Response
    {
        if ($resp = $this->findProject('id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('edit_project')) {
            return $resp;
        }
        $this->currentMenuItem = 'settings';
        $pid = (int)$this->project['id'];
        $tab = (string)($this->request->param('tab') ?? $this->request->get('tab') ?? 'info');

        return $this->render('projects/settings', [
            'pageTitle' => l('label_settings'),
            'tab' => $tab,
            'parentProjects' => array_filter(Project::visibleForUser(Auth::user()), fn($p) => (int)$p['id'] !== $pid),
            'enabledModules' => Project::enabledModules($pid),
            'projectTrackerIds' => array_column(Project::trackers($pid), 'id'),
            'allTrackers' => Database::fetchAll('SELECT * FROM trackers ORDER BY position ASC'),
            'members' => Project::members($pid),
            'availableUsers' => Database::fetchAll("SELECT * FROM users WHERE status = 1 ORDER BY type ASC, lastname ASC, firstname ASC"),
            'roles' => Database::fetchAll('SELECT * FROM roles WHERE builtin = 0 ORDER BY position ASC'),
            'versions' => Database::fetchAll('SELECT * FROM versions WHERE project_id = ? ORDER BY effective_date ASC, name ASC', [$pid]),
            'categories' => Database::fetchAll(
                'SELECT c.*, u.firstname, u.lastname, u.login FROM issue_categories c
                 LEFT JOIN users u ON u.id = c.assigned_to_id WHERE c.project_id = ? ORDER BY c.name ASC',
                [$pid]
            ),
            'boards' => Database::fetchAll('SELECT * FROM boards WHERE project_id = ? ORDER BY position ASC', [$pid]),
            'customFields' => CustomField::forType('ProjectCustomField'),
            'customValues' => CustomField::valuesFor('Project', $pid),
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->findProject('id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('edit_project')) {
            return $resp;
        }
        $pid = (int)$this->project['id'];
        $input = $this->request->body;
        Project::update($pid, [
            'name' => $input['name'] ?? $this->project['name'],
            'description' => $input['description'] ?? '',
            'homepage' => $input['homepage'] ?? '',
            'is_public' => !empty($input['is_public']),
            'parent_id' => $input['parent_id'] ?? null,
            'inherit_members' => !empty($input['inherit_members']),
            'enabled_module_names' => $input['enabled_module_names'] ?? Project::enabledModules($pid),
            'tracker_ids' => $input['tracker_ids'] ?? array_column(Project::trackers($pid), 'id'),
        ]);
        if (!empty($input['custom_field_values']) && is_array($input['custom_field_values'])) {
            CustomField::saveValues('Project', $pid, $input['custom_field_values']);
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings', l('notice_successful_update'));
    }

    public function updateModules(): Response
    {
        if ($resp = $this->findProject('id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('select_project_modules')) {
            return $resp;
        }
        $modules = $this->request->post('enabled_module_names', []);
        Project::setEnabledModules((int)$this->project['id'], is_array($modules) ? $modules : []);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/modules', l('notice_successful_update'));
    }

    public function addMember(): Response
    {
        if ($resp = $this->findProject('id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('manage_members')) {
            return $resp;
        }
        $pid = (int)$this->project['id'];
        $userIds = (array)$this->request->post('user_ids', []);
        $roleIds = array_filter(array_map('intval', (array)$this->request->post('role_ids', [])));
        $now = gmdate('Y-m-d H:i:s');

        foreach ($userIds as $uid) {
            $uid = (int)$uid;
            if ($uid <= 0 || empty($roleIds)) {
                continue;
            }
            $existing = Database::fetchOne('SELECT id FROM members WHERE user_id = ? AND project_id = ?', [$uid, $pid]);
            $memberId = $existing ? (int)$existing['id'] : Database::insert('members', [
                'user_id' => $uid,
                'project_id' => $pid,
                'created_on' => $now,
            ]);
            foreach ($roleIds as $rid) {
                if (!Database::fetchOne('SELECT id FROM member_roles WHERE member_id = ? AND role_id = ?', [$memberId, $rid])) {
                    Database::insert('member_roles', ['member_id' => $memberId, 'role_id' => $rid]);
                }
            }
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/members', l('notice_successful_create'));
    }

    public function updateMember(): Response
    {
        if ($resp = $this->findProject('id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('manage_members')) {
            return $resp;
        }
        $memberId = (int)$this->request->param('member_id');
        $roleIds = array_filter(array_map('intval', (array)$this->request->post('role_ids', [])));
        if (!empty($roleIds)) {
            Database::delete('member_roles', 'member_id = ?', [$memberId]);
            foreach ($roleIds as $rid) {
                Database::insert('member_roles', ['member_id' => $memberId, 'role_id' => $rid]);
            }
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/members', l('notice_successful_update'));
    }

    public function deleteMember(): Response
    {
        if ($resp = $this->findProject('id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('manage_members')) {
            return $resp;
        }
        $memberId = (int)$this->request->param('member_id');
        Database::delete('members', 'id = ? AND project_id = ?', [$memberId, $this->project['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/members', l('notice_successful_delete'));
    }

    public function addCategory(): Response
    {
        if ($resp = $this->findProject('id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('manage_categories')) {
            return $resp;
        }
        $name = trim((string)$this->request->post('name', ''));
        $assigned = $this->request->post('assigned_to_id');
        if ($name !== '') {
            Database::insert('issue_categories', [
                'project_id' => (int)$this->project['id'],
                'name' => $name,
                'assigned_to_id' => $assigned ? (int)$assigned : null,
            ]);
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/categories', l('notice_successful_create'));
    }

    public function deleteCategory(): Response
    {
        if ($resp = $this->findProject('id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('manage_categories')) {
            return $resp;
        }
        $catId = (int)$this->request->param('cat_id');
        Database::delete('issue_categories', 'id = ? AND project_id = ?', [$catId, $this->project['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/categories', l('notice_successful_delete'));
    }

    public function close(): Response
    {
        if ($resp = $this->findProject('id')) return $resp;
        if ($resp = $this->requirePermission('close_project')) return $resp;
        Database::update('projects', ['status' => Project::STATUS_CLOSED, 'updated_on' => gmdate('Y-m-d H:i:s')], 'id = ?', [$this->project['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']), l('notice_successful_update'));
    }

    public function reopen(): Response
    {
        if ($resp = $this->findProject('id')) return $resp;
        if ($resp = $this->requirePermission('close_project')) return $resp;
        Database::update('projects', ['status' => Project::STATUS_ACTIVE, 'updated_on' => gmdate('Y-m-d H:i:s')], 'id = ?', [$this->project['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']), l('notice_successful_update'));
    }

    public function archive(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        if ($resp = $this->findProject('id')) return $resp;
        Database::update('projects', ['status' => Project::STATUS_ARCHIVED, 'updated_on' => gmdate('Y-m-d H:i:s')], 'id = ?', [$this->project['id']]);
        return $this->redirect('/admin/projects', l('notice_successful_update'));
    }

    public function unarchive(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $p = Project::findByIdentifierOrId((string)$this->request->param('id'));
        if ($p) {
            Database::update('projects', ['status' => Project::STATUS_ACTIVE, 'updated_on' => gmdate('Y-m-d H:i:s')], 'id = ?', [$p['id']]);
        }
        return $this->redirect('/admin/projects', l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $p = Project::findByIdentifierOrId((string)$this->request->param('id'));
        if ($p) {
            Database::delete('projects', 'id = ?', [$p['id']]);
        }
        if ($this->request->isJson()) {
            return Response::json(['deleted' => true]);
        }
        return $this->redirect('/admin/projects', l('notice_successful_delete'));
    }
}
