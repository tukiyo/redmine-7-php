<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;

final class TrackersController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $trackers = Database::fetchAll(
            'SELECT t.*, s.name AS default_status_name FROM trackers t
             LEFT JOIN issue_statuses s ON s.id = t.default_status_id ORDER BY t.position ASC'
        );
        return $this->render('trackers/index', [
            'pageTitle' => l('label_tracker_plural'),
            'trackers' => $trackers,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        return $this->render('trackers/form', [
            'pageTitle' => l('label_tracker_new'),
            'tracker' => null,
            'statuses' => Database::fetchAll('SELECT * FROM issue_statuses ORDER BY position ASC'),
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $name = trim((string)$this->request->post('name', ''));
        if ($name === '') {
            return $this->render('trackers/form', [
                'pageTitle' => l('label_tracker_new'),
                'tracker' => null,
                'statuses' => Database::fetchAll('SELECT * FROM issue_statuses ORDER BY position ASC'),
                'errors' => [l('field_name') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }
        $pos = ((int)Database::fetchValue('SELECT COALESCE(MAX(position), 0) FROM trackers')) + 1;
        Database::insert('trackers', [
            'name' => $name,
            'description' => trim((string)$this->request->post('description', '')),
            'default_status_id' => $this->request->post('default_status_id') ? (int)$this->request->post('default_status_id') : null,
            'is_in_roadmap' => !empty($this->request->post('is_in_roadmap')) ? 1 : 0,
            'position' => $pos,
        ]);
        return $this->redirect('/trackers', l('notice_successful_create'));
    }

    public function edit(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $tracker = Database::fetchOne('SELECT * FROM trackers WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$tracker) return $this->renderError(404, l('notice_file_not_found'));
        return $this->render('trackers/form', [
            'pageTitle' => $tracker['name'],
            'tracker' => $tracker,
            'statuses' => Database::fetchAll('SELECT * FROM issue_statuses ORDER BY position ASC'),
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $id = (int)$this->request->param('id');
        Database::update('trackers', [
            'name' => trim((string)$this->request->post('name', '')),
            'description' => trim((string)$this->request->post('description', '')),
            'default_status_id' => $this->request->post('default_status_id') ? (int)$this->request->post('default_status_id') : null,
            'is_in_roadmap' => !empty($this->request->post('is_in_roadmap')) ? 1 : 0,
        ], 'id = ?', [$id]);
        return $this->redirect('/trackers', l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $id = (int)$this->request->param('id');
        if ((int)Database::fetchValue('SELECT COUNT(*) FROM issues WHERE tracker_id = ?', [$id]) > 0) {
            return $this->redirect('/trackers', null, l('error_can_not_delete_tracker'));
        }
        Database::delete('trackers', 'id = ?', [$id]);
        return $this->redirect('/trackers', l('notice_successful_delete'));
    }
}
