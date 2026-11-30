<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;

final class IssueStatusesController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $statuses = Database::fetchAll('SELECT * FROM issue_statuses ORDER BY position ASC');
        return $this->render('issue_statuses/index', [
            'pageTitle' => l('label_issue_status_plural'),
            'statuses' => $statuses,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        return $this->render('issue_statuses/form', [
            'pageTitle' => l('label_issue_status_new'),
            'statusItem' => null,
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $name = trim((string)$this->request->post('name', ''));
        if ($name === '') {
            return $this->render('issue_statuses/form', [
                'pageTitle' => l('label_issue_status_new'),
                'statusItem' => null,
                'errors' => [l('field_name') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }
        $pos = ((int)Database::fetchValue('SELECT COALESCE(MAX(position), 0) FROM issue_statuses')) + 1;
        Database::insert('issue_statuses', [
            'name' => $name,
            'description' => trim((string)$this->request->post('description', '')),
            'is_closed' => !empty($this->request->post('is_closed')) ? 1 : 0,
            'default_done_ratio' => $this->request->post('default_done_ratio') !== '' ? (int)$this->request->post('default_done_ratio') : null,
            'position' => $pos,
        ]);
        return $this->redirect('/issue_statuses', l('notice_successful_create'));
    }

    public function edit(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $statusItem = Database::fetchOne('SELECT * FROM issue_statuses WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$statusItem) return $this->renderError(404, l('notice_file_not_found'));
        return $this->render('issue_statuses/form', [
            'pageTitle' => $statusItem['name'],
            'statusItem' => $statusItem,
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $id = (int)$this->request->param('id');
        Database::update('issue_statuses', [
            'name' => trim((string)$this->request->post('name', '')),
            'description' => trim((string)$this->request->post('description', '')),
            'is_closed' => !empty($this->request->post('is_closed')) ? 1 : 0,
            'default_done_ratio' => $this->request->post('default_done_ratio') !== '' ? (int)$this->request->post('default_done_ratio') : null,
        ], 'id = ?', [$id]);
        return $this->redirect('/issue_statuses', l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $id = (int)$this->request->param('id');
        if ((int)Database::fetchValue('SELECT COUNT(*) FROM issues WHERE status_id = ?', [$id]) > 0) {
            return $this->redirect('/issue_statuses', null, l('error_unable_delete_issue_status'));
        }
        Database::delete('issue_statuses', 'id = ?', [$id]);
        return $this->redirect('/issue_statuses', l('notice_successful_delete'));
    }
}
