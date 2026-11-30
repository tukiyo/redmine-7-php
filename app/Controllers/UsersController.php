<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Auth;
use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\User;

final class UsersController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $status = (string)$this->request->get('status', '1');
        $q = (string)$this->request->get('name', '');
        $users = User::all($status, $q);

        if ($this->request->isJson()) {
            return Response::json([
                'users' => array_map(fn($u) => [
                    'id' => (int)$u['id'],
                    'login' => $u['login'],
                    'firstname' => $u['firstname'],
                    'lastname' => $u['lastname'],
                    'mail' => $u['mail'],
                    'admin' => (bool)$u['admin'],
                    'status' => (int)$u['status'],
                    'created_on' => $u['created_on'],
                ], $users),
                'total_count' => count($users),
            ]);
        }

        return $this->render('users/index', [
            'pageTitle' => l('label_user_plural'),
            'users' => $users,
            'statusFilter' => $status,
            'searchQuery' => $q,
        ]);
    }

    public function show(): Response
    {
        $user = User::find((int)$this->request->param('id'));
        if (!$user || $user['type'] !== 'User') {
            return $this->renderError(404, l('notice_file_not_found'));
        }
        $memberships = User::memberships((int)$user['id']);
        $reportedCount = (int)Database::fetchValue('SELECT COUNT(*) FROM issues WHERE author_id = ?', [$user['id']]);
        $assignedCount = (int)Database::fetchValue('SELECT COUNT(*) FROM issues WHERE assigned_to_id = ?', [$user['id']]);
        $recentIssues = Database::fetchAll(
            'SELECT i.*, p.name AS project_name, t.name AS tracker_name, s.name AS status_name
             FROM issues i INNER JOIN projects p ON p.id = i.project_id
             INNER JOIN trackers t ON t.id = i.tracker_id
             INNER JOIN issue_statuses s ON s.id = i.status_id
             WHERE i.author_id = ? OR i.assigned_to_id = ?
             ORDER BY i.updated_on DESC LIMIT 10',
            [$user['id'], $user['id']]
        );
        return $this->render('users/show', [
            'pageTitle' => user_full_name($user),
            'user' => $user,
            'memberships' => $memberships,
            'reportedCount' => $reportedCount,
            'assignedCount' => $assignedCount,
            'recentIssues' => $recentIssues,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        return $this->render('users/form', [
            'pageTitle' => l('label_user_new'),
            'user' => null,
            'data' => ['login' => '', 'firstname' => '', 'lastname' => '', 'mail' => '', 'language' => 'ja', 'admin' => 0, 'status' => 1],
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $input = $this->request->isJson() ? (array)($this->request->post('user') ?? $this->request->body) : $this->request->body;
        $login = trim((string)($input['login'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $errors = [];

        if ($login === '') $errors[] = l('field_login') . ' ' . l('activerecord_error_blank');
        elseif (User::findByLogin($login)) $errors[] = l('field_login') . ' ' . l('activerecord_error_taken');
        if (trim((string)($input['firstname'] ?? '')) === '') $errors[] = l('field_firstname') . ' ' . l('activerecord_error_blank');
        if (trim((string)($input['lastname'] ?? '')) === '') $errors[] = l('field_lastname') . ' ' . l('activerecord_error_blank');
        if (strlen($password) < 4) $errors[] = l('field_password') . ' (4+)';

        if (!empty($errors)) {
            if ($this->request->isJson()) return Response::json(['errors' => $errors], 422);
            return $this->render('users/form', [
                'pageTitle' => l('label_user_new'),
                'user' => null,
                'data' => $input,
                'errors' => $errors,
            ], 'layouts/base', 422);
        }

        $id = User::create($input);
        if ($this->request->isJson()) {
            return Response::json(['user' => User::find($id)], 201);
        }
        return $this->redirect('/users/' . $id . '/edit', l('notice_successful_create'));
    }

    public function edit(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $user = User::find((int)$this->request->param('id'));
        if (!$user) return $this->renderError(404, l('notice_file_not_found'));
        return $this->render('users/form', [
            'pageTitle' => user_full_name($user),
            'user' => $user,
            'data' => $user,
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $user = User::find((int)$this->request->param('id'));
        if (!$user) return $this->renderError(404, l('notice_file_not_found'));
        $input = $this->request->body;
        User::update((int)$user['id'], [
            'login' => $input['login'] ?? $user['login'],
            'firstname' => $input['firstname'] ?? $user['firstname'],
            'lastname' => $input['lastname'] ?? $user['lastname'],
            'mail' => $input['mail'] ?? $user['mail'],
            'language' => $input['language'] ?? $user['language'],
            'admin' => !empty($input['admin']),
            'status' => (int)($input['status'] ?? $user['status']),
            'password' => (string)($input['password'] ?? ''),
        ]);
        return $this->redirect('/users', l('notice_successful_update'));
    }

    public function toggleLock(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $user = User::find((int)$this->request->param('id'));
        if ($user && (int)$user['id'] !== Auth::id()) {
            $newStatus = (int)$user['status'] === User::STATUS_LOCKED ? User::STATUS_ACTIVE : User::STATUS_LOCKED;
            User::update((int)$user['id'], ['status' => $newStatus]);
        }
        return $this->redirect('/users', l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $id = (int)$this->request->param('id');
        if ($id !== Auth::id()) {
            Database::delete('users', "id = ? AND type = 'User'", [$id]);
        }
        return $this->redirect('/users', l('notice_successful_delete'));
    }
}
