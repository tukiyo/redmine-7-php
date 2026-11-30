<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Issue;
use Redmine\Models\Project;

final class TimelogController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_time_entries')) return $resp;
        $this->currentMenuItem = 'time_entries';

        $where = [];
        $params = [];
        if ($this->project) {
            $where[] = 'te.project_id = ?';
            $params[] = (int)$this->project['id'];
        } else {
            $ids = Project::visibleProjectIds(Auth::user());
            if (empty($ids)) {
                $entries = [];
                $totalHours = 0.0;
                if ($this->request->isJson()) {
                    return Response::json(['time_entries' => [], 'total_count' => 0]);
                }
                return $this->render('timelog/index', [
                    'pageTitle' => l('label_spent_time'),
                    'entries' => $entries,
                    'totalHours' => $totalHours,
                    'from' => '',
                    'to' => '',
                ]);
            }
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $where[] = "te.project_id IN ({$ph})";
            $params = array_merge($params, $ids);
        }

        $from = (string)$this->request->get('from', '');
        $to = (string)$this->request->get('to', '');
        if ($from !== '') {
            $where[] = 'te.spent_on >= ?';
            $params[] = $from;
        }
        if ($to !== '') {
            $where[] = 'te.spent_on <= ?';
            $params[] = $to;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $entries = Database::fetchAll(
            "SELECT te.*, p.name AS project_name, p.identifier AS project_identifier,
                    e.name AS activity_name,
                    u.login, u.firstname, u.lastname,
                    i.subject AS issue_subject, t.name AS tracker_name
             FROM time_entries te
             INNER JOIN projects p ON p.id = te.project_id
             INNER JOIN enumerations e ON e.id = te.activity_id
             INNER JOIN users u ON u.id = te.user_id
             LEFT JOIN issues i ON i.id = te.issue_id
             LEFT JOIN trackers t ON t.id = i.tracker_id
             {$whereSql}
             ORDER BY te.spent_on DESC, te.id DESC LIMIT 200",
            $params
        );

        $totalHours = array_sum(array_map(fn($r) => (float)$r['hours'], $entries));

        if ($this->request->isJson()) {
            return Response::json([
                'time_entries' => $entries,
                'total_count' => count($entries),
                'total_hours' => $totalHours,
            ]);
        }

        return $this->render('timelog/index', [
            'pageTitle' => l('label_spent_time'),
            'entries' => $entries,
            'totalHours' => $totalHours,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function report(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_time_entries')) return $resp;
        $this->currentMenuItem = 'time_entries';

        $criteria = (string)$this->request->get('criteria', 'project');
        $allowed = ['project', 'user', 'activity', 'issue'];
        if (!in_array($criteria, $allowed, true)) {
            $criteria = 'project';
        }

        $where = [];
        $params = [];
        if ($this->project) {
            $where[] = 'te.project_id = ?';
            $params[] = (int)$this->project['id'];
        }
        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = match ($criteria) {
            'user' => "SELECT (u.lastname || ' ' || u.firstname) AS label, SUM(te.hours) AS total_hours, COUNT(*) AS entries_count
                       FROM time_entries te INNER JOIN users u ON u.id = te.user_id {$whereSql} GROUP BY te.user_id ORDER BY total_hours DESC",
            'activity' => "SELECT e.name AS label, SUM(te.hours) AS total_hours, COUNT(*) AS entries_count
                           FROM time_entries te INNER JOIN enumerations e ON e.id = te.activity_id {$whereSql} GROUP BY te.activity_id ORDER BY total_hours DESC",
            'issue' => "SELECT COALESCE('#' || i.id || ': ' || i.subject, '(No issue)') AS label, SUM(te.hours) AS total_hours, COUNT(*) AS entries_count
                        FROM time_entries te LEFT JOIN issues i ON i.id = te.issue_id {$whereSql} GROUP BY te.issue_id ORDER BY total_hours DESC",
            default => "SELECT p.name AS label, SUM(te.hours) AS total_hours, COUNT(*) AS entries_count
                        FROM time_entries te INNER JOIN projects p ON p.id = te.project_id {$whereSql} GROUP BY te.project_id ORDER BY total_hours DESC",
        };
        $rows = Database::fetchAll($sql, $params);
        $grandTotal = array_sum(array_map(fn($r) => (float)$r['total_hours'], $rows));

        return $this->render('timelog/report', [
            'pageTitle' => l('label_report_plural'),
            'criteria' => $criteria,
            'rows' => $rows,
            'grandTotal' => $grandTotal,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) return $resp;
        $issueId = $this->request->param('issue_id') ?? $this->request->get('issue_id');
        $issue = $issueId ? Issue::find((int)$issueId) : null;
        if ($issue && !$this->project) {
            $this->project = Project::find((int)$issue['project_id']);
        }
        if ($resp = $this->requirePermission('log_time')) return $resp;
        $this->currentMenuItem = 'time_entries';

        return $this->render('timelog/form', [
            'pageTitle' => l('label_spent_time'),
            'entry' => null,
            'issue' => $issue,
            'data' => [
                'project_id' => $this->project['id'] ?? '',
                'issue_id' => $issue['id'] ?? '',
                'spent_on' => date('Y-m-d'),
                'hours' => '',
                'comments' => '',
                'activity_id' => '',
            ],
            'projects' => Project::visibleForUser(Auth::user()),
            'activities' => Database::fetchAll("SELECT * FROM enumerations WHERE type = 'TimeEntryActivity' AND active = 1 ORDER BY position ASC"),
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) return $resp;
        $input = $this->request->isJson() ? (array)($this->request->post('time_entry') ?? $this->request->body) : $this->request->body;
        $issueId = (int)($this->request->param('issue_id') ?? $input['issue_id'] ?? 0);
        if ($issueId > 0) {
            $issue = Issue::find($issueId);
            if ($issue && !$this->project) {
                $this->project = Project::find((int)$issue['project_id']);
            }
        }
        if (!$this->project && !empty($input['project_id'])) {
            $this->project = Project::findByIdentifierOrId((string)$input['project_id']);
        }
        if (!$this->project) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        if ($resp = $this->requirePermission('log_time')) return $resp;

        $hours = (float)($input['hours'] ?? 0);
        $spentOn = (string)($input['spent_on'] ?? date('Y-m-d'));
        $activityId = (int)($input['activity_id'] ?? Database::fetchValue("SELECT id FROM enumerations WHERE type='TimeEntryActivity' ORDER BY position ASC LIMIT 1"));

        $errors = [];
        if ($hours <= 0) $errors[] = l('field_hours') . ' ' . l('activerecord_error_invalid');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $spentOn)) $errors[] = l('field_spent_on') . ' ' . l('activerecord_error_invalid');

        if (!empty($errors)) {
            if ($this->request->isJson()) {
                return Response::json(['errors' => $errors], 422);
            }
            return $this->render('timelog/form', [
                'pageTitle' => l('label_spent_time'),
                'entry' => null,
                'issue' => $issueId ? Issue::find($issueId) : null,
                'data' => $input,
                'projects' => Project::visibleForUser(Auth::user()),
                'activities' => Database::fetchAll("SELECT * FROM enumerations WHERE type = 'TimeEntryActivity' AND active = 1 ORDER BY position ASC"),
                'errors' => $errors,
            ], 'layouts/base', 422);
        }

        $ts = strtotime($spentOn);
        $now = gmdate('Y-m-d H:i:s');
        $uid = (int)(Auth::id() ?? 1);
        $id = Database::insert('time_entries', [
            'project_id' => (int)$this->project['id'],
            'author_id' => $uid,
            'user_id' => $uid,
            'issue_id' => $issueId > 0 ? $issueId : null,
            'hours' => $hours,
            'comments' => trim((string)($input['comments'] ?? '')),
            'activity_id' => $activityId,
            'spent_on' => $spentOn,
            'tyear' => (int)date('Y', $ts),
            'tmonth' => (int)date('n', $ts),
            'tweek' => (int)date('W', $ts),
            'created_on' => $now,
            'updated_on' => $now,
        ]);

        if ($this->request->isJson()) {
            return Response::json(['time_entry' => Database::fetchOne('SELECT * FROM time_entries WHERE id = ?', [$id])], 201);
        }
        if ($issueId > 0) {
            return $this->redirect('/issues/' . $issueId, l('notice_successful_create'));
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/time_entries', l('notice_successful_create'));
    }

    public function edit(): Response
    {
        $entry = Database::fetchOne('SELECT * FROM time_entries WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$entry) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$entry['project_id']);
        if (!can('edit_time_entries', $this->project) && (int)$entry['user_id'] !== Auth::id()) {
            return $this->renderError(403, l('notice_not_authorized'));
        }
        return $this->render('timelog/form', [
            'pageTitle' => l('label_spent_time'),
            'entry' => $entry,
            'issue' => $entry['issue_id'] ? Issue::find((int)$entry['issue_id']) : null,
            'data' => $entry,
            'projects' => Project::visibleForUser(Auth::user()),
            'activities' => Database::fetchAll("SELECT * FROM enumerations WHERE type = 'TimeEntryActivity' AND active = 1 ORDER BY position ASC"),
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        $entry = Database::fetchOne('SELECT * FROM time_entries WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$entry) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$entry['project_id']);
        if (!can('edit_time_entries', $this->project) && (int)$entry['user_id'] !== Auth::id()) {
            return $this->renderError(403, l('notice_not_authorized'));
        }
        $spentOn = (string)$this->request->post('spent_on', $entry['spent_on']);
        $ts = strtotime($spentOn) ?: time();
        Database::update('time_entries', [
            'issue_id' => $this->request->post('issue_id') ? (int)$this->request->post('issue_id') : null,
            'hours' => max(0.01, (float)$this->request->post('hours', $entry['hours'])),
            'comments' => trim((string)$this->request->post('comments', '')),
            'activity_id' => (int)$this->request->post('activity_id', $entry['activity_id']),
            'spent_on' => $spentOn,
            'tyear' => (int)date('Y', $ts),
            'tmonth' => (int)date('n', $ts),
            'tweek' => (int)date('W', $ts),
            'updated_on' => gmdate('Y-m-d H:i:s'),
        ], 'id = ?', [$entry['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/time_entries', l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        $entry = Database::fetchOne('SELECT * FROM time_entries WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$entry) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$entry['project_id']);
        if (!can('edit_time_entries', $this->project) && (int)$entry['user_id'] !== Auth::id()) {
            return $this->renderError(403, l('notice_not_authorized'));
        }
        Database::delete('time_entries', 'id = ?', [$entry['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/time_entries', l('notice_successful_delete'));
    }
}
