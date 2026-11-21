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

        // Single GROUP BY query instead of N+1 COUNT queries per role
        $countRows = $db->table('users')
            ->select('LOWER(role) as role_name, COUNT(*) as cnt', false)
            ->groupBy('LOWER(role)', false)
            ->get()
            ->getResultArray();
        $countMap = [];
        foreach ($countRows as $cr) {
            $countMap[(string) $cr['role_name']] = (int) $cr['cnt'];
        }

        $allLabels = array_keys(RoleModel::getAllPermissionLabels());
        $roles     = [];
        foreach ($dbRoles as $role) {
            $roleName = strtolower(trim((string) $role['name']));
            if ($roleName === 'admin') {
                $perms = $allLabels;
            } else {
                $decoded = ! empty($role['permissions']) ? json_decode((string) $role['permissions'], true) : null;
                $perms   = is_array($decoded) ? $decoded : (RoleModel::DEFAULT_PERMISSIONS[$roleName] ?? ['dashboard']);
            }

            $roles[] = [
                'id'           => $role['id'],
                'name'         => $roleName,
                'display_name' => $role['display_name'] ?? ucfirst($roleName),
                'description'  => $role['description'] ?? '',
                'permissions'  => $perms,
                'users_count'  => $countMap[$roleName] ?? 0,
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
        // Prevent non-admin users with 'users' permission from escalating their own role permissions
        if (strtolower((string) session()->get('role')) !== 'admin') {
            return redirect()->to('admin/users/roles')->with('error', 'Hanya Administrator yang dapat mengubah matriks hak akses role.');
        }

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
