<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Attachment;

final class WikiController extends Controller
{
    private function ensureWiki(int $projectId): array
    {
        $wiki = Database::fetchOne('SELECT * FROM wikis WHERE project_id = ?', [$projectId]);
        if (!$wiki) {
            $id = Database::insert('wikis', ['project_id' => $projectId, 'start_page' => 'Wiki', 'status' => 1]);
            $wiki = Database::fetchOne('SELECT * FROM wikis WHERE id = ?', [$id]);
        }
        return $wiki;
    }

    private function normalizeTitle(string $title): string
    {
        $title = trim(str_replace(' ', '_', $title));
        return $title !== '' ? $title : 'Wiki';
    }

    public function show(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_wiki_pages')) return $resp;
        $this->currentMenuItem = 'wiki';

        $wiki = $this->ensureWiki((int)$this->project['id']);
        $title = $this->normalizeTitle((string)($this->request->param('title') ?? $wiki['start_page']));
        $versionParam = $this->request->param('version');

        $page = Database::fetchOne('SELECT * FROM wiki_pages WHERE wiki_id = ? AND title = ?', [$wiki['id'], $title]);
        if (!$page) {
            if (can('edit_wiki_pages', $this->project)) {
                return $this->render('wiki/edit', [
                    'pageTitle' => $title,
                    'wiki' => $wiki,
                    'page' => null,
                    'title' => $title,
                    'contentText' => "# {$title}\n\n",
                    'comments' => '',
                ]);
            }
            return $this->renderError(404, l('notice_file_not_found'));
        }

        $content = Database::fetchOne(
            'SELECT wc.*, u.login, u.firstname, u.lastname FROM wiki_contents wc
             LEFT JOIN users u ON u.id = wc.author_id WHERE wc.page_id = ?',
            [$page['id']]
        );
        $viewingVersion = null;
        if ($versionParam !== null) {
            $ver = Database::fetchOne(
                'SELECT wv.*, u.login, u.firstname, u.lastname FROM wiki_content_versions wv
                 LEFT JOIN users u ON u.id = wv.author_id WHERE wv.page_id = ? AND wv.version = ?',
                [$page['id'], (int)$versionParam]
            );
            if ($ver) {
                $viewingVersion = (int)$ver['version'];
                $content['text'] = $ver['data'];
                $content['updated_on'] = $ver['updated_on'];
                $content['version'] = $ver['version'];
                $content['login'] = $ver['login'];
                $content['firstname'] = $ver['firstname'];
                $content['lastname'] = $ver['lastname'];
            }
        }

        $attachments = Attachment::forContainer('WikiPage', (int)$page['id']);
        $pages = Database::fetchAll('SELECT title FROM wiki_pages WHERE wiki_id = ? ORDER BY title ASC', [$wiki['id']]);

        return $this->render('wiki/show', [
            'pageTitle' => $page['title'],
            'wiki' => $wiki,
            'page' => $page,
            'content' => $content,
            'viewingVersion' => $viewingVersion,
            'attachments' => $attachments,
            'pages' => $pages,
        ]);
    }

    public function edit(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('edit_wiki_pages')) return $resp;
        $this->currentMenuItem = 'wiki';

        $wiki = $this->ensureWiki((int)$this->project['id']);
        $title = $this->normalizeTitle((string)$this->request->param('title'));
        $page = Database::fetchOne('SELECT * FROM wiki_pages WHERE wiki_id = ? AND title = ?', [$wiki['id'], $title]);
        if ($page && (int)$page['protected'] === 1 && !can('protect_wiki_pages', $this->project)) {
            return $this->renderError(403, l('notice_not_authorized'));
        }
        $content = $page ? Database::fetchOne('SELECT * FROM wiki_contents WHERE page_id = ?', [$page['id']]) : null;

