<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Issue;

final class CalendarsController extends Controller
{
    public function show(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('view_calendar')) {
            return $resp;
        }
        $this->currentMenuItem = 'calendar';

        $year = max(2000, min(2100, (int)$this->request->get('year', date('Y'))));
        $month = max(1, min(12, (int)$this->request->get('month', date('n'))));

        $firstOfMonth = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $lastOfMonth = $firstOfMonth->modify('last day of this month');

        // Start calendar grid on Monday
        $startDow = (int)$firstOfMonth->format('N'); // 1 (Mon) to 7 (Sun)
        $gridStart = $firstOfMonth->modify('-' . ($startDow - 1) . ' days');
        $endDow = (int)$lastOfMonth->format('N');
        $gridEnd = $lastOfMonth->modify('+' . (7 - $endDow) . ' days');

        $result = Issue::search([
            'project_id' => $this->project ? (int)$this->project['id'] : null,
            'status_id' => 'all',
        ], Auth::user(), 1, 500);

        $eventsByDate = [];
        foreach ($result['items'] as $issue) {
            if (!empty($issue['start_date'])) {
                $eventsByDate[$issue['start_date']][] = ['type' => 'start', 'issue' => $issue];
            }
            if (!empty($issue['due_date'])) {
                $eventsByDate[$issue['due_date']][] = ['type' => 'due', 'issue' => $issue];
            }
        }

        if ($this->project) {
            $versions = Database::fetchAll(
                'SELECT * FROM versions WHERE project_id = ? AND effective_date IS NOT NULL',
                [$this->project['id']]
            );
            foreach ($versions as $v) {
                $eventsByDate[$v['effective_date']][] = ['type' => 'version', 'version' => $v];
            }
        }

        return $this->render('calendars/show', [
            'pageTitle' => l('label_calendar'),
            'year' => $year,
            'month' => $month,
            'firstOfMonth' => $firstOfMonth,
            'gridStart' => $gridStart,
            'gridEnd' => $gridEnd,
            'eventsByDate' => $eventsByDate,
        ]);
    }
}
