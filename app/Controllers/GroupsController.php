<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Response;
use Redmine\Models\User;

final class GroupsController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $groups = Database::fetchAll(
            "SELECT g.*, (SELECT COUNT(*) FROM groups_users gu WHERE gu.group_id = g.id) AS users_count
             FROM users g WHERE g.type = 'Group' ORDER BY g.lastname ASC"
        );
        return $this->render('groups/index', [
            'pageTitle' => l('label_group_plural'),
            'groups' => $groups,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        return $this->render('groups/form', [
            'pageTitle' => l('label_group_new'),
            'group' => null,
            'groupUsers' => [],
            'allUsers' => [],
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $name = trim((string)$this->request->post('lastname', ''));
        if ($name === '') {
            return $this->render('groups/form', [
                'pageTitle' => l('label_group_new'),
                'group' => null,
                'groupUsers' => [],
                'allUsers' => [],
                'errors' => [l('field_name') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }
        $now = gmdate('Y-m-d H:i:s');
        $id = Database::insert('users', [
            'login' => '',
            'hashed_password' => '',
            'firstname' => '',
            'lastname' => $name,
            'admin' => 0,
            'status' => 1,
            'created_on' => $now,
            'updated_on' => $now,
            'type' => 'Group',
        ]);
        return $this->redirect('/groups/' . $id . '/edit', l('notice_successful_create'));
    }

    public function edit(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $group = Database::fetchOne("SELECT * FROM users WHERE id = ? AND type = 'Group'", [(int)$this->request->param('id')]);
        if (!$group) return $this->renderError(404, l('notice_file_not_found'));
        $groupUsers = Database::fetchAll(
            'SELECT u.* FROM users u INNER JOIN groups_users gu ON gu.user_id = u.id WHERE gu.group_id = ? ORDER BY u.lastname ASC',
            [$group['id']]
        );
        return $this->render('groups/form', [
            'pageTitle' => $group['lastname'],
            'group' => $group,
            'groupUsers' => $groupUsers,
            'allUsers' => User::allActive(),
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $id = (int)$this->request->param('id');
        $name = trim((string)$this->request->post('lastname', ''));
        if ($name !== '') {
            Database::update('users', ['lastname' => $name, 'updated_on' => gmdate('Y-m-d H:i:s')], "id = ? AND type = 'Group'", [$id]);
        }
        return $this->redirect('/groups/' . $id . '/edit', l('notice_successful_update'));
    }

    public function addUsers(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $gid = (int)$this->request->param('id');
        foreach ((array)$this->request->post('user_ids', []) as $uid) {
            $uid = (int)$uid;
            if ($uid > 0 && !Database::fetchOne('SELECT 1 FROM groups_users WHERE group_id = ? AND user_id = ?', [$gid, $uid])) {
                Database::insert('groups_users', ['group_id' => $gid, 'user_id' => $uid]);
            }
        }
        return $this->redirect('/groups/' . $gid . '/edit', l('notice_successful_update'));
    }

    public function removeUser(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $gid = (int)$this->request->param('id');
        $uid = (int)$this->request->param('user_id');
        Database::delete('groups_users', 'group_id = ? AND user_id = ?', [$gid, $uid]);
        return $this->redirect('/groups/' . $gid . '/edit', l('notice_successful_delete'));
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        Database::delete('users', "id = ? AND type = 'Group'", [(int)$this->request->param('id')]);
        return $this->redirect('/groups', l('notice_successful_delete'));
    }
}