        return $this->render('wiki/edit', [
            'pageTitle' => $title,
            'wiki' => $wiki,
            'page' => $page,
            'title' => $title,
            'contentText' => $content ? (string)$content['text'] : "# {$title}\n\n",
            'comments' => '',
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('edit_wiki_pages')) return $resp;

        $wiki = $this->ensureWiki((int)$this->project['id']);
        $title = $this->normalizeTitle((string)$this->request->param('title'));
        $text = (string)$this->request->post('text', '');
        $comments = trim((string)$this->request->post('comments', ''));
        $now = gmdate('Y-m-d H:i:s');
        $authorId = (int)(Auth::id() ?? 1);

        $page = Database::fetchOne('SELECT * FROM wiki_pages WHERE wiki_id = ? AND title = ?', [$wiki['id'], $title]);
        if ($page && (int)$page['protected'] === 1 && !can('protect_wiki_pages', $this->project)) {
            return $this->renderError(403, l('notice_not_authorized'));
        }

        if (!$page) {
            $pageId = Database::insert('wiki_pages', [
                'wiki_id' => (int)$wiki['id'],
                'title' => $title,
                'created_on' => $now,
                'protected' => 0,
            ]);
            $contentId = Database::insert('wiki_contents', [
                'page_id' => $pageId,
                'author_id' => $authorId,
                'text' => $text,
                'comments' => $comments,
                'updated_on' => $now,
                'version' => 1,
            ]);
            $version = 1;
        } else {
            $pageId = (int)$page['id'];
            $content = Database::fetchOne('SELECT * FROM wiki_contents WHERE page_id = ?', [$pageId]);
            if (!$content) {
                $contentId = Database::insert('wiki_contents', [
                    'page_id' => $pageId,
                    'author_id' => $authorId,
                    'text' => $text,
                    'comments' => $comments,
                    'updated_on' => $now,
                    'version' => 1,
                ]);
                $version = 1;
            } else {
                $contentId = (int)$content['id'];
                $version = ((int)$content['version']) + 1;
                Database::update('wiki_contents', [
                    'author_id' => $authorId,
                    'text' => $text,
                    'comments' => $comments,
                    'updated_on' => $now,
                    'version' => $version,
                ], 'id = ?', [$contentId]);
            }
        }

        Database::insert('wiki_content_versions', [
            'wiki_content_id' => $contentId,
            'page_id' => $pageId,
            'author_id' => $authorId,
            'data' => $text,
            'comments' => $comments,
            'updated_on' => $now,
            'version' => $version,
        ]);

        if (!empty($this->request->files['attachments'])) {
            Attachment::saveUploadedFiles('WikiPage', $pageId, $authorId, $this->request->files['attachments']);
        }

        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/wiki/' . rawurlencode($title), l('notice_successful_update'));
    }

