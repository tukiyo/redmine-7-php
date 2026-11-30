<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Project;

final class WebhooksController extends Controller
{
    public const EVENTS = ['issue.created', 'issue.updated', 'issue.deleted', 'wiki.updated', 'news.created'];

    public function index(): Response
    {
        if ($resp = $this->requireLogin()) return $resp;
        $sql = Auth::isAdmin()
            ? 'SELECT w.*, u.login FROM webhooks w INNER JOIN users u ON u.id = w.user_id ORDER BY w.id DESC'
            : 'SELECT w.*, u.login FROM webhooks w INNER JOIN users u ON u.id = w.user_id WHERE w.user_id = ? ORDER BY w.id DESC';
        $webhooks = Auth::isAdmin() ? Database::fetchAll($sql) : Database::fetchAll($sql, [Auth::id()]);
        return $this->render('webhooks/index', [
            'pageTitle' => l('label_webhook_plural'),
            'webhooks' => $webhooks,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->requireLogin()) return $resp;
        return $this->render('webhooks/form', [
            'pageTitle' => l('label_webhook_new'),
            'webhook' => null,
            'data' => ['url' => '', 'secret' => '', 'events' => ['issue.created', 'issue.updated'], 'project_ids' => [], 'active' => 1],
            'projects' => Project::visibleForUser(Auth::user()),
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->requireLogin()) return $resp;
        $url = trim((string)$this->request->post('url', ''));
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return $this->render('webhooks/form', [
                'pageTitle' => l('label_webhook_new'),
                'webhook' => null,
                'data' => $this->request->body,
                'projects' => Project::visibleForUser(Auth::user()),
                'errors' => ['URL ' . l('activerecord_error_invalid')],
            ], 'layouts/base', 422);
        }
        $now = gmdate('Y-m-d H:i:s');
        Database::insert('webhooks', [
            'user_id' => (int)Auth::id(),
            'url' => $url,
            'secret' => trim((string)$this->request->post('secret', '')),
            'events' => json_encode(array_values((array)$this->request->post('events', []))),
            'project_ids' => json_encode(array_values(array_map('intval', (array)$this->request->post('project_ids', [])))),
            'active' => !empty($this->request->post('active')) ? 1 : 0,
            'created_on' => $now,
            'updated_on' => $now,
        ]);
        return $this->redirect('/webhooks', l('notice_successful_create'));
    }

    public function edit(): Response
    {
        if ($resp = $this->requireLogin()) return $resp;
        $wh = Database::fetchOne('SELECT * FROM webhooks WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$wh || (!Auth::isAdmin() && (int)$wh['user_id'] !== Auth::id())) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $wh['events'] = json_decode((string)$wh['events'], true) ?: [];
        $wh['project_ids'] = json_decode((string)$wh['project_ids'], true) ?: [];
        return $this->render('webhooks/form', [
            'pageTitle' => l('label_webhook_plural'),
            'webhook' => $wh,
            'data' => $wh,
            'projects' => Project::visibleForUser(Auth::user()),
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->requireLogin()) return $resp;
        $wh = Database::fetchOne('SELECT * FROM webhooks WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$wh || (!Auth::isAdmin() && (int)$wh['user_id'] !== Auth::id())) {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        Database::update('webhooks', [
            'url' => trim((string)$this->request->post('url', $wh['url'])),
            'secret' => trim((string)$this->request->post('secret', '')),
            'events' => json_encode(array_values((array)$this->request->post('events', []))),
            'project_ids' => json_encode(array_values(array_map('intval', (array)$this->request->post('project_ids', [])))),
            'active' => !empty($this->request->post('active')) ? 1 : 0,
            'updated_on' => gmdate('Y-m-d H:i:s'),
        ], 'id = ?', [$wh['id']]);
        return $this->redirect('/webhooks', l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireLogin()) return $resp;
        $wh = Database::fetchOne('SELECT * FROM webhooks WHERE id = ?', [(int)$this->request->param('id')]);
        if ($wh && (Auth::isAdmin() || (int)$wh['user_id'] === Auth::id())) {
            Database::delete('webhooks', 'id = ?', [$wh['id']]);
        }
        return $this->redirect('/webhooks', l('notice_successful_delete'));
    }
}
