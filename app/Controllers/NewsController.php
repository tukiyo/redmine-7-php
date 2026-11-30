<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Project;

final class NewsController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->findOptionalProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_news')) return $resp;
        $this->currentMenuItem = 'news';

        if ($this->project) {
            $news = Database::fetchAll(
                'SELECT n.*, p.name AS project_name, p.identifier AS project_identifier,
                        u.login, u.firstname, u.lastname
                 FROM news n
                 INNER JOIN projects p ON p.id = n.project_id
                 INNER JOIN users u ON u.id = n.author_id
                 WHERE n.project_id = ? ORDER BY n.created_on DESC',
                [$this->project['id']]
            );
        } else {
            $ids = Project::visibleProjectIds(Auth::user());
            if (empty($ids)) {
                $news = [];
            } else {
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $news = Database::fetchAll(
                    "SELECT n.*, p.name AS project_name, p.identifier AS project_identifier,
                            u.login, u.firstname, u.lastname
                     FROM news n
                     INNER JOIN projects p ON p.id = n.project_id
                     INNER JOIN users u ON u.id = n.author_id
                     WHERE n.project_id IN ({$ph}) ORDER BY n.created_on DESC LIMIT 50",
                    $ids
                );
            }
        }

        return $this->render('news/index', [
            'pageTitle' => l('label_news_plural'),
            'newsList' => $news,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('manage_news')) return $resp;
        $this->currentMenuItem = 'news';
        return $this->render('news/form', [
            'pageTitle' => l('label_news_new'),
            'item' => null,
            'data' => ['title' => '', 'summary' => '', 'description' => ''],
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('manage_news')) return $resp;
        $title = trim((string)$this->request->post('title', ''));
        if ($title === '') {
            return $this->render('news/form', [
                'pageTitle' => l('label_news_new'),
                'item' => null,
                'data' => $this->request->body,
                'errors' => [l('field_title') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }
        $id = Database::insert('news', [
            'project_id' => (int)$this->project['id'],
            'title' => $title,
            'summary' => trim((string)$this->request->post('summary', '')),
            'description' => (string)$this->request->post('description', ''),
            'author_id' => (int)(Auth::id() ?? 1),
            'created_on' => gmdate('Y-m-d H:i:s'),
            'comments_count' => 0,
        ]);
        return $this->redirect('/news/' . $id, l('notice_successful_create'));
    }

    public function show(): Response
    {
        $item = Database::fetchOne(
            'SELECT n.*, u.login, u.firstname, u.lastname FROM news n
             INNER JOIN users u ON u.id = n.author_id WHERE n.id = ?',
            [(int)$this->request->param('id')]
        );
        if (!$item) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$item['project_id']);
        if ($resp = $this->requirePermission('view_news')) return $resp;
        $this->currentMenuItem = 'news';

        $comments = Database::fetchAll(
            "SELECT c.*, u.login, u.firstname, u.lastname FROM comments c
             INNER JOIN users u ON u.id = c.author_id
             WHERE c.commented_type = 'News' AND c.commented_id = ? ORDER BY c.created_on ASC",
            [$item['id']]
        );
        return $this->render('news/show', [
            'pageTitle' => $item['title'],
            'item' => $item,
            'comments' => $comments,
        ]);
    }

    public function edit(): Response
    {
        $item = Database::fetchOne('SELECT * FROM news WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$item) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$item['project_id']);
        if ($resp = $this->requirePermission('manage_news')) return $resp;
        $this->currentMenuItem = 'news';
        return $this->render('news/form', [
            'pageTitle' => $item['title'],
            'item' => $item,
            'data' => $item,
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        $item = Database::fetchOne('SELECT * FROM news WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$item) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$item['project_id']);
        if ($resp = $this->requirePermission('manage_news')) return $resp;

        Database::update('news', [
            'title' => trim((string)$this->request->post('title', $item['title'])),
            'summary' => trim((string)$this->request->post('summary', '')),
            'description' => (string)$this->request->post('description', ''),
        ], 'id = ?', [$item['id']]);
        return $this->redirect('/news/' . $item['id'], l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        $item = Database::fetchOne('SELECT * FROM news WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$item) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$item['project_id']);
        if ($resp = $this->requirePermission('manage_news')) return $resp;
        Database::delete('news', 'id = ?', [$item['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/news', l('notice_successful_delete'));
    }

    public function addComment(): Response
    {
        $item = Database::fetchOne('SELECT * FROM news WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$item) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$item['project_id']);
        if ($resp = $this->requirePermission('comment_news')) return $resp;

        $content = trim((string)$this->request->post('content', ''));
        if ($content !== '') {
            $now = gmdate('Y-m-d H:i:s');
            Database::insert('comments', [
                'commented_type' => 'News',
                'commented_id' => (int)$item['id'],
                'author_id' => (int)(Auth::id() ?? 1),
                'content' => $content,
                'created_on' => $now,
                'updated_on' => $now,
            ]);
            Database::update('news', ['comments_count' => ((int)$item['comments_count']) + 1], 'id = ?', [$item['id']]);
        }
        return $this->redirect('/news/' . $item['id']);
    }

    public function deleteComment(): Response
    {
        $item = Database::fetchOne('SELECT * FROM news WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$item) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$item['project_id']);
        if ($resp = $this->requirePermission('manage_news')) return $resp;
        $cid = (int)$this->request->param('comment_id');
        Database::delete('comments', "id = ? AND commented_type = 'News' AND commented_id = ?", [$cid, $item['id']]);
        $cnt = (int)Database::fetchValue("SELECT COUNT(*) FROM comments WHERE commented_type = 'News' AND commented_id = ?", [$item['id']]);
        Database::update('news', ['comments_count' => $cnt], 'id = ?', [$item['id']]);
        return $this->redirect('/news/' . $item['id'], l('notice_successful_delete'));
    }
}
