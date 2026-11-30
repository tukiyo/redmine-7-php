<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Attachment;
use Redmine\Models\Project;

final class DocumentsController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_documents')) return $resp;
        $this->currentMenuItem = 'documents';

        $docs = Database::fetchAll(
            'SELECT d.*, e.name AS category_name FROM documents d
             INNER JOIN enumerations e ON e.id = d.category_id
             WHERE d.project_id = ? ORDER BY e.position ASC, d.created_on DESC',
            [$this->project['id']]
        );
        $grouped = [];
        foreach ($docs as $d) {
            $grouped[$d['category_name']][] = $d;
        }
        return $this->render('documents/index', [
            'pageTitle' => l('label_document_plural'),
            'grouped' => $grouped,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('add_documents')) return $resp;
        $this->currentMenuItem = 'documents';
        return $this->render('documents/form', [
            'pageTitle' => l('label_document_new'),
            'doc' => null,
            'data' => ['title' => '', 'description' => '', 'category_id' => ''],
            'categories' => Database::fetchAll("SELECT * FROM enumerations WHERE type = 'DocumentCategory' AND active = 1 ORDER BY position ASC"),
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('add_documents')) return $resp;
        $title = trim((string)$this->request->post('title', ''));
        if ($title === '') {
            return $this->render('documents/form', [
                'pageTitle' => l('label_document_new'),
                'doc' => null,
                'data' => $this->request->body,
                'categories' => Database::fetchAll("SELECT * FROM enumerations WHERE type = 'DocumentCategory' AND active = 1 ORDER BY position ASC"),
                'errors' => [l('field_title') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }
        $catId = (int)$this->request->post('category_id', Database::fetchValue("SELECT id FROM enumerations WHERE type='DocumentCategory' ORDER BY position ASC LIMIT 1"));
        $id = Database::insert('documents', [
            'project_id' => (int)$this->project['id'],
            'category_id' => $catId,
            'title' => $title,
            'description' => (string)$this->request->post('description', ''),
            'created_on' => gmdate('Y-m-d H:i:s'),
        ]);
        if (!empty($this->request->files['attachments'])) {
            Attachment::saveUploadedFiles('Document', $id, (int)(Auth::id() ?? 1), $this->request->files['attachments']);
        }
        return $this->redirect('/documents/' . $id, l('notice_successful_create'));
    }

    public function show(): Response
    {
        $doc = Database::fetchOne(
            'SELECT d.*, e.name AS category_name FROM documents d
             INNER JOIN enumerations e ON e.id = d.category_id WHERE d.id = ?',
            [(int)$this->request->param('id')]
        );
        if (!$doc) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$doc['project_id']);
        if ($resp = $this->requirePermission('view_documents')) return $resp;
        $this->currentMenuItem = 'documents';

        return $this->render('documents/show', [
            'pageTitle' => $doc['title'],
            'doc' => $doc,
            'attachments' => Attachment::forContainer('Document', (int)$doc['id']),
        ]);
    }

    public function edit(): Response
    {
        $doc = Database::fetchOne('SELECT * FROM documents WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$doc) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$doc['project_id']);
        if ($resp = $this->requirePermission('edit_documents')) return $resp;
        $this->currentMenuItem = 'documents';
        return $this->render('documents/form', [
            'pageTitle' => $doc['title'],
            'doc' => $doc,
            'data' => $doc,
            'categories' => Database::fetchAll("SELECT * FROM enumerations WHERE type = 'DocumentCategory' AND active = 1 ORDER BY position ASC"),
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        $doc = Database::fetchOne('SELECT * FROM documents WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$doc) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$doc['project_id']);
        if ($resp = $this->requirePermission('edit_documents')) return $resp;
        Database::update('documents', [
            'title' => trim((string)$this->request->post('title', $doc['title'])),
            'category_id' => (int)$this->request->post('category_id', $doc['category_id']),
            'description' => (string)$this->request->post('description', ''),
        ], 'id = ?', [$doc['id']]);
        return $this->redirect('/documents/' . $doc['id'], l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        $doc = Database::fetchOne('SELECT * FROM documents WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$doc) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$doc['project_id']);
        if ($resp = $this->requirePermission('delete_documents')) return $resp;
        Database::delete('documents', 'id = ?', [$doc['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/documents', l('notice_successful_delete'));
    }

    public function addAttachment(): Response
    {
        $doc = Database::fetchOne('SELECT * FROM documents WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$doc) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$doc['project_id']);
        if ($resp = $this->requirePermission('edit_documents')) return $resp;
        if (!empty($this->request->files['attachments'])) {
            Attachment::saveUploadedFiles('Document', (int)$doc['id'], (int)(Auth::id() ?? 1), $this->request->files['attachments']);
        }
        return $this->redirect('/documents/' . $doc['id'], l('notice_successful_create'));
    }
}
