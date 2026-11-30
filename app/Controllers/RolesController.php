<?php
declare(strict_types=1);

namespace Redmine\Controllers;

use Redmine\Core\Controller;
use Redmine\Core\Database;
use Redmine\Core\Permission;
use Redmine\Core\Response;

final class RolesController extends Controller
{
    public function index(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY builtin ASC, position ASC');
        return $this->render('roles/index', [
            'pageTitle' => l('label_role_plural'),
            'roles' => $roles,
        ]);
    }

    public function newForm(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        return $this->render('roles/form', [
            'pageTitle' => l('label_role_new'),
            'role' => null,
            'rolePerms' => [],
            'allPermissions' => Permission::ALL_PERMISSIONS,
            'errors' => [],
        ]);
    }

    public function create(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $name = trim((string)$this->request->post('name', ''));
        if ($name === '') {
            return $this->render('roles/form', [
                'pageTitle' => l('label_role_new'),
                'role' => null,
                'rolePerms' => [],
                'allPermissions' => Permission::ALL_PERMISSIONS,
                'errors' => [l('field_name') . ' ' . l('activerecord_error_blank')],
            ], 'layouts/base', 422);
        }
        $perms = array_values(array_intersect((array)$this->request->post('permissions', []), array_keys(Permission::ALL_PERMISSIONS)));
        $pos = ((int)Database::fetchValue('SELECT COALESCE(MAX(position), 0) FROM roles')) + 1;
        Database::insert('roles', [
            'name' => $name,
            'position' => $pos,
            'assignable' => !empty($this->request->post('assignable')) ? 1 : 0,
            'builtin' => 0,
            'permissions' => json_encode($perms),
            'issues_visibility' => (string)$this->request->post('issues_visibility', 'default'),
        ]);
        return $this->redirect('/roles', l('notice_successful_create'));
    }

    public function edit(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $role = Database::fetchOne('SELECT * FROM roles WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$role) return $this->renderError(404, l('notice_file_not_found'));
        $rolePerms = json_decode((string)($role['permissions'] ?? '[]'), true) ?: [];
        return $this->render('roles/form', [
            'pageTitle' => $role['name'],
            'role' => $role,
            'rolePerms' => $rolePerms,
            'allPermissions' => Permission::ALL_PERMISSIONS,
            'errors' => [],
        ]);
    }

    public function update(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $role = Database::fetchOne('SELECT * FROM roles WHERE id = ?', [(int)$this->request->param('id')]);
        if (!$role) return $this->renderError(404, l('notice_file_not_found'));
        $perms = array_values(array_intersect((array)$this->request->post('permissions', []), array_keys(Permission::ALL_PERMISSIONS)));
        $fields = ['permissions' => json_encode($perms)];
        if ((int)$role['builtin'] === 0) {
            $fields['name'] = trim((string)$this->request->post('name', $role['name']));
            $fields['assignable'] = !empty($this->request->post('assignable')) ? 1 : 0;
            $fields['issues_visibility'] = (string)$this->request->post('issues_visibility', 'default');
        }
        Database::update('roles', $fields, 'id = ?', [$role['id']]);
        return $this->redirect('/roles', l('notice_successful_update'));
    }

    public function destroy(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        Database::delete('roles', 'id = ? AND builtin = 0', [(int)$this->request->param('id')]);
        return $this->redirect('/roles', l('notice_successful_delete'));
    }

    public function permissions(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY builtin ASC, position ASC');
        foreach ($roles as &$r) {
            $r['perms'] = json_decode((string)($r['permissions'] ?? '[]'), true) ?: [];
        }
        return $this->render('roles/permissions', [
            'pageTitle' => l('label_permissions_report'),
            'roles' => $roles,
            'allPermissions' => Permission::ALL_PERMISSIONS,
        ]);
    }

    public function updatePermissions(): Response
    {
        if ($resp = $this->requireAdmin()) return $resp;
        $matrix = (array)$this->request->post('permissions', []);
        $roles = Database::fetchAll('SELECT id FROM roles');
        foreach ($roles as $r) {
            $rid = (int)$r['id'];
            $perms = array_values(array_intersect((array)($matrix[$rid] ?? []), array_keys(Permission::ALL_PERMISSIONS)));
            Database::update('roles', ['permissions' => json_encode($perms)], 'id = ?', [$rid]);
        }
        return $this->redirect('/roles/permissions', l('notice_successful_update'));
    }
}
