<?php

namespace App\Controllers\Admin\User;

use App\Controllers\BaseController;
use App\Models\RoleModel;

class RoleController extends BaseController
{
    public function index()
    {
        $db        = \Config\Database::connect();
        $roleModel = new RoleModel();
        $dbRoles   = $roleModel->orderBy('id', 'ASC')->findAll();

        $roles = [];
        foreach ($dbRoles as $role) {
            $roleName = strtolower(trim((string) $role['name']));
            $roles[]  = [
                'id'           => $role['id'],
                'name'         => $roleName,
                'display_name' => $role['display_name'] ?? ucfirst($roleName),
                'description'  => $role['description'] ?? '',
                'permissions'  => $roleModel->getPermissionsForRole($roleName),
                'users_count'  => $db->table('users')->where('role', $roleName)->countAllResults(),
            ];
        }

        return view('admin/users/roles', [
            'title'             => 'Kelola Role & Hak Akses',
            'roles'             => $roles,
            'permission_groups' => RoleModel::PERMISSION_GROUPS,
            'permission_labels' => RoleModel::getAllPermissionLabels(),
        ]);
    }

    public function updatePermission($roleName)
    {
        $roleName  = strtolower(trim((string) $roleName));
        $roleModel = new RoleModel();
        $role      = $roleModel->where('name', $roleName)->first();

        if (! $role) {
            return redirect()->to('admin/users/roles')->with('error', 'Role tidak ditemukan.');
        }

        if ($roleName === 'admin') {
            return redirect()->to('admin/users/roles')->with('error', 'Role Administrator selalu memiliki akses penuh.');
        }

        $posted  = $this->request->getPost('permissions');
        $posted  = is_array($posted) ? $posted : [];
        $allowed = array_keys(RoleModel::getAllPermissionLabels());
        $clean   = array_values(array_intersect($posted, $allowed));

        if (! in_array('dashboard', $clean, true)) {
            array_unshift($clean, 'dashboard');
        }

        $roleModel->update($role['id'], [
            'permissions' => json_encode($clean),
        ]);

        $this->recordLog('Memperbarui hak akses role ' . strtoupper($roleName) . ' (' . count($clean) . ' modul aktif)');

        return redirect()->to('admin/users/roles')->with('success', 'Hak akses untuk role ' . strtoupper($roleName) . ' berhasil disimpan (' . count($clean) . ' modul aktif)!');
    }
}
