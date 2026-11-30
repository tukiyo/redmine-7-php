<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\CustomField;

final class CustomFieldsController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $tab = (string)$this->request->get('tab', 'IssueCustomField');
        if (!array_key_exists($tab, CustomField::TYPES)) {
            $tab = 'IssueCustomField';
        }
        $fields = CustomField::forType($tab);
        return $this->render('custom_fields/index', [
            'pageTitle' => l('label_custom_field_plural'),
            'tab' => $tab,
            'fields' => $fields,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $type = (string)$this->request->get('type', 'IssueCustomField');
        if (!array_key_exists($type, CustomField::TYPES)) {
            $type = 'IssueCustomField';
        }
        return $this->render('custom_fields/form', [
            'pageTitle' => l('label_custom_field_new'),
            'field' => null,
            'data' => [
                'type' => $type,
                'name' => '',
                'field_format' => 'string',
                'possible_values' => '',
                'default_value' => '',
                'description' => '',
                'is_required' => 0,
                'is_for_all' => 1,
                'is_filter' => 1,
                'searchable' => 1,
            ],
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $name = trim((string)$this->request->post('name', ''));
        $type = (string)$this->request->post('type', 'IssueCustomField');
        if ($name === '') {
            return $this->render('custom_fields/form', [
                'pageTitle' => l('label_custom_field_new'),
                'field' => null,
                'data' => $this->request->body,
                'errors' => [l('field_name') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }
        $pos = ((int)Database::fetchValue('SELECT COALESCE(MAX(position), 0) FROM custom_fields WHERE type = ?', [$type])) + 1;
        Database::insert('custom_fields', [
            'type' => array_key_exists($type, CustomField::TYPES) ? $type : 'IssueCustomField',
            'name' => $name,
            'field_format' => in_array($this->request->post('field_format'), CustomField::FORMATS, true) ? (string)$this->request->post('field_format') : 'string',
            'possible_values' => (string)$this->request->post('possible_values', ''),
            'default_value' => trim((string)$this->request->post('default_value', '')),
            'description' => trim((string)$this->request->post('description', '')),
            'is_required' => !empty($this->request->post('is_required')) ? 1 : 0,
            'is_for_all' => !empty($this->request->post('is_for_all')) ? 1 : 0,
            'is_filter' => !empty($this->request->post('is_filter')) ? 1 : 0,
            'searchable' => !empty($this->request->post('searchable')) ? 1 : 0,
            'position' => $pos,
        ]);
        return $this->redirect('/custom_fields?tab=' . rawurlencode($type), l('notice_successful_create'));
    }

    public function edit(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $field = Database::fetchOne('SELECT * FROM custom_fields WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$field) return $this->renderError(404, l('notice_file_not_found'));
        return $this->render('custom_fields/form', [
            'pageTitle' => $field['name'],
            'field' => $field,
            'data' => $field,
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $field = Database::fetchOne('SELECT * FROM custom_fields WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$field) return $this->renderError(404, l('notice_file_not_found'));
        Database::update('custom_fields', [
            'name' => trim((string)$this->request->post('name', $field['name'])),
            'field_format' => in_array($this->request->post('field_format'), CustomField::FORMATS, true) ? (string)$this->request->post('field_format') : $field['field_format'],
            'possible_values' => (string)$this->request->post('possible_values', ''),
            'default_value' => trim((string)$this->request->post('default_value', '')),
            'description' => trim((string)$this->request->post('description', '')),
            'is_required' => !empty($this->request->post('is_required')) ? 1 : 0,
            'is_for_all' => !empty($this->request->post('is_for_all')) ? 1 : 0,
            'is_filter' => !empty($this->request->post('is_filter')) ? 1 : 0,
            'searchable' => !empty($this->request->post('searchable')) ? 1 : 0,
        ], 'id = ?', [$field['id']]);
        return $this->redirect('/custom_fields?tab=' . rawurlencode($field['type']), l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $field = Database::fetchOne('SELECT * FROM custom_fields WHERE id = ?', [(int)$this->request->param('id')]);
        $tab = $field ? $field['type'] : 'IssueCustomField';
        Database::delete('custom_fields', 'id = ?', [(int)$this->request->param('id')]);
        return $this->redirect('/custom_fields?tab=' . rawurlencode($tab), l('notice_successful_delete'));
    }
}
