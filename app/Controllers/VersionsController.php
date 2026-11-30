<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Project;

final class VersionsController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->findProject('project_id')) {
            return $resp;
        }
        $this->currentMenuItem = 'roadmap';
        $showCompleted = $this->request->get('completed') === '1';

        $sql = 'SELECT * FROM versions WHERE project_id = ?'
            . ($showCompleted ? '' : " AND status != 'closed'")
            . ' ORDER BY effective_date IS NULL, effective_date ASC, name ASC';
        $versions = Database::fetchAll($sql, [$this->project['id']]);

        foreach ($versions as &$v) {
            $v['issues'] = Database::fetchAll(
                'SELECT i.*, t.name AS tracker_name, s.name AS status_name, s.is_closed
                 FROM issues i
                 INNER JOIN trackers t ON t.id = i.tracker_id
                 INNER JOIN issue_statuses s ON s.id = i.status_id
                 WHERE i.fixed_version_id = ? ORDER BY i.id ASC',
                [$v['id']]
            );
            $total = count($v['issues']);
            $closed = count(array_filter($v['issues'], fn($i) => (int)$i['is_closed'] === 1));
            $v['total_issues'] = $total;
            $v['closed_issues'] = $closed;
            $v['open_issues'] = $total - $closed;
            $v['completed_percent'] = $total > 0 ? round(($closed / $total) * 100) : 0;
        }

        return $this->render('versions/index', [
            'pageTitle' => l('label_roadmap'),
            'versions' => $versions,
            'showCompleted' => $showCompleted,
        ]);
    }

    public function show(): Response
    {
        $version = Database::fetchOne('SELECT * FROM versions WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$version) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $this->project = Project::find((int)$version['project_id']);
        $this->currentMenuItem = 'roadmap';

        $issues = Database::fetchAll(
            'SELECT i.*, t.name AS tracker_name, s.name AS status_name, s.is_closed
             FROM issues i
             INNER JOIN trackers t ON t.id = i.tracker_id
             INNER JOIN issue_statuses s ON s.id = i.status_id
             WHERE i.fixed_version_id = ? ORDER BY i.id ASC',
            [$version['id']]
        );
        $total = count($issues);
        $closed = count(array_filter($issues, fn($i) => (int)$i['is_closed'] === 1));
        $estimated = array_sum(array_map(fn($i) => (float)($i['estimated_hours'] ?? 0), $issues));
        $spent = (float)(Database::fetchValue(
            'SELECT COALESCE(SUM(te.hours), 0) FROM time_entries te INNER JOIN issues i ON i.id = te.issue_id WHERE i.fixed_version_id = ?',
            [$version['id']]
        ) ?? 0);

        return $this->render('versions/show', [
            'pageTitle' => $version['name'],
            'version' => $version,
            'issues' => $issues,
            'totalIssues' => $total,
            'closedIssues' => $closed,
            'completedPercent' => $total > 0 ? round(($closed / $total) * 100) : 0,
            'estimatedHours' => $estimated,
            'spentHours' => $spent,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('manage_versions')) return $resp;
        $this->currentMenuItem = 'roadmap';
        return $this->render('versions/form', [
            'pageTitle' => l('label_version_new'),
            'version' => null,
            'data' => ['name' => '', 'description' => '', 'status' => 'open', 'effective_date' => '', 'wiki_page_title' => ''],
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('manage_versions')) return $resp;

        $name = trim((string)$this->request->post('name', ''));
        if ($name === '') {
            return $this->render('versions/form', [
                'pageTitle' => l('label_version_new'),
                'version' => null,
                'data' => $this->request->body,
                'errors' => [l('field_name') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }

        $now = gmdate('Y-m-d H:i:s');
        Database::insert('versions', [
            'project_id' => (int)$this->project['id'],
            'name' => $name,
            'description' => (string)$this->request->post('description', ''),
            'status' => (string)$this->request->post('status', 'open'),
            'effective_date' => $this->request->post('effective_date') ?: null,
            'wiki_page_title' => trim((string)$this->request->post('wiki_page_title', '')),
            'created_on' => $now,
            'updated_on' => $now,
        ]);

        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/versions', l('notice_successful_create'));
    }

    public function edit(): Response
    {
        $version = Database::fetchOne('SELECT * FROM versions WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$version) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$version['project_id']);
        if ($resp = $this->requirePermission('manage_versions')) return $resp;
        return $this->render('versions/form', [
            'pageTitle' => l('label_version') . ': ' . $version['name'],
            'version' => $version,
            'data' => $version,
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        $version = Database::fetchOne('SELECT * FROM versions WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$version) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$version['project_id']);
        if ($resp = $this->requirePermission('manage_versions')) return $resp;

        Database::update('versions', [
            'name' => trim((string)$this->request->post('name', $version['name'])),
            'description' => (string)$this->request->post('description', ''),
            'status' => (string)$this->request->post('status', 'open'),
            'effective_date' => $this->request->post('effective_date') ?: null,
            'wiki_page_title' => trim((string)$this->request->post('wiki_page_title', '')),
            'updated_on' => gmdate('Y-m-d H:i:s'),
        ], 'id = ?', [$version['id']]);

        return $this->redirect('/versions/' . $version['id'], l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        $version = Database::fetchOne('SELECT * FROM versions WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$version) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$version['project_id']);
        if ($resp = $this->requirePermission('manage_versions')) return $resp;

        Database::delete('versions', 'id = ?', [$version['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/versions', l('notice_successful_delete'));
    }
}
