<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Core\Setting;
use Redmine\Models\Project;

final class ActivitiesController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) {
            return $resp;
        }
        $this->currentMenuItem = 'activity';

        $days = max(1, (int)Setting::get('activity_days_default', '30'));
        $toDate = (string)$this->request->get('from', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = date('Y-m-d');
        }
        $fromDate = date('Y-m-d', strtotime($toDate . " -{$days} days"));
        $fromTs = $fromDate . ' 00:00:00';
        $toTs = $toDate . ' 23:59:59';

        $types = ['issues', 'journals', 'news', 'documents', 'wiki', 'messages', 'time_entries'];
        $selectedTypes = [];
        $hasTypeFilter = false;
        foreach ($types as $t) {
            if ($this->request->get("show_{$t}") !== null) {
                $hasTypeFilter = true;
                if ($this->request->get("show_{$t}") === '1') {
                    $selectedTypes[] = $t;
                }
            }
        }
        if (!$hasTypeFilter) {
            $selectedTypes = ['issues', 'journals', 'news', 'documents', 'wiki', 'messages'];
        }

        $projectIds = $this->project
            ? [(int)$this->project['id']]
            : Project::visibleProjectIds(Auth::user());

        $events = [];
        if (!empty($projectIds)) {
            $ph = implode(',', array_fill(0, count($projectIds), '?'));

            if (in_array('issues', $selectedTypes, true)) {
                $rows = Database::fetchAll(
                    "SELECT i.id, i.subject, i.description, i.created_on, t.name AS tracker_name, s.name AS status_name,
                            p.name AS project_name, p.identifier AS project_identifier,
                            u.id AS user_id, u.login, u.firstname, u.lastname
                     FROM issues i
                     INNER JOIN trackers t ON t.id = i.tracker_id
                     INNER JOIN issue_statuses s ON s.id = i.status_id
                     INNER JOIN projects p ON p.id = i.project_id
                     INNER JOIN users u ON u.id = i.author_id
                     WHERE i.project_id IN ({$ph}) AND i.created_on BETWEEN ? AND ?",
                    array_merge($projectIds, [$fromTs, $toTs])
                );
                foreach ($rows as $r) {
                    $events[] = [
                        'type' => 'issue',
                        'icon' => 'issue',
                        'datetime' => $r['created_on'],
                        'project_name' => $r['project_name'],
                        'title' => "{$r['tracker_name']} #{$r['id']} ({$r['status_name']}): {$r['subject']}",
                        'url' => "/issues/{$r['id']}",
                        'description' => mb_substr((string)$r['description'], 0, 200),
                        'user' => ['id' => $r['user_id'], 'login' => $r['login'], 'firstname' => $r['firstname'], 'lastname' => $r['lastname']],
                    ];
                }
            }

            if (in_array('journals', $selectedTypes, true)) {
                $rows = Database::fetchAll(
                    "SELECT j.id, j.notes, j.created_on, i.id AS issue_id, i.subject, t.name AS tracker_name,
                            p.name AS project_name, u.id AS user_id, u.login, u.firstname, u.lastname
                     FROM journals j
                     INNER JOIN issues i ON i.id = j.journalized_id AND j.journalized_type = 'Issue'
                     INNER JOIN trackers t ON t.id = i.tracker_id
                     INNER JOIN projects p ON p.id = i.project_id
                     INNER JOIN users u ON u.id = j.user_id
                     WHERE i.project_id IN ({$ph}) AND j.private_notes = 0 AND j.created_on BETWEEN ? AND ?",
                    array_merge($projectIds, [$fromTs, $toTs])
                );
                foreach ($rows as $r) {
                    $events[] = [
                        'type' => 'issue-note',
                        'icon' => 'issue-note',
                        'datetime' => $r['created_on'],
                        'project_name' => $r['project_name'],
                        'title' => "{$r['tracker_name']} #{$r['issue_id']}: {$r['subject']}",
                        'url' => "/issues/{$r['issue_id']}#note-{$r['id']}",
                        'description' => mb_substr((string)$r['notes'], 0, 200),
                        'user' => ['id' => $r['user_id'], 'login' => $r['login'], 'firstname' => $r['firstname'], 'lastname' => $r['lastname']],
                    ];
                }
            }

            if (in_array('news', $selectedTypes, true)) {
                $rows = Database::fetchAll(
                    "SELECT n.*, p.name AS project_name, u.id AS user_id, u.login, u.firstname, u.lastname
                     FROM news n
                     INNER JOIN projects p ON p.id = n.project_id
                     INNER JOIN users u ON u.id = n.author_id
                     WHERE n.project_id IN ({$ph}) AND n.created_on BETWEEN ? AND ?",
                    array_merge($projectIds, [$fromTs, $toTs])
                );
                foreach ($rows as $r) {
                    $events[] = [
                        'type' => 'news',
                        'icon' => 'news',
                        'datetime' => $r['created_on'],
                        'project_name' => $r['project_name'],
                        'title' => $r['title'],
                        'url' => "/news/{$r['id']}",
                        'description' => (string)($r['summary'] ?: mb_substr((string)$r['description'], 0, 200)),
                        'user' => ['id' => $r['user_id'], 'login' => $r['login'], 'firstname' => $r['firstname'], 'lastname' => $r['lastname']],
                    ];
                }
            }

            if (in_array('wiki', $selectedTypes, true)) {
                $rows = Database::fetchAll(
                    "SELECT wv.version, wv.comments, wv.updated_on, wp.title, p.name AS project_name, p.identifier AS project_identifier,
                            u.id AS user_id, u.login, u.firstname, u.lastname
                     FROM wiki_content_versions wv
                     INNER JOIN wiki_pages wp ON wp.id = wv.page_id
                     INNER JOIN wikis w ON w.id = wp.wiki_id
                     INNER JOIN projects p ON p.id = w.project_id
                     LEFT JOIN users u ON u.id = wv.author_id
                     WHERE w.project_id IN ({$ph}) AND wv.updated_on BETWEEN ? AND ?",
                    array_merge($projectIds, [$fromTs, $toTs])
                );
                foreach ($rows as $r) {
                    $events[] = [
                        'type' => 'wiki-page',
                        'icon' => 'wiki-edit',
                        'datetime' => $r['updated_on'],
                        'project_name' => $r['project_name'],
                        'title' => "Wiki: {$r['title']} (#{$r['version']})",
                        'url' => '/projects/' . rawurlencode($r['project_identifier']) . '/wiki/' . rawurlencode($r['title']),
                        'description' => (string)$r['comments'],
                        'user' => $r['user_id'] ? ['id' => $r['user_id'], 'login' => $r['login'], 'firstname' => $r['firstname'], 'lastname' => $r['lastname']] : null,
                    ];
                }
            }

            if (in_array('documents', $selectedTypes, true)) {
                $rows = Database::fetchAll(
                    "SELECT d.*, p.name AS project_name FROM documents d
                     INNER JOIN projects p ON p.id = d.project_id
                     WHERE d.project_id IN ({$ph}) AND d.created_on BETWEEN ? AND ?",
                    array_merge($projectIds, [$fromTs, $toTs])
                );
                foreach ($rows as $r) {
                    $events[] = [
                        'type' => 'document',
                        'icon' => 'document',
                        'datetime' => $r['created_on'],
                        'project_name' => $r['project_name'],
                        'title' => $r['title'],
                        'url' => "/documents/{$r['id']}",
                        'description' => mb_substr((string)$r['description'], 0, 200),
                        'user' => null,
                    ];
                }
            }

            if (in_array('messages', $selectedTypes, true)) {
                $rows = Database::fetchAll(
                    "SELECT m.*, b.name AS board_name, p.name AS project_name,
                            u.id AS user_id, u.login, u.firstname, u.lastname
                     FROM messages m
                     INNER JOIN boards b ON b.id = m.board_id
                     INNER JOIN projects p ON p.id = b.project_id
                     INNER JOIN users u ON u.id = m.author_id
                     WHERE b.project_id IN ({$ph}) AND m.created_on BETWEEN ? AND ?",
                    array_merge($projectIds, [$fromTs, $toTs])
                );
                foreach ($rows as $r) {
                    $topicId = $r['parent_id'] ?: $r['id'];
                    $events[] = [
                        'type' => 'message',
                        'icon' => 'comment',
                        'datetime' => $r['created_on'],
                        'project_name' => $r['project_name'],
                        'title' => "{$r['board_name']}: {$r['subject']}",
                        'url' => "/boards/{$r['board_id']}/topics/{$topicId}",
                        'description' => mb_substr((string)$r['content'], 0, 200),
                        'user' => ['id' => $r['user_id'], 'login' => $r['login'], 'firstname' => $r['firstname'], 'lastname' => $r['lastname']],
                    ];
                }
            }

            if (in_array('time_entries', $selectedTypes, true)) {
                $rows = Database::fetchAll(
                    "SELECT te.*, e.name AS activity_name, p.name AS project_name,
                            u.id AS user_id, u.login, u.firstname, u.lastname
                     FROM time_entries te
                     INNER JOIN enumerations e ON e.id = te.activity_id
                     INNER JOIN projects p ON p.id = te.project_id
                     INNER JOIN users u ON u.id = te.user_id
                     WHERE te.project_id IN ({$ph}) AND te.created_on BETWEEN ? AND ?",
                    array_merge($projectIds, [$fromTs, $toTs])
                );
                foreach ($rows as $r) {
                    $events[] = [
                        'type' => 'time-entry',
                        'icon' => 'time',
                        'datetime' => $r['created_on'],
                        'project_name' => $r['project_name'],
                        'title' => sprintf('%.2f %s (%s)', (float)$r['hours'], l('field_hours'), $r['activity_name']),
                        'url' => $r['issue_id'] ? "/issues/{$r['issue_id']}" : '/time_entries',
                        'description' => (string)$r['comments'],
                        'user' => ['id' => $r['user_id'], 'login' => $r['login'], 'firstname' => $r['firstname'], 'lastname' => $r['lastname']],
                    ];
                }
            }
        }

        usort($events, fn($a, $b) => strcmp($b['datetime'], $a['datetime']));

        $grouped = [];
        foreach ($events as $ev) {
            $day = substr($ev['datetime'], 0, 10);
            $grouped[$day][] = $ev;
        }

        return $this->render('activities/index', [
            'pageTitle' => l('label_activity'),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'days' => $days,
            'grouped' => $grouped,
            'selectedTypes' => $selectedTypes,
            'allTypes' => $types,
        ]);
    }
}
