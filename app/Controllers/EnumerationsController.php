<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;

final class EnumerationsController extends Controller
{
    public const TYPES = [
        'IssuePriority' => 'enumeration_issue_priorities',
        'DocumentCategory' => 'enumeration_doc_categories',
        'TimeEntryActivity' => 'enumeration_activities',
    ];

    public function index(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $grouped = [];
        foreach (self::TYPES as $type => $labelKey) {
            $grouped[$type] = Database::fetchAll('SELECT * FROM enumerations WHERE type = ? ORDER BY position ASC, id ASC', [$type]);
        }
        return $this->render('enumerations/index', [
            'pageTitle' => l('label_enumerations'),
            'grouped' => $grouped,
            'types' => self::TYPES,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $type = (string)$this->request->get('type', 'IssuePriority');
        if (!array_key_exists($type, self::TYPES)) $type = 'IssuePriority';
        return $this->render('enumerations/form', [
            'pageTitle' => l('label_enumeration_new'),
            'item' => null,
            'data' => ['type' => $type, 'name' => '', 'active' => 1, 'is_default' => 0],
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $name = trim((string)$this->request->post('name', ''));
        $type = (string)$this->request->post('type', 'IssuePriority');
        if (!array_key_exists($type, self::TYPES)) $type = 'IssuePriority';
        if ($name === '') {
            return $this->render('enumerations/form', [
                'pageTitle' => l('label_enumeration_new'),
                'item' => null,
                'data' => $this->request->body,
                'errors' => [l('field_name') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }
        $isDefault = !empty($this->request->post('is_default')) ? 1 : 0;
        if ($isDefault) {
            Database::update('enumerations', ['is_default' => 0], 'type = ?', [$type]);
        }
        $pos = ((int)Database::fetchValue('SELECT COALESCE(MAX(position), 0) FROM enumerations WHERE type = ?', [$type])) + 1;
        Database::insert('enumerations', [
            'type' => $type,
            'name' => $name,
            'active' => !empty($this->request->post('active')) ? 1 : 0,
            'is_default' => $isDefault,
            'position' => $pos,
        ]);
        return $this->redirect('/enumerations', l('notice_successful_create'));
    }

    public function edit(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $item = Database::fetchOne('SELECT * FROM enumerations WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$item) return $this->renderError(404, l('notice_file_not_found'));
        return $this->render('enumerations/form', [
            'pageTitle' => $item['name'],
            'item' => $item,
            'data' => $item,
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $item = Database::fetchOne('SELECT * FROM enumerations WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$item) return $this->renderError(404, l('notice_file_not_found'));
        $isDefault = !empty($this->request->post('is_default')) ? 1 : 0;
        if ($isDefault) {
            Database::update('enumerations', ['is_default' => 0], 'type = ?', [$item['type']]);
        }
        Database::update('enumerations', [
            'name' => trim((string)$this->request->post('name', $item['name'])),
            'active' => !empty($this->request->post('active')) ? 1 : 0,
            'is_default' => $isDefault,
        ], 'id = ?', [$item['id']]);
        return $this->redirect('/enumerations', l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        Database::delete('enumerations', 'id = ?', [(int)$this->request->param('id')]);
        return $this->redirect('/enumerations', l('notice_successful_delete'));
    }
}
