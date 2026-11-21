<?php

namespace App\Controllers;

use App\Libraries\TenantManager;
use App\Models\RoleModel;
use App\Models\TenantModel;
use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('logged_in')) {
            return redirect()->to('/admin/dashboard');
        }

        $subdomainSlug = TenantManager::detectSubdomainSlug();
        $tenantModel   = new TenantModel();
        $tenants       = [];
        try {
            // Select only public display columns (never expose db_username/db_password)
            $tenants = $tenantModel
                ->select('id, slug, name, is_default')
                ->whereIn('status', ['active', 'trial'])
                ->orderBy('is_default', 'DESC')
                ->orderBy('name', 'ASC')
                ->findAll();
        } catch (\Throwable $e) {
            log_message('error', 'Auth::login failed to list tenants: ' . $e->getMessage());
            $tenants = [];
        }

        $selectedSlug = $subdomainSlug
            ?: trim((string) ($this->request->getGet('tenant') ?? old('tenant_slug') ?? 'default'));

        return view('auth/login', [
            'setting'        => $this->getShopSetting(),
            'tenants'        => $tenants,
            'selected_slug'  => $selectedSlug,
            'subdomain_lock' => $subdomainSlug !== null,
        ]);
    }

    public function process()
    {
        $session    = session();
        $username   = trim((string) $this->request->getPost('username'));
        $password   = (string) $this->request->getPost('password');
        $rawSlug    = strtolower(trim((string) ($this->request->getPost('tenant_slug') ?? '')));
        $tenantSlug = TenantManager::detectSubdomainSlug() ?: ($rawSlug !== '' ? $rawSlug : 'default');

        if ($username === '' || $password === '') {
            return redirect()->to('/login')->withInput()->with('error', 'Username dan kata sandi wajib diisi.');
        }

        // Brute-force login rate limiting (10 attempts/minute per IP + username bucket)
        $throttler  = \Config\Services::throttler();
        $rateKey    = 'login_' . md5($this->request->getIPAddress() . '|' . $tenantSlug . '|' . strtolower($username));
        if ($throttler->check($rateKey, 10, MINUTE) === false) {
            return redirect()->to('/login')->withInput()->with('error', 'Terlalu banyak percobaan login. Tunggu 1 menit lalu coba lagi.');
        }

        // 1. Resolve Tenant from Central Landlord DB (fail-closed if explicit non-default slug not found)
        $tenant = TenantManager::findBySlug($tenantSlug);
        if (! $tenant && ($rawSlug === '' || $tenantSlug === 'default')) {
            $tenant = TenantManager::getDefaultTenant();
        }
        if (! $tenant) {
            return redirect()->to('/login')->withInput()->with('error', 'Workspace / Tenant tidak ditemukan.');
        }

        if (($tenant['status'] ?? 'active') === 'suspended') {
            return redirect()->to('/login')->withInput()->with('error', 'Workspace "' . $tenant['name'] . '" sedang ditangguhkan (suspended).');
        }

        if (($tenant['status'] ?? 'active') === 'trial' && ! empty($tenant['trial_ends_at']) && date('Y-m-d') > $tenant['trial_ends_at']) {
            return redirect()->to('/login')->withInput()->with('error', 'Masa uji coba (trial) workspace "' . $tenant['name'] . '" telah berakhir.');
        }

        if (! empty($tenant['subscription_ends_at']) && date('Y-m-d') > $tenant['subscription_ends_at']) {
            return redirect()->to('/login')->withInput()->with('error', 'Masa langganan workspace "' . $tenant['name'] . '" telah berakhir.');
        }

        // 2. Switch active DB connection to the selected Tenant's isolated database
        TenantManager::activateTenant($tenant);

        $userModel = new UserModel();
        $user      = $userModel->where('username', $username)->first();

        // Uniform error message to prevent account enumeration
        $genericError = 'Username atau kata sandi salah, atau akun tidak aktif.';

        if (! $user) {
            $this->recordLog('Gagal login (username tidak ditemukan): ' . $username, null);
            return redirect()->to('/login')->withInput()->with('error', $genericError);
        }

        if ((int) $user['is_active'] !== 1) {
            $this->recordLog('Gagal login (akun nonaktif): ' . $username, (int) $user['id']);
            return redirect()->to('/login')->withInput()->with('error', $genericError);
        }

        $storedHash  = (string) $user['password'];
        $isHashed    = password_get_info($storedHash)['algo'] !== null;
        $isValidPass = $isHashed
            ? password_verify($password, $storedHash)
            : hash_equals($storedHash, $password);

        if (! $isValidPass) {
            $this->recordLog('Gagal login (password salah): ' . $username, (int) $user['id']);
            return redirect()->to('/login')->withInput()->with('error', $genericError);
        }

        if (! $isHashed || password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
            $userModel->update($user['id'], [
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        }

        $roleName     = strtolower(trim((string) $user['role']));
        $roleModel    = new RoleModel();
        $permissions  = $roleModel->getPermissionsForRole($roleName);
        $isSuperadmin = ((int) ($tenant['is_default'] ?? 0) === 1) && ((int) ($user['is_superadmin'] ?? 0) === 1);

        $session->regenerate(true);
        $session->set([
            'id'                       => (int) $user['id'],
            'name'                     => $user['name'],
            'username'                 => $user['username'],
            'role'                     => $roleName,
            'is_superadmin'            => $isSuperadmin,
            'superadmin_impersonating' => false,
            'permissions'              => $permissions,
            'tenant_id'                => (int) $tenant['id'],
            'tenant_slug'              => $tenant['slug'],
            'tenant_name'              => $tenant['name'],
            'tenant_db'                => $tenant['db_name'],
            'tenant_plan'              => $tenant['plan'] ?? 'pro',
            'logged_in'                => true,
        ]);

        $this->recordLog('Login berhasil ke workspace [' . $tenant['slug'] . '] (' . strtoupper($roleName) . ')', (int) $user['id']);

        return redirect()->to('/admin/dashboard')->with('success', 'Selamat datang di ' . $tenant['name'] . ', ' . $user['name'] . '!');
    }

    public function logout()
    {
        $userId   = session()->get('id');
        $username = session()->get('username');

        if ($userId) {
            $this->recordLog('Logout dari sistem (' . $username . ')', (int) $userId);
        }

        TenantManager::clearAuthSession();

        return redirect()->to('/login')->with('success', 'Anda telah berhasil logout.');
    }
}
