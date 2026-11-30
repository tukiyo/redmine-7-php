<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;

final class ReportsController extends Controller
{
    public function issueReport(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_issues')) return $resp;
        $this->currentMenuItem = 'issues';
        $pid = (int)$this->project['id'];

        $byTracker = Database::fetchAll(
            'SELECT t.name, SUM(CASE WHEN s.is_closed = 0 THEN 1 ELSE 0 END) AS open_cnt,
                    SUM(CASE WHEN s.is_closed = 1 THEN 1 ELSE 0 END) AS closed_cnt, COUNT(i.id) AS total_cnt
             FROM trackers t
             INNER JOIN projects_trackers pt ON pt.tracker_id = t.id AND pt.project_id = ?
             LEFT JOIN issues i ON i.tracker_id = t.id AND i.project_id = ?
             LEFT JOIN issue_statuses s ON s.id = i.status_id
             GROUP BY t.id ORDER BY t.position ASC',
            [$pid, $pid]
        );
        $byPriority = Database::fetchAll(
            "SELECT e.name, SUM(CASE WHEN s.is_closed = 0 THEN 1 ELSE 0 END) AS open_cnt,
                    SUM(CASE WHEN s.is_closed = 1 THEN 1 ELSE 0 END) AS closed_cnt, COUNT(i.id) AS total_cnt
             FROM enumerations e
             LEFT JOIN issues i ON i.priority_id = e.id AND i.project_id = ?
             LEFT JOIN issue_statuses s ON s.id = i.status_id
             WHERE e.type = 'IssuePriority'
             GROUP BY e.id ORDER BY e.position ASC",
            [$pid]
        );
        $byAssignee = Database::fetchAll(
            "SELECT COALESCE(u.lastname || ' ' || u.firstname, '(Unassigned)') AS name,
                    SUM(CASE WHEN s.is_closed = 0 THEN 1 ELSE 0 END) AS open_cnt,
                    SUM(CASE WHEN s.is_closed = 1 THEN 1 ELSE 0 END) AS closed_cnt, COUNT(i.id) AS total_cnt
             FROM issues i
             INNER JOIN issue_statuses s ON s.id = i.status_id
             LEFT JOIN users u ON u.id = i.assigned_to_id
             WHERE i.project_id = ?
             GROUP BY i.assigned_to_id ORDER BY total_cnt DESC",
            [$pid]
        );
        $byVersion = Database::fetchAll(
            "SELECT v.name, SUM(CASE WHEN s.is_closed = 0 THEN 1 ELSE 0 END) AS open_cnt,
                    SUM(CASE WHEN s.is_closed = 1 THEN 1 ELSE 0 END) AS closed_cnt, COUNT(i.id) AS total_cnt
             FROM versions v
             LEFT JOIN issues i ON i.fixed_version_id = v.id AND i.project_id = ?
             LEFT JOIN issue_statuses s ON s.id = i.status_id
             WHERE v.project_id = ?
             GROUP BY v.id ORDER BY v.effective_date ASC",
            [$pid, $pid]
        );
        $byCategory = Database::fetchAll(
            "SELECT c.name, SUM(CASE WHEN s.is_closed = 0 THEN 1 ELSE 0 END) AS open_cnt,
                    SUM(CASE WHEN s.is_closed = 1 THEN 1 ELSE 0 END) AS closed_cnt, COUNT(i.id) AS total_cnt
             FROM issue_categories c
             LEFT JOIN issues i ON i.category_id = c.id AND i.project_id = ?
             LEFT JOIN issue_statuses s ON s.id = i.status_id
             WHERE c.project_id = ?
             GROUP BY c.id ORDER BY c.name ASC",
            [$pid, $pid]
        );

        return $this->render('reports/issue_report', [
            'pageTitle' => l('label_summary'),
            'byTracker' => $byTracker,
            'byPriority' => $byPriority,
            'byAssignee' => $byAssignee,
            'byVersion' => $byVersion,
            'byCategory' => $byCategory,
        ]);
    }
}