    public function createRedirect(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('edit_wiki_pages')) return $resp;
        $title = $this->normalizeTitle((string)$this->request->post('title', 'NewPage'));
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/wiki/' . rawurlencode($title) . '/edit');
    }

    public function index(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_wiki_pages')) return $resp;
        $this->currentMenuItem = 'wiki';

        $wiki = $this->ensureWiki((int)$this->project['id']);
        $pages = Database::fetchAll(
            'SELECT wp.*, wc.updated_on, wc.version FROM wiki_pages wp
             LEFT JOIN wiki_contents wc ON wc.page_id = wp.id
             WHERE wp.wiki_id = ? ORDER BY wp.title ASC',
            [$wiki['id']]
        );
        return $this->render('wiki/index', [
            'pageTitle' => l('label_index_by_title'),
            'wiki' => $wiki,
            'pages' => $pages,
            'byDate' => false,
        ]);
    }

    public function dateIndex(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_wiki_pages')) return $resp;
        $this->currentMenuItem = 'wiki';

        $wiki = $this->ensureWiki((int)$this->project['id']);
        $pages = Database::fetchAll(
            'SELECT wp.*, wc.updated_on, wc.version FROM wiki_pages wp
             LEFT JOIN wiki_contents wc ON wc.page_id = wp.id
             WHERE wp.wiki_id = ? ORDER BY wc.updated_on DESC',
            [$wiki['id']]
        );
        return $this->render('wiki/index', [
            'pageTitle' => l('label_index_by_date'),
            'wiki' => $wiki,
            'pages' => $pages,
            'byDate' => true,
        ]);
    }

    public function history(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_wiki_edits')) return $resp;
        $this->currentMenuItem = 'wiki';

        $wiki = $this->ensureWiki((int)$this->project['id']);
        $title = $this->normalizeTitle((string)$this->request->param('title'));
        $page = Database::fetchOne('SELECT * FROM wiki_pages WHERE wiki_id = ? AND title = ?', [$wiki['id'], $title]);
        if (!$page) return $this->renderError(404, l('notice_file_not_found'));

        $versions = Database::fetchAll(
            'SELECT wv.*, u.login, u.firstname, u.lastname FROM wiki_content_versions wv
             LEFT JOIN users u ON u.id = wv.author_id
             WHERE wv.page_id = ? ORDER BY wv.version DESC',
            [$page['id']]
        );

        return $this->render('wiki/history', [
            'pageTitle' => "{$page['title']} - " . l('label_history'),
            'page' => $page,
            'versions' => $versions,
        ]);
    }

    public function diff(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_wiki_edits')) return $resp;
        $this->currentMenuItem = 'wiki';

        $wiki = $this->ensureWiki((int)$this->project['id']);
        $title = $this->normalizeTitle((string)$this->request->param('title'));
        $page = Database::fetchOne('SELECT * FROM wiki_pages WHERE wiki_id = ? AND title = ?', [$wiki['id'], $title]);
        if (!$page) return $this->renderError(404, l('notice_file_not_found'));

        $vFrom = (int)$this->request->get('version_from', 1);
        $vTo = (int)$this->request->get('version', 2);
        $fromRow = Database::fetchOne('SELECT * FROM wiki_content_versions WHERE page_id = ? AND version = ?', [$page['id'], $vFrom]);
        $toRow = Database::fetchOne('SELECT * FROM wiki_content_versions WHERE page_id = ? AND version = ?', [$page['id'], $vTo]);

        $fromLines = explode("\n", str_replace("\r\n", "\n", (string)($fromRow['data'] ?? '')));
        $toLines = explode("\n", str_replace("\r\n", "\n", (string)($toRow['data'] ?? '')));

        return $this->render('wiki/diff', [
            'pageTitle' => "{$page['title']} - Diff",
            'page' => $page,
            'vFrom' => $vFrom,
            'vTo' => $vTo,
            'fromLines' => $fromLines,
            'toLines' => $toLines,
        ]);
    }

    public function rename(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('rename_wiki_pages')) return $resp;
        $this->currentMenuItem = 'wiki';

        $wiki = $this->ensureWiki((int)$this->project['id']);
        $title = $this->normalizeTitle((string)$this->request->param('title'));
        $page = Database::fetchOne('SELECT * FROM wiki_pages WHERE wiki_id = ? AND title = ?', [$wiki['id'], $title]);
        if (!$page) return $this->renderError(404, l('notice_file_not_found'));

        if ($this->request->isPost()) {
            $newTitle = $this->normalizeTitle((string)$this->request->post('new_title', $title));
            if ($newTitle !== $title && !Database::fetchOne('SELECT id FROM wiki_pages WHERE wiki_id = ? AND title = ?', [$wiki['id'], $newTitle])) {
                Database::update('wiki_pages', ['title' => $newTitle], 'id = ?', [$page['id']]);
                if ($wiki['start_page'] === $title) {
                    Database::update('wikis', ['start_page' => $newTitle], 'id = ?', [$wiki['id']]);
                }
                return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/wiki/' . rawurlencode($newTitle), l('notice_successful_update'));
            }
        }

        return $this->render('wiki/rename', [
            'pageTitle' => l('button_rename') . ': ' . $page['title'],
            'page' => $page,
        ]);
    }

    public function protect(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('protect_wiki_pages')) return $resp;
        $wiki = $this->ensureWiki((int)$this->project['id']);
        $title = $this->normalizeTitle((string)$this->request->param('title'));
        $page = Database::fetchOne('SELECT * FROM wiki_pages WHERE wiki_id = ? AND title = ?', [$wiki['id'], $title]);
        if ($page) {
            $newVal = (int)$page['protected'] === 1 ? 0 : 1;
            Database::update('wiki_pages', ['protected' => $newVal], 'id = ?', [$page['id']]);
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/wiki/' . rawurlencode($title));
    }

    public function destroy(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('delete_wiki_pages')) return $resp;
        $wiki = $this->ensureWiki((int)$this->project['id']);
        $title = $this->normalizeTitle((string)$this->request->param('title'));
        Database::delete('wiki_pages', 'wiki_id = ? AND title = ?', [$wiki['id'], $title]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/wiki/index', l('notice_successful_delete'));
    }

    public function addAttachment(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('edit_wiki_pages')) return $resp;
        $wiki = $this->ensureWiki((int)$this->project['id']);
        $title = $this->normalizeTitle((string)$this->request->param('title'));
        $page = Database::fetchOne('SELECT * FROM wiki_pages WHERE wiki_id = ? AND title = ?', [$wiki['id'], $title]);
        if ($page && !empty($this->request->files['attachments'])) {
            Attachment::saveUploadedFiles('WikiPage', (int)$page['id'], (int)(Auth::id() ?? 1), $this->request->files['attachments']);
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/wiki/' . rawurlencode($title));
    }
}
