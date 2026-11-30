<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Issue;

final class GanttsController extends Controller
{
    public function show(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) {
            return $resp;
        }
        if ($resp = $this->requirePermission('view_gantt')) {
            return $resp;
        }
        $this->currentMenuItem = 'gantt';

        $year = max(2000, min(2100, (int)$this->request->get('year', date('Y'))));
        $month = max(1, min(12, (int)$this->request->get('month', date('n'))));
        $months = max(1, min(12, (int)$this->request->get('months', 3)));
        $zoom = max(1, min(4, (int)$this->request->get('zoom', 2)));
        $statusFilter = (string)$this->request->get('status_id', 'open');

        $startDate = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $endDate = $startDate->modify("+{$months} months")->modify('-1 day');

        $result = Issue::search([
            'project_id' => $this->project ? (int)$this->project['id'] : null,
            'status_id' => $statusFilter,
            'sort' => 'id',
            'dir' => 'asc',
        ], Auth::user(), 1, 200);

        $versions = [];
        if ($this->project) {
            $versions = Database::fetchAll(
                'SELECT * FROM versions WHERE project_id = ? ORDER BY effective_date ASC, name ASC',
                [$this->project['id']]
            );
        }

        return $this->render('gantts/show', [
            'pageTitle' => l('label_gantt'),
            'year' => $year,
            'month' => $month,
            'months' => $months,
            'zoom' => $zoom,
            'statusFilter' => $statusFilter,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'issues' => $result['items'],
            'versions' => $versions,
        ]);
    }
}
