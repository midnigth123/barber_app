<?php

namespace App\Controllers\Admin\User;

use App\Controllers\BaseController;
use App\Libraries\TenantManager;
use App\Models\UserModel;

class UserController extends BaseController
{
    public function index()
    {
        $userModel = new UserModel();
        $data      = [
            'title' => 'Manajemen Pengguna',
            // Exclude password hash from view payload
            'users' => $userModel
                ->select('id, name, username, email, role, is_active, is_superadmin, created_at')
                ->orderBy('id', 'ASC')
                ->findAll(),
        ];

        return view('admin/users/users', $data);
    }

    public function store()
    {
        $actingRole = strtolower((string) session()->get('role'));
        $allowedRoles = ($actingRole === 'admin') ? 'admin,cashier,barber' : 'cashier,barber';

        $rules = [
            'name'     => 'required|min_length[2]|max_length[100]',
            'username' => 'required|alpha_dash|min_length[3]|max_length[50]|is_unique[users.username]',
            'email'    => 'permit_empty|valid_email|max_length[100]',
            'role'     => "required|in_list[{$allowedRoles}]",
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('admin/users')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $userModel = new UserModel();

        // Enforce SaaS Tenant Plan user quota
        $activeTenant = TenantManager::resolveActiveTenant();
        if ($activeTenant && ! empty($activeTenant['max_users'])) {
            $currentCount = $userModel->where('is_active', 1)->countAllResults();
            if ($currentCount >= (int) $activeTenant['max_users']) {
                return redirect()->to('admin/users')->with('error', 'Kuota pengguna paket ' . strtoupper((string) ($activeTenant['plan'] ?? 'pro')) . ' telah mencapai batas (' . (int) $activeTenant['max_users'] . ' user). Upgrade paket tenant Anda.');
            }
        }

        $username = trim((string) $this->request->getPost('username'));
        $role     = strtolower(trim((string) $this->request->getPost('role')));

        $userModel->insert([
            'name'      => trim((string) $this->request->getPost('name')),
            'username'  => $username,
            'email'     => trim((string) $this->request->getPost('email')) ?: null,
            'role'      => $role,
            'password'  => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'is_active' => 1,
        ]);

        $this->recordLog('Menambahkan pengguna baru: ' . $username . ' (role: ' . $role . ')');

        return redirect()->to('admin/users')->with('success', 'User baru berhasil ditambahkan!');
    }

    public function update($id)
    {
        $id        = (int) $id;
        $userModel = new UserModel();
        $user      = $userModel->find($id);

        if (! $user) {
            return redirect()->to('admin/users')->with('error', 'User tidak ditemukan.');
        }

        $actingRole   = strtolower((string) session()->get('role'));
        $isSuperadmin = (bool) session()->get('is_superadmin');

        // Protect Superadmin accounts from being altered by non-Superadmins
        if ((int) ($user['is_superadmin'] ?? 0) === 1 && ! $isSuperadmin) {
            return redirect()->to('admin/users')->with('error', 'Akun Superadmin SaaS tidak dapat diubah oleh pengguna lain.');
        }

        // Non-admin users with 'users' permission cannot modify admin accounts or promote to admin
        if ($actingRole !== 'admin' && strtolower((string) $user['role']) === 'admin') {
            return redirect()->to('admin/users')->with('error', 'Hanya Administrator yang dapat mengubah akun Admin.');
        }

        $allowedRoles = ($actingRole === 'admin') ? 'admin,cashier,barber' : 'cashier,barber';

        $rules = [
            'name'     => 'required|min_length[2]|max_length[100]',
            'username' => "required|alpha_dash|min_length[3]|max_length[50]|is_unique[users.username,id,{$id}]",
            'email'    => 'permit_empty|valid_email|max_length[100]',
            'role'     => "required|in_list[{$allowedRoles}]",
        ];

        $password = (string) $this->request->getPost('password');
        if ($password !== '') {
            $rules['password'] = 'min_length[6]';
        }

        if (! $this->validate($rules)) {
            return redirect()->to('admin/users')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $newRole = strtolower(trim((string) $this->request->getPost('role')));
        // Prevent demoting the last active admin
        if ($user['role'] === 'admin' && $newRole !== 'admin') {
            $activeAdmins = $userModel->where('role', 'admin')->where('is_active', 1)->countAllResults();
            if ($activeAdmins <= 1) {
                return redirect()->to('admin/users')->with('error', 'Tidak dapat mengubah role admin aktif terakhir.');
            }
        }

        $data = [
            'name'     => trim((string) $this->request->getPost('name')),
            'username' => trim((string) $this->request->getPost('username')),
            'email'    => trim((string) $this->request->getPost('email')) ?: null,
            'role'     => $newRole,
        ];

        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $userModel->update($id, $data);
        $this->recordLog('Memperbarui data pengguna: ' . $data['username'] . ' (role: ' . $newRole . ')');

        return redirect()->to('admin/users')->with('success', 'Data user berhasil diperbarui!');
    }

    public function delete($id)
    {
        $id        = (int) $id;
        $userModel = new UserModel();
        $user      = $userModel->find($id);

        if (! $user) {
            return redirect()->to('admin/users')->with('error', 'User tidak ditemukan.');
        }

        $actingRole      = strtolower((string) session()->get('role'));
        $isSuperadmin    = (bool) session()->get('is_superadmin');
        $isImpersonating = (bool) session()->get('superadmin_impersonating');
        $currentUserId   = (int) session()->get('id');
        $newStatus       = ((int) $user['is_active'] === 0) ? 1 : 0;

        if ((int) ($user['is_superadmin'] ?? 0) === 1 && ! $isSuperadmin) {
            return redirect()->to('admin/users')->with('error', 'Akun Superadmin SaaS tidak dapat dinonaktifkan.');
        }

        if ($actingRole !== 'admin' && strtolower((string) $user['role']) === 'admin') {
            return redirect()->to('admin/users')->with('error', 'Hanya Administrator yang dapat mengubah status akun Admin.');
        }

        if ($newStatus === 0 && ! $isImpersonating && $id === $currentUserId) {
            return redirect()->to('admin/users')->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($newStatus === 0 && $user['role'] === 'admin') {
            $activeAdmins = $userModel->where('role', 'admin')->where('is_active', 1)->countAllResults();
            if ($activeAdmins <= 1) {
                return redirect()->to('admin/users')->with('error', 'Tidak dapat menonaktifkan admin aktif terakhir.');
            }
        }

        // Enforce SaaS Tenant Plan max_users quota on reactivation
        if ($newStatus === 1) {
            $activeTenant = TenantManager::resolveActiveTenant();
            if ($activeTenant && ! empty($activeTenant['max_users'])) {
                $currentCount = $userModel->where('is_active', 1)->countAllResults();
                if ($currentCount >= (int) $activeTenant['max_users']) {
                    return redirect()->to('admin/users')->with('error', 'Gagal mengaktifkan: kuota pengguna paket ' . strtoupper((string) ($activeTenant['plan'] ?? 'pro')) . ' sudah penuh (' . (int) $activeTenant['max_users'] . ' user).');
                }
            }
        }

        $userModel->update($id, ['is_active' => $newStatus]);

        $statusLabel = $newStatus === 1 ? 'mengaktifkan' : 'menonaktifkan';
        $this->recordLog('Berhasil ' . $statusLabel . ' pengguna: ' . $user['username']);

        $pesan = ($newStatus === 1) ? 'User berhasil diaktifkan kembali!' : 'Status user berhasil dinonaktifkan.';
        return redirect()->to('admin/users')->with('success', $pesan);
    }
}
