<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Project;

final class SearchController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) return $resp;
        $q = trim((string)$this->request->get('q', ''));
        $results = [];

        if ($q !== '') {
            $projectIds = $this->project ? [(int)$this->project['id']] : Project::visibleProjectIds(Auth::user());
            $like = '%' . $q . '%';

            if (!$this->project) {
                $projs = Database::fetchAll(
                    'SELECT * FROM projects WHERE status = 1 AND (name LIKE ? OR description LIKE ? OR identifier LIKE ?) LIMIT 20',
                    [$like, $like, $like]
                );
                foreach ($projs as $p) {
                    if (Project::isVisible($p, Auth::user())) {
                        $results[] = [
                            'type' => 'project',
                            'title' => $p['name'],
                            'url' => '/projects/' . rawurlencode($p['identifier']),
                            'description' => mb_substr((string)$p['description'], 0, 200),
                            'datetime' => $p['created_on'],
                        ];
                    }
                }
            }

            if (!empty($projectIds)) {
                $ph = implode(',', array_fill(0, count($projectIds), '?'));

                $issues = Database::fetchAll(
                    "SELECT i.*, t.name AS tracker_name, s.name AS status_name, p.name AS project_name
                     FROM issues i
                     INNER JOIN trackers t ON t.id = i.tracker_id
                     INNER JOIN issue_statuses s ON s.id = i.status_id
                     INNER JOIN projects p ON p.id = i.project_id
                     WHERE i.project_id IN ({$ph}) AND (i.subject LIKE ? OR i.description LIKE ? OR CAST(i.id AS TEXT) = ?)
                     ORDER BY i.updated_on DESC LIMIT 50",
                    array_merge($projectIds, [$like, $like, ltrim($q, '#')])
                );
                foreach ($issues as $i) {
                    $results[] = [
                        'type' => 'issue',
                        'title' => "{$i['project_name']} - {$i['tracker_name']} #{$i['id']} ({$i['status_name']}): {$i['subject']}",
                        'url' => "/issues/{$i['id']}",
                        'description' => mb_substr((string)$i['description'], 0, 200),
                        'datetime' => $i['updated_on'],
                    ];
                }

                $wikis = Database::fetchAll(
                    "SELECT wp.title, wc.text, wc.updated_on, p.name AS project_name, p.identifier
                     FROM wiki_pages wp
                     INNER JOIN wiki_contents wc ON wc.page_id = wp.id
                     INNER JOIN wikis w ON w.id = wp.wiki_id
                     INNER JOIN projects p ON p.id = w.project_id
                     WHERE w.project_id IN ({$ph}) AND (wp.title LIKE ? OR wc.text LIKE ?)
                     ORDER BY wc.updated_on DESC LIMIT 30",
                    array_merge($projectIds, [$like, $like])
                );
                foreach ($wikis as $w) {
                    $results[] = [
                        'type' => 'wiki-page',
                        'title' => "{$w['project_name']} - Wiki: {$w['title']}",
                        'url' => '/projects/' . rawurlencode($w['identifier']) . '/wiki/' . rawurlencode($w['title']),
                        'description' => mb_substr((string)$w['text'], 0, 200),
                        'datetime' => $w['updated_on'],
                    ];
                }

                $news = Database::fetchAll(
                    "SELECT n.*, p.name AS project_name FROM news n INNER JOIN projects p ON p.id = n.project_id
                     WHERE n.project_id IN ({$ph}) AND (n.title LIKE ? OR n.summary LIKE ? OR n.description LIKE ?)
                     ORDER BY n.created_on DESC LIMIT 20",
                    array_merge($projectIds, [$like, $like, $like])
                );
                foreach ($news as $n) {
                    $results[] = [
                        'type' => 'news',
                        'title' => "{$n['project_name']} - {$n['title']}",
                        'url' => "/news/{$n['id']}",
                        'description' => (string)($n['summary'] ?: mb_substr((string)$n['description'], 0, 200)),
                        'datetime' => $n['created_on'],
                    ];
                }

                $docs = Database::fetchAll(
                    "SELECT d.*, p.name AS project_name FROM documents d INNER JOIN projects p ON p.id = d.project_id
                     WHERE d.project_id IN ({$ph}) AND (d.title LIKE ? OR d.description LIKE ?)
                     ORDER BY d.created_on DESC LIMIT 20",
                    array_merge($projectIds, [$like, $like])
                );
                foreach ($docs as $d) {
                    $results[] = [
                        'type' => 'document',
                        'title' => "{$d['project_name']} - {$d['title']}",
                        'url' => "/documents/{$d['id']}",
                        'description' => mb_substr((string)$d['description'], 0, 200),
                        'datetime' => $d['created_on'],
                    ];
                }

                $msgs = Database::fetchAll(
                    "SELECT m.*, b.name AS board_name, p.name AS project_name FROM messages m
                     INNER JOIN boards b ON b.id = m.board_id INNER JOIN projects p ON p.id = b.project_id
                     WHERE b.project_id IN ({$ph}) AND (m.subject LIKE ? OR m.content LIKE ?)
                     ORDER BY m.created_on DESC LIMIT 20",
                    array_merge($projectIds, [$like, $like])
                );
                foreach ($msgs as $m) {
                    $topicId = $m['parent_id'] ?: $m['id'];
                    $results[] = [
                        'type' => 'message',
                        'title' => "{$m['project_name']} - {$m['board_name']}: {$m['subject']}",
                        'url' => "/boards/{$m['board_id']}/topics/{$topicId}",
                        'description' => mb_substr((string)$m['content'], 0, 200),
                        'datetime' => $m['created_on'],
                    ];
                }
            }
        }

        usort($results, fn($a, $b) => strcmp($b['datetime'], $a['datetime']));

        return $this->render('search/index', [
            'pageTitle' => l('label_search'),
            'query' => $q,
            'results' => $results,
        ]);
    }
}
