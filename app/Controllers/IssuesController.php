<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Attachment;
use Redmine\Models\CustomField;
use Redmine\Models\Issue;
use Redmine\Models\Journal;
use Redmine\Models\Project;
use Redmine\Models\Reaction;
use Redmine\Models\User;

final class IssuesController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('view_issues')) {
            return $resp;
        }
        $this->currentMenuItem = 'issues';

        $filters = [
            'project_id' => $this->project ? (int)$this->project['id'] : null,
            'status_id' => (string)$this->request->get('status_id', 'open'),
            'tracker_id' => (string)$this->request->get('tracker_id', ''),
            'priority_id' => (string)$this->request->get('priority_id', ''),
            'assigned_to_id' => (string)$this->request->get('assigned_to_id', ''),
            'fixed_version_id' => (string)$this->request->get('fixed_version_id', ''),
            'category_id' => (string)$this->request->get('category_id', ''),
            'q' => (string)$this->request->get('q', ''),
            'sort' => (string)$this->request->get('sort', 'id'),
            'dir' => (string)$this->request->get('dir', 'desc'),
        ];

        $page = max(1, (int)$this->request->get('page', 1));
        $perPage = $this->request->isCsv() ? 1000 : max(10, min(100, (int)$this->request->get('per_page', 25)));
        $result = Issue::search($filters, Auth::user(), $page, $perPage);

        if ($this->request->isJson()) {
            return Response::json([
                'issues' => array_map(fn($i) => $this->serializeIssue($i), $result['items']),
                'total_count' => $result['total'],
                'offset' => ($page - 1) * $perPage,
                'limit' => $perPage,
            ]);
        }

        if ($this->request->isCsv()) {
            $out = fopen('php://temp', 'r+');
            fputcsv($out, ['#', 'Project', 'Tracker', 'Status', 'Priority', 'Subject', 'Author', 'Assignee', 'Start Date', 'Due Date', '% Done', 'Updated'], ',', '"', '');
            foreach ($result['items'] as $i) {
                fputcsv($out, [
                    $i['id'],
                    $i['project_name'],
                    $i['tracker_name'],
                    $i['status_name'],
                    $i['priority_name'],
                    $i['subject'],
                    trim(($i['author_lastname'] ?? '') . ' ' . ($i['author_firstname'] ?? '')),
                    trim(($i['assigned_lastname'] ?? '') . ' ' . ($i['assigned_firstname'] ?? '')),
                    $i['start_date'] ?? '',
                    $i['due_date'] ?? '',
                    $i['done_ratio'],
                    $i['updated_on'],
                ], ',', '"', '');
            }
            rewind($out);
            $csv = (string)stream_get_contents($out);
            fclose($out);
            return Response::csv($csv, 'issues.csv');
        }

        $pid = $this->project ? (int)$this->project['id'] : null;
        return $this->render('issues/index', [
            'pageTitle' => l('label_issue_plural'),
            'issues' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'perPage' => $perPage,
            'filters' => $filters,
            'trackers' => $pid ? Project::trackers($pid) : Database::fetchAll('SELECT * FROM trackers ORDER BY position ASC'),
            'statuses' => Database::fetchAll('SELECT * FROM issue_statuses ORDER BY position ASC'),
            'priorities' => Database::fetchAll("SELECT * FROM enumerations WHERE type = 'IssuePriority' AND active = 1 ORDER BY position ASC"),
            'assignees' => $pid ? Project::assignableUsers($pid) : User::allActive(),
            'versions' => $pid ? Database::fetchAll('SELECT * FROM versions WHERE project_id = ? ORDER BY effective_date ASC', [$pid]) : [],
            'categories' => $pid ? Database::fetchAll('SELECT * FROM issue_categories WHERE project_id = ? ORDER BY name ASC', [$pid]) : [],
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) {
            return $resp;
        }
        $projects = Project::visibleForUser(Auth::user());
        if (!$this->project && !empty($projects)) {
            $this->project = $projects[0];
        }
        if (!$this->project) {
            return $this->redirect('/projects/new', null, l('notice_no_projects'));
        }
        if ($resp = $this->requirePermission('add_issues')) {
            return $resp;
        }
        $this->currentMenuItem = 'new_issue';
        return $this->renderIssueForm(null, [
            'project_id' => $this->project['id'],
            'parent_id' => $this->request->get('parent_id', ''),
            'fixed_version_id' => $this->request->get('fixed_version_id', ''),
        ], []);
    }

    public function copy(): Response
    {
        $source = Issue::find((int)$this->request->param('id'));
        if (!$source) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $this->project = Project::find((int)$source['project_id']);
        if ($resp = $this->requirePermission('add_issues')) {
            return $resp;
        }
        $this->currentMenuItem = 'new_issue';
        $copyData = $source;
        unset($copyData['id']);
        return $this->renderIssueForm(null, $copyData, []);
    }

    public function create(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) {
            return $resp;
        }
        $input = $this->request->isJson() ? (array)($this->request->post('issue') ?? $this->request->body) : $this->request->body;
        if (!$this->project && !empty($input['project_id'])) {
            $this->project = Project::findByIdentifierOrId((string)$input['project_id']);
        }
        if (!$this->project) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        if ($resp = $this->requirePermission('add_issues')) {
            return $resp;
        }

        $subject = trim((string)($input['subject'] ?? ''));
        $errors = [];
        if ($subject === '') {
            $errors[] = l('field_subject') . ' ' . l('activerecord_error_blank');
        }

        if (!empty($errors)) {
            if ($this->request->isJson()) {
                return Response::json(['errors' => $errors], 422);
            }
            return $this->renderIssueForm(null, $input, $errors, 422);
        }

        $trackers = Project::trackers((int)$this->project['id']);
        $defaultTrackerId = (int)($trackers[0]['id'] ?? 1);
        $defaultStatusId = (int)(Database::fetchValue('SELECT id FROM issue_statuses ORDER BY position ASC LIMIT 1') ?? 1);
        $defaultPriorityId = (int)(Database::fetchValue("SELECT id FROM enumerations WHERE type='IssuePriority' ORDER BY is_default DESC, position ASC LIMIT 1") ?? 1);

        $issueId = Issue::create([
            'project_id' => (int)$this->project['id'],
            'tracker_id' => (int)($input['tracker_id'] ?? $defaultTrackerId),
            'subject' => $subject,
            'description' => (string)($input['description'] ?? ''),
            'status_id' => (int)($input['status_id'] ?? $defaultStatusId),
            'priority_id' => (int)($input['priority_id'] ?? $defaultPriorityId),
            'assigned_to_id' => $input['assigned_to_id'] ?? null,
            'category_id' => $input['category_id'] ?? null,
            'fixed_version_id' => $input['fixed_version_id'] ?? null,
            'start_date' => $input['start_date'] ?? null,
            'due_date' => $input['due_date'] ?? null,
            'done_ratio' => $input['done_ratio'] ?? 0,
            'estimated_hours' => $input['estimated_hours'] ?? null,
            'parent_id' => $input['parent_id'] ?? null,
            'is_private' => !empty($input['is_private']),
            'custom_field_values' => $input['custom_field_values'] ?? [],
        ], (int)(Auth::id() ?? 1));

        // Handle uploaded attachments
        if (!empty($this->request->files['attachments'])) {
            Attachment::saveUploadedFiles('Issue', $issueId, (int)(Auth::id() ?? 1), $this->request->files['attachments']);
        }

        if ($this->request->isJson()) {
            return Response::json(['issue' => $this->serializeIssue(Issue::find($issueId))], 201);
        }

        if (!empty($input['continue'])) {
            return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/issues/new', l('notice_issue_successful_create', ['id' => "#{$issueId}"]));
        }

        return $this->redirect('/issues/' . $issueId, l('notice_issue_successful_create', ['id' => "#{$issueId}"]));
    }

    public function show(): Response
    {
        $issueId = (int)$this->request->param('id');
        $issue = Issue::find($issueId);
        if (!$issue) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $this->project = Project::find((int)$issue['project_id']);
        if (!$this->project || !Project::isVisible($this->project, Auth::user())) {
            return $this->renderError(403, l('notice_not_authorized'));
        }
        if ($resp = $this->requirePermission('view_issues')) {
            return $resp;
        }
        $this->currentMenuItem = 'issues';

        $journals = Journal::forIssue($issueId, can('view_private_notes', $this->project));
        $attachments = Attachment::forContainer('Issue', $issueId);
        $children = Issue::children($issueId);
        $relations = Issue::relations($issueId);
        $watchers = Issue::watchers($issueId);
        $spentHours = Issue::spentHours($issueId);
        $parent = $issue['parent_id'] ? Issue::find((int)$issue['parent_id']) : null;
        $customFields = CustomField::forType('IssueCustomField');
        $customValues = CustomField::valuesFor('Issue', $issueId);

        if ($this->request->isJson()) {
            $data = $this->serializeIssue($issue);
            $data['journals'] = $journals;
            $data['attachments'] = $attachments;
            $data['children'] = $children;
            $data['relations'] = $relations;
            $data['spent_hours'] = $spentHours;
            return Response::json(['issue' => $data]);
        }

        $pid = (int)$this->project['id'];
        return $this->render('issues/show', [
            'pageTitle' => "{$issue['tracker_name']} #{$issue['id']}: {$issue['subject']}",
            'issue' => $issue,
            'parent' => $parent,
            'children' => $children,
            'relations' => $relations,
            'journals' => $journals,
            'attachments' => $attachments,
            'watchers' => $watchers,
            'isWatched' => Issue::isWatchedBy($issueId, Auth::id()),
            'spentHours' => $spentHours,
            'customFields' => $customFields,
            'customValues' => $customValues,
            'reactionCount' => Reaction::countFor('Issue', $issueId),
            'userReacted' => Reaction::reactedBy('Issue', $issueId, Auth::id()),
            // Form options for inline edit/update
            'trackers' => Project::trackers($pid),
            'statuses' => Database::fetchAll('SELECT * FROM issue_statuses ORDER BY position ASC'),
            'priorities' => Database::fetchAll("SELECT * FROM enumerations WHERE type = 'IssuePriority' AND active = 1 ORDER BY position ASC"),
            'assignees' => Project::assignableUsers($pid),
            'versions' => Database::fetchAll('SELECT * FROM versions WHERE project_id = ? ORDER BY effective_date ASC', [$pid]),
            'categories' => Database::fetchAll('SELECT * FROM issue_categories WHERE project_id = ? ORDER BY name ASC', [$pid]),
        ]);
    }

    public function edit(): Response
    {
        $issueId = (int)$this->request->param('id');
        $issue = Issue::find($issueId);
        if (!$issue) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $this->project = Project::find((int)$issue['project_id']);
        if ($resp = $this->requirePermission('edit_issues')) {
            return $resp;
        }
        $this->currentMenuItem = 'issues';
        return $this->renderIssueForm($issue, $issue, []);
    }

    public function update(): Response
    {
        $issueId = (int)$this->request->param('id');
        $issue = Issue::find($issueId);
        if (!$issue) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $this->project = Project::find((int)$issue['project_id']);
        if (!can('edit_issues', $this->project) && !can('add_issue_notes', $this->project)) {
            return $this->renderError(403, l('notice_not_authorized'));
        }

        $input = $this->request->isJson() ? (array)($this->request->post('issue') ?? $this->request->body) : $this->request->body;
        $notes = (string)($input['notes'] ?? '');
        $privateNotes = !empty($input['private_notes']) && can('set_notes_private', $this->project);

        $updateFields = [];
        if (can('edit_issues', $this->project)) {
            $updateFields = $input;
            if (array_key_exists('subject', $updateFields) && trim((string)$updateFields['subject']) === '') {
                unset($updateFields['subject']);
            }
        }

        Issue::updateWithJournal($issueId, $updateFields, (int)(Auth::id() ?? 1), $notes, $privateNotes);

        if (!empty($this->request->files['attachments'])) {
            Attachment::saveUploadedFiles('Issue', $issueId, (int)(Auth::id() ?? 1), $this->request->files['attachments']);
        }

        if ($this->request->isJson()) {
            return Response::json(['issue' => $this->serializeIssue(Issue::find($issueId))]);
        }

        return $this->redirect('/issues/' . $issueId, l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        $issueId = (int)$this->request->param('id');
        $issue = Issue::find($issueId);
        if (!$issue) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $this->project = Project::find((int)$issue['project_id']);
        if ($resp = $this->requirePermission('delete_issues')) {
            return $resp;
        }
        Database::delete('issues', 'id = ?', [$issueId]);
        if ($this->request->isJson()) {
            return Response::json(['deleted' => true]);
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/issues', l('notice_successful_delete'));
    }

    public function toggleWatch(): Response
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }
        $issueId = (int)$this->request->param('id');
        $userId = (int)Auth::id();
        $existing = Database::fetchOne(
            "SELECT id FROM watchers WHERE watchable_type = 'Issue' AND watchable_id = ? AND user_id = ?",
            [$issueId, $userId]
        );
        if ($existing) {
            Database::delete('watchers', 'id = ?', [$existing['id']]);
        } else {
            Database::insert('watchers', [
                'watchable_type' => 'Issue',
                'watchable_id' => $issueId,
                'user_id' => $userId,
            ]);
        }
        return $this->redirect('/issues/' . $issueId);
    }

    public function addRelation(): Response
    {
        $issueId = (int)$this->request->param('id');
        $issue = Issue::find($issueId);
        if (!$issue) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $this->project = Project::find((int)$issue['project_id']);
        if ($resp = $this->requirePermission('manage_issue_relations')) {
            return $resp;
        }
        $toId = (int)ltrim(trim((string)$this->request->post('issue_to_id', '')), '#');
        $relType = (string)$this->request->post('relation_type', 'relates');
        $allowedTypes = ['relates', 'duplicates', 'blocks', 'precedes', 'copied_to'];
        if (!in_array($relType, $allowedTypes, true)) {
            $relType = 'relates';
        }
        if ($toId > 0 && $toId !== $issueId && Issue::find($toId)) {
            $exists = Database::fetchOne(
                'SELECT id FROM issue_relations WHERE (issue_from_id = ? AND issue_to_id = ?) OR (issue_from_id = ? AND issue_to_id = ?)',
                [$issueId, $toId, $toId, $issueId]
            );
            if (!$exists) {
                Database::insert('issue_relations', [
                    'issue_from_id' => $issueId,
                    'issue_to_id' => $toId,
                    'relation_type' => $relType,
                ]);
            }
        }
        return $this->redirect('/issues/' . $issueId);
    }

    public function deleteRelation(): Response
    {
        $issueId = (int)$this->request->param('id');
        $relId = (int)$this->request->param('rel_id');
        $issue = Issue::find($issueId);
        if ($issue) {
            $this->project = Project::find((int)$issue['project_id']);
            if ($resp = $this->requirePermission('manage_issue_relations')) {
                return $resp;
            }
            Database::delete('issue_relations', 'id = ?', [$relId]);
        }
        return $this->redirect('/issues/' . $issueId);
    }

    public function deleteJournal(): Response
    {
        $issueId = (int)$this->request->param('id');
        $journalId = (int)$this->request->param('journal_id');
        $issue = Issue::find($issueId);
        if (!$issue) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $this->project = Project::find((int)$issue['project_id']);
        $journal = Database::fetchOne('SELECT * FROM journals WHERE id = ? AND journalized_id = ?', [$journalId, $issueId]);
        if ($journal && (Auth::isAdmin() || (int)$journal['user_id'] === Auth::id() || can('edit_issue_notes', $this->project))) {
            Database::delete('journals', 'id = ?', [$journalId]);
        }
        return $this->redirect('/issues/' . $issueId, l('notice_successful_delete'));
    }

    private function renderIssueForm(?array $issue, array $data, array $errors, int $status = 200): Response
    {
        $pid = (int)$this->project['id'];
        return $this->render('issues/form', [
            'pageTitle' => $issue ? l('label_issue_edit', ['id' => "#{$issue['id']}"]) : l('label_issue_new'),
            'issue' => $issue,
            'data' => $data,
            'errors' => $errors,
            'trackers' => Project::trackers($pid),
            'statuses' => Database::fetchAll('SELECT * FROM issue_statuses ORDER BY position ASC'),
            'priorities' => Database::fetchAll("SELECT * FROM enumerations WHERE type = 'IssuePriority' AND active = 1 ORDER BY position ASC"),
            'assignees' => Project::assignableUsers($pid),
            'versions' => Database::fetchAll('SELECT * FROM versions WHERE project_id = ? ORDER BY effective_date ASC', [$pid]),
            'categories' => Database::fetchAll('SELECT * FROM issue_categories WHERE project_id = ? ORDER BY name ASC', [$pid]),
            'customFields' => CustomField::forType('IssueCustomField'),
            'customValues' => $issue ? CustomField::valuesFor('Issue', (int)$issue['id']) : ($data['custom_field_values'] ?? []),
        ], 'layouts/base', $status);
    }

    private function serializeIssue(array $i): array
    {
        return [
            'id' => (int)$i['id'],
            'project' => ['id' => (int)$i['project_id'], 'name' => $i['project_name'], 'identifier' => $i['project_identifier']],
            'tracker' => ['id' => (int)$i['tracker_id'], 'name' => $i['tracker_name']],
            'status' => ['id' => (int)$i['status_id'], 'name' => $i['status_name'], 'is_closed' => (bool)$i['status_is_closed']],
            'priority' => ['id' => (int)$i['priority_id'], 'name' => $i['priority_name']],
            'author' => ['id' => (int)$i['author_id'], 'name' => trim(($i['author_lastname'] ?? '') . ' ' . ($i['author_firstname'] ?? ''))],
            'assigned_to' => $i['assigned_to_id'] ? ['id' => (int)$i['assigned_to_id'], 'name' => trim(($i['assigned_lastname'] ?? '') . ' ' . ($i['assigned_firstname'] ?? ''))] : null,
            'subject' => $i['subject'],
            'description' => $i['description'],
            'start_date' => $i['start_date'],
            'due_date' => $i['due_date'],
            'done_ratio' => (int)$i['done_ratio'],
            'estimated_hours' => $i['estimated_hours'] !== null ? (float)$i['estimated_hours'] : null,
            'created_on' => $i['created_on'],
            'updated_on' => $i['updated_on'],
        ];
    }
}
