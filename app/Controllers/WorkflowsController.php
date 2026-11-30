<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;

final class WorkflowsController extends Controller
{
    public function edit(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $roles = Database::fetchAll('SELECT * FROM roles WHERE builtin = 0 ORDER BY position ASC');
        $trackers = Database::fetchAll('SELECT * FROM trackers ORDER BY position ASC');
        $statuses = Database::fetchAll('SELECT * FROM issue_statuses ORDER BY position ASC');

        $roleId = (int)$this->request->get('role_id', $roles[0]['id'] ?? 0);
        $trackerId = (int)$this->request->get('tracker_id', $trackers[0]['id'] ?? 0);

        $transitions = [];
        if ($roleId > 0 && $trackerId > 0) {
            $rows = Database::fetchAll(
                "SELECT old_status_id, new_status_id FROM workflows WHERE role_id = ? AND tracker_id = ? AND type = 'WorkflowTransition'",
                [$roleId, $trackerId]
            );
            foreach ($rows as $r) {
                $transitions[(int)$r['old_status_id']][(int)$r['new_status_id']] = true;
            }
        }

        return $this->render('workflows/edit', [
            'pageTitle' => l('label_workflow'),
            'roles' => $roles,
            'trackers' => $trackers,
            'statuses' => $statuses,
            'roleId' => $roleId,
            'trackerId' => $trackerId,
            'transitions' => $transitions,
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $roleId = (int)$this->request->post('role_id', 0);
        $trackerId = (int)$this->request->post('tracker_id', 0);
        $matrix = (array)$this->request->post('transitions', []);

        if ($roleId > 0 && $trackerId > 0) {
            Database::transaction(function () use ($roleId, $trackerId, $matrix): void {
                Database::delete('workflows', "role_id = ? AND tracker_id = ? AND type = 'WorkflowTransition'", [$roleId, $trackerId]);
                foreach ($matrix as $oldId => $targets) {
                    foreach ((array)$targets as $newId => $val) {
                        if ($val && (int)$oldId !== (int)$newId) {
                            Database::insert('workflows', [
                                'role_id' => $roleId,
                                'tracker_id' => $trackerId,
                                'old_status_id' => (int)$oldId,
                                'new_status_id' => (int)$newId,
                                'type' => 'WorkflowTransition',
                            ]);
                        }
                    }
                }
            });
        }

        return $this->redirect("/workflows/edit?role_id={$roleId}&tracker_id={$trackerId}", l('notice_successful_update'));
    }
}
