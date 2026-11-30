<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\Project;

final class BoardsController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_messages')) return $resp;
        $this->currentMenuItem = 'boards';

        $boards = Database::fetchAll('SELECT * FROM boards WHERE project_id = ? ORDER BY position ASC, id ASC', [$this->project['id']]);
        if (count($boards) === 1) {
            return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/boards/' . $boards[0]['id']);
        }
        return $this->render('boards/index', [
            'pageTitle' => l('label_board_plural'),
            'boards' => $boards,
        ]);
    }

    public function newBoard(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('manage_boards')) return $resp;
        $this->currentMenuItem = 'boards';
        return $this->render('boards/new', [
            'pageTitle' => l('label_board_new'),
            'errors' => [],
        ]);
    }

    public function createBoard(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('manage_boards')) return $resp;
        $name = trim((string)$this->request->post('name', ''));
        if ($name === '') {
            return $this->render('boards/new', [
                'pageTitle' => l('label_board_new'),
                'errors' => [l('field_name') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }
        Database::insert('boards', [
            'project_id' => (int)$this->project['id'],
            'name' => $name,
            'description' => trim((string)$this->request->post('description', '')),
            'position' => ((int)Database::fetchValue('SELECT COALESCE(MAX(position), 0) FROM boards WHERE project_id = ?', [$this->project['id']])) + 1,
        ]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/boards', l('notice_successful_create'));
    }

    public function destroyBoard(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('manage_boards')) return $resp;
        Database::delete('boards', 'id = ? AND project_id = ?', [(int)$this->request->param('id'), $this->project['id']]);
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/settings/boards', l('notice_successful_delete'));
    }

    public function showBoard(): Response
    {
        if ($resp = $this->findProject('project_id')) return $resp;
        if ($resp = $this->requirePermission('view_messages')) return $resp;
        $this->currentMenuItem = 'boards';

        $board = Database::fetchOne('SELECT * FROM boards WHERE id = ? AND project_id = ?', [(int)$this->request->param('id'), $this->project['id']]);
        if (!$board) return $this->renderError(404, l('notice_file_not_found'));

        $topics = Database::fetchAll(
            'SELECT m.*, u.login, u.firstname, u.lastname FROM messages m
             INNER JOIN users u ON u.id = m.author_id
             WHERE m.board_id = ? AND m.parent_id IS NULL
             ORDER BY m.sticky DESC, m.updated_on DESC',
            [$board['id']]
        );
        return $this->render('boards/show', [
            'pageTitle' => $board['name'],
            'board' => $board,
            'topics' => $topics,
        ]);
    }

    public function newTopic(): Response
    {
        $board = Database::fetchOne('SELECT * FROM boards WHERE id = ?', [(int)$this->request->param('board_id')]);
        if (!$board) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$board['project_id']);
        if ($resp = $this->requirePermission('add_messages')) return $resp;
        $this->currentMenuItem = 'boards';

        $errors = [];
        if ($this->request->isPost()) {
            $subject = trim((string)$this->request->post('subject', ''));
            $content = (string)$this->request->post('content', '');
            if ($subject === '') {
                $errors[] = l('field_subject') . ' ' . l('activerecord_error_blank');
            } else {
                $now = gmdate('Y-m-d H:i:s');
                $id = Database::insert('messages', [
                    'board_id' => (int)$board['id'],
                    'parent_id' => null,
                    'subject' => $subject,
                    'content' => $content,
                    'author_id' => (int)(Auth::id() ?? 1),
                    'replies_count' => 0,
                    'created_on' => $now,
                    'updated_on' => $now,
                    'locked' => !empty($this->request->post('locked')) ? 1 : 0,
                    'sticky' => !empty($this->request->post('sticky')) ? 1 : 0,
                ]);
                $this->refreshBoardCounters((int)$board['id']);
                return $this->redirect('/boards/' . $board['id'] . '/topics/' . $id, l('notice_successful_create'));
            }
        }
        return $this->render('messages/new', [
            'pageTitle' => l('label_message_new'),
            'board' => $board,
            'errors' => $errors,
        ]);
    }

    public function showTopic(): Response
    {
        $board = Database::fetchOne('SELECT * FROM boards WHERE id = ?', [(int)$this->request->param('board_id')]);
        if (!$board) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$board['project_id']);
        if ($resp = $this->requirePermission('view_messages')) return $resp;
        $this->currentMenuItem = 'boards';

        $topic = Database::fetchOne(
            'SELECT m.*, u.login, u.firstname, u.lastname FROM messages m
             INNER JOIN users u ON u.id = m.author_id WHERE m.id = ? AND m.board_id = ?',
            [(int)$this->request->param('id'), $board['id']]
        );
        if (!$topic) return $this->renderError(404, l('notice_file_not_found'));

        $replies = Database::fetchAll(
            'SELECT m.*, u.login, u.firstname, u.lastname FROM messages m
             INNER JOIN users u ON u.id = m.author_id WHERE m.parent_id = ? ORDER BY m.created_on ASC',
            [$topic['id']]
        );

        return $this->render('messages/show', [
            'pageTitle' => $topic['subject'],
            'board' => $board,
            'topic' => $topic,
            'replies' => $replies,
        ]);
    }

    public function reply(): Response
    {
        $board = Database::fetchOne('SELECT * FROM boards WHERE id = ?', [(int)$this->request->param('board_id')]);
        if (!$board) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$board['project_id']);
        if ($resp = $this->requirePermission('add_messages')) return $resp;

        $topic = Database::fetchOne('SELECT * FROM messages WHERE id = ? AND board_id = ?', [(int)$this->request->param('id'), $board['id']]);
        if (!$topic || (int)$topic['locked'] === 1) return $this->renderError(403, l('notice_not_authorized'));

        $content = trim((string)$this->request->post('content', ''));
        if ($content !== '') {
            $now = gmdate('Y-m-d H:i:s');
            $replyId = Database::insert('messages', [
                'board_id' => (int)$board['id'],
                'parent_id' => (int)$topic['id'],
                'subject' => trim((string)$this->request->post('subject', 'RE: ' . $topic['subject'])),
                'content' => $content,
                'author_id' => (int)(Auth::id() ?? 1),
                'created_on' => $now,
                'updated_on' => $now,
            ]);
            Database::update('messages', [
                'replies_count' => ((int)$topic['replies_count']) + 1,
                'last_reply_id' => $replyId,
                'updated_on' => $now,
            ], 'id = ?', [$topic['id']]);
            $this->refreshBoardCounters((int)$board['id']);
        }
        return $this->redirect('/boards/' . $board['id'] . '/topics/' . $topic['id']);
    }

    public function editMessage(): Response
    {
        $board = Database::fetchOne('SELECT * FROM boards WHERE id = ?', [(int)$this->request->param('board_id')]);
        if (!$board) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$board['project_id']);
        $msg = Database::fetchOne('SELECT * FROM messages WHERE id = ? AND board_id = ?', [(int)$this->request->param('id'), $board['id']]);
        if (!$msg) return $this->renderError(404, l('notice_file_not_found'));
        if (!can('edit_messages', $this->project) && (int)$msg['author_id'] !== Auth::id()) {
            return $this->renderError(403, l('notice_not_authorized'));
        }
        if ($this->request->isPost()) {
            Database::update('messages', [
                'subject' => trim((string)$this->request->post('subject', $msg['subject'])),
                'content' => (string)$this->request->post('content', ''),
                'updated_on' => gmdate('Y-m-d H:i:s'),
            ], 'id = ?', [$msg['id']]);
            $topicId = $msg['parent_id'] ?: $msg['id'];
            return $this->redirect('/boards/' . $board['id'] . '/topics/' . $topicId, l('notice_successful_update'));
        }
        return $this->render('messages/edit', [
            'pageTitle' => $msg['subject'],
            'board' => $board,
            'message' => $msg,
        ]);
    }

    public function destroyMessage(): Response
    {
        $board = Database::fetchOne('SELECT * FROM boards WHERE id = ?', [(int)$this->request->param('board_id')]);
        if (!$board) return $this->renderError(404, l('notice_file_not_found'));
        $this->project = Project::find((int)$board['project_id']);
        $msg = Database::fetchOne('SELECT * FROM messages WHERE id = ? AND board_id = ?', [(int)$this->request->param('id'), $board['id']]);
        if (!$msg) return $this->renderError(404, l('notice_file_not_found'));
        if (!can('delete_messages', $this->project) && (int)$msg['author_id'] !== Auth::id()) {
            return $this->renderError(403, l('notice_not_authorized'));
        }
        $parentId = $msg['parent_id'];
        Database::delete('messages', 'id = ?', [$msg['id']]);
        $this->refreshBoardCounters((int)$board['id']);
        if ($parentId) {
            $cnt = (int)Database::fetchValue('SELECT COUNT(*) FROM messages WHERE parent_id = ?', [$parentId]);
            Database::update('messages', ['replies_count' => $cnt], 'id = ?', [$parentId]);
            return $this->redirect('/boards/' . $board['id'] . '/topics/' . $parentId, l('notice_successful_delete'));
        }
        return $this->redirect('/projects/' . rawurlencode($this->project['identifier']) . '/boards/' . $board['id'], l('notice_successful_delete'));
    }

    private function refreshBoardCounters(int $boardId): void
    {
        $topics = (int)Database::fetchValue('SELECT COUNT(*) FROM messages WHERE board_id = ? AND parent_id IS NULL', [$boardId]);
        $messages = (int)Database::fetchValue('SELECT COUNT(*) FROM messages WHERE board_id = ?', [$boardId]);
        $lastId = Database::fetchValue('SELECT id FROM messages WHERE board_id = ? ORDER BY id DESC LIMIT 1', [$boardId]);
        Database::update('boards', [
            'topics_count' => $topics,
            'messages_count' => $messages,
            'last_message_id' => $lastId ? (int)$lastId : null,
        ], 'id = ?', [$boardId]);
    }
}
