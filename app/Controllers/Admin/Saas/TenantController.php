<?php

namespace App\Controllers\Admin\Saas;

use App\Controllers\BaseController;
use App\Libraries\TenantManager;
use App\Models\TenantModel;

class TenantController extends BaseController
{
    public function index()
    {
        $tenantModel = new TenantModel();
        $tenants     = $tenantModel->orderBy('is_default', 'DESC')->orderBy('id', 'DESC')->findAll();

        $stats = [
            'total'     => count($tenants),
            'active'    => 0,
            'trial'     => 0,
            'suspended' => 0,
        ];

        // Collect live per-tenant DB metrics safely
        foreach ($tenants as &$t) {
            $st = $t['status'] ?? 'active';
            if (isset($stats[$st])) {
                $stats[$st]++;
            }

            $t['live_users']    = 0;
            $t['live_products'] = 0;
            $t['live_trx']      = 0;
            $t['db_online']     = false;

            try {
                $tDb = TenantManager::connectTenantDirect($t);
                if ($tDb->tableExists('users')) {
                    $t['live_users'] = $tDb->table('users')->countAllResults();
                }
                if ($tDb->tableExists('products')) {
                    $t['live_products'] = $tDb->table('products')->countAllResults();
                }
                if ($tDb->tableExists('transactions')) {
                    $t['live_trx'] = $tDb->table('transactions')->where('status !=', 'cancelled')->countAllResults();
                }
                $t['db_online'] = true;
                $tDb->close();
            } catch (\Throwable $e) {
                log_message('warning', 'TenantController::index health check failed for ' . ($t['slug'] ?? '') . ': ' . $e->getMessage());
                $t['db_online'] = false;
            }

            // Never leak DB credentials into view payload or debug toolbar
            unset($t['db_username'], $t['db_password']);
        }
        unset($t);

        return view('admin/saas/tenants', [
            'title'         => 'SaaS Multi-Tenant & Multi-Database',
            'tenants'       => $tenants,
            'stats'         => $stats,
            'plan_defaults' => TenantModel::PLAN_DEFAULTS,
        ]);
    }

    public function store()
    {
        $rules = [
            'name'           => 'required|min_length[2]|max_length[150]',
            'slug'           => 'required|alpha_dash|min_length[2]|max_length[50]',
            'owner_name'     => 'required|min_length[2]|max_length[120]',
            'owner_username' => 'required|alpha_dash|min_length[3]|max_length[50]',
            'owner_password' => 'required|min_length[6]',
            'owner_email'    => 'permit_empty|valid_email|max_length[120]',
            'plan'           => 'required|in_list[starter,pro,enterprise]',
            'status'         => 'required|in_list[active,trial,suspended]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/tenants')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $tenantModel   = new TenantModel();
        $slug          = strtolower(trim((string) $this->request->getPost('slug')));
        $reservedSlugs = ['www', 'app', 'admin', 'default', 'api', 'static', 'assets', 'landlord'];
        if (in_array($slug, $reservedSlugs, true)) {
            return redirect()->to('/admin/tenants')->withInput()->with('error', 'Slug "' . $slug . '" dicadangkan sistem. Gunakan slug lain.');
        }
        if ($tenantModel->where('slug', $slug)->first()) {
            return redirect()->to('/admin/tenants')->withInput()->with('error', 'Slug "' . $slug . '" sudah dipakai tenant lain.');
        }

        $dbName = TenantManager::buildDatabaseName($slug);
        if ($tenantModel->where('db_name', $dbName)->first()) {
            $dbName .= '_' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        $plan        = (string) $this->request->getPost('plan');
        $planCfg     = TenantModel::PLAN_DEFAULTS[$plan] ?? TenantModel::PLAN_DEFAULTS['pro'];
        $maxUsers    = (int) ($this->request->getPost('max_users') ?: $planCfg['max_users']);
        $maxProducts = (int) ($this->request->getPost('max_products') ?: $planCfg['max_products']);
        $status      = (string) $this->request->getPost('status');
        $landlordCfg = config(\Config\Database::class)->landlord;

        $tenantPayload = [
            'tenant_code'          => 'TNT-' . strtoupper(bin2hex(random_bytes(3))),
            'slug'                 => $slug,
            'name'                 => trim((string) $this->request->getPost('name')),
            'owner_name'           => trim((string) $this->request->getPost('owner_name')),
            'owner_email'          => trim((string) ($this->request->getPost('owner_email') ?? '')) ?: null,
            'phone'                => trim((string) ($this->request->getPost('phone') ?? '')) ?: null,
            'db_hostname'          => $landlordCfg['hostname'] ?? 'db',
            'db_port'              => (int) ($landlordCfg['port'] ?? 3306),
            'db_name'              => $dbName,
            'plan'                 => $plan,
            'max_users'            => max(1, $maxUsers),
            'max_products'         => max(1, $maxProducts),
            'status'               => $status,
            'trial_ends_at'        => $status === 'trial' ? date('Y-m-d', strtotime('+14 days')) : null,
            'subscription_ends_at' => $this->sanitizeDate($this->request->getPost('subscription_ends_at')),
            'is_default'           => 0,
        ];

        $ownerAccount = [
            'name'     => trim((string) $this->request->getPost('owner_name')),
            'username' => trim((string) $this->request->getPost('owner_username')),
            'email'    => trim((string) ($this->request->getPost('owner_email') ?? '')),
            'password' => (string) $this->request->getPost('owner_password'),
        ];

        try {
            $tenantId            = $tenantModel->insert($tenantPayload);
            $tenantPayload['id'] = $tenantId;

            // Provision isolated physical MySQL database + run all migrations + create Owner Admin
            TenantManager::provisionTenantDatabase($tenantPayload, $ownerAccount);

            $this->recordLog('Provisioning tenant SaaS baru: ' . $tenantPayload['name'] . ' (slug: ' . $slug . ', DB: ' . $dbName . ')');

            return redirect()->to('/admin/tenants')->with(
                'success',
                'Tenant "' . $tenantPayload['name'] . '" berhasil dibuat! Database terisolasi `' . $dbName . '` telah dimigrasi dan akun Owner `' . $ownerAccount['username'] . '` siap digunakan.'
            );
        } catch (\Throwable $e) {
            // Roll back partially created DB and tenant row to prevent orphaned databases
            if (! empty($tenantId)) {
                $tenantModel->delete($tenantId);
            }
            if (str_starts_with($dbName, 'barber_tenant_') && preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
                try {
                    \Config\Database::connect('landlord')->query("DROP DATABASE IF EXISTS `{$dbName}`");
                } catch (\Throwable $dropErr) {
                    log_message('error', 'Failed to rollback orphan tenant DB ' . $dbName . ': ' . $dropErr->getMessage());
                }
            }
            log_message('error', 'Provision tenant failed: ' . $e->getMessage());
            return redirect()->to('/admin/tenants')->withInput()->with('error', 'Gagal melakukan provisioning database tenant. Periksa log sistem atau hak akses MySQL.');
        }
    }

    public function update($id)
    {
        $id          = (int) $id;
        $tenantModel = new TenantModel();
        $tenant      = $tenantModel->find($id);

        if (! $tenant) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant tidak ditemukan.');
        }

        $rules = [
            'name'         => 'required|min_length[2]|max_length[150]',
            'owner_name'   => 'permit_empty|max_length[120]',
            'phone'        => 'permit_empty|max_length[30]',
            'plan'         => 'required|in_list[starter,pro,enterprise]',
            'status'       => 'required|in_list[active,trial,suspended]',
            'max_users'    => 'permit_empty|is_natural_no_zero',
            'max_products' => 'permit_empty|is_natural_no_zero',
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('/admin/tenants')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $status    = (string) $this->request->getPost('status');
        $isDefault = (int) ($tenant['is_default'] ?? 0) === 1;
        if ($isDefault && $status === 'suspended') {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant Pusat (Default) tidak boleh ditangguhkan.');
        }

        $subEnds = $isDefault ? null : $this->sanitizeDate($this->request->getPost('subscription_ends_at'));
        $owner   = trim((string) ($this->request->getPost('owner_name') ?? ''));

        $tenantModel->update($id, [
            'name'                 => trim((string) $this->request->getPost('name')),
            'owner_name'           => $owner !== '' ? $owner : ($tenant['owner_name'] ?? ''),
            'phone'                => trim((string) ($this->request->getPost('phone') ?? '')) ?: null,
            'plan'                 => (string) $this->request->getPost('plan'),
            'max_users'            => max(1, (int) ($this->request->getPost('max_users') ?: $tenant['max_users'])),
            'max_products'         => max(1, (int) ($this->request->getPost('max_products') ?: $tenant['max_products'])),
            'status'               => $status,
            'subscription_ends_at' => $subEnds,
        ]);

        $this->recordLog('Memperbarui konfigurasi tenant SaaS: ' . $tenant['slug'] . ' (status: ' . $status . ')');

        return redirect()->to('/admin/tenants')->with('success', 'Konfigurasi tenant "' . $tenant['name'] . '" berhasil diperbarui!');
    }

    public function delete($id)
    {
        $id          = (int) $id;
        $tenantModel = new TenantModel();
        $tenant      = $tenantModel->find($id);

        if (! $tenant) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant tidak ditemukan.');
        }

        if ((int) ($tenant['is_default'] ?? 0) === 1) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant Pusat (Default) tidak dapat dihapus.');
        }

        $dbName        = (string) $tenant['db_name'];
        $dropRequested = $this->request->getPost('drop_db') === '1';
        $dbDropped     = false;

        try {
            if ($dropRequested && str_starts_with($dbName, 'barber_tenant_') && preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
                $landlordDb = \Config\Database::connect('landlord');
                $landlordDb->query("DROP DATABASE IF EXISTS `{$dbName}`");
                $dbDropped = true;
            }

            $tenantModel->delete($id);

            // Reset session to Landlord if Superadmin was inspecting the deleted tenant
            if (session()->get('tenant_slug') === $tenant['slug']) {
                $default = TenantManager::getDefaultTenant();
                if ($default) {
                    session()->set([
                        'tenant_id'                => (int) $default['id'],
                        'tenant_slug'              => $default['slug'],
                        'tenant_name'              => $default['name'],
                        'tenant_db'                => $default['db_name'],
                        'superadmin_impersonating' => false,
                    ]);
                    TenantManager::activateTenant($default);
                }
            }

            $this->recordLog('Menghapus tenant SaaS: ' . $tenant['name'] . ' (' . $dbName . ($dbDropped ? ' + DROP DB' : '') . ')');

            return redirect()->to('/admin/tenants')->with('success', 'Tenant "' . $tenant['name'] . '" berhasil dihapus' . ($dbDropped ? ' beserta database `' . $dbName . '`.' : '.'));
        } catch (\Throwable $e) {
            log_message('error', 'Delete tenant failed: ' . $e->getMessage());
            return redirect()->to('/admin/tenants')->with('error', 'Gagal menghapus tenant. Periksa log sistem untuk detail.');
        }
    }

    public function switchWorkspace($id)
    {
        $tenantModel = new TenantModel();
        $tenant      = $tenantModel->find((int) $id);

        if (! $tenant) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant tidak ditemukan.');
        }

        $isDefault = (int) ($tenant['is_default'] ?? 0) === 1;
        session()->set([
            'tenant_id'                => (int) $tenant['id'],
            'tenant_slug'              => $tenant['slug'],
            'tenant_name'              => $tenant['name'],
            'tenant_db'                => $tenant['db_name'],
            'tenant_plan'              => $tenant['plan'] ?? 'pro',
            'superadmin_impersonating' => ! $isDefault,
        ]);

        TenantManager::activateTenant($tenant);

        return redirect()->to('/admin/dashboard')->with('success', 'Berpindah ke workspace "' . $tenant['name'] . '" (Database: ' . $tenant['db_name'] . ').');
    }

    public function returnLandlord()
    {
        $default = TenantManager::getDefaultTenant();
        if ($default) {
            session()->set([
                'tenant_id'                => (int) $default['id'],
                'tenant_slug'              => $default['slug'],
                'tenant_name'              => $default['name'],
                'tenant_db'                => $default['db_name'],
                'tenant_plan'              => $default['plan'] ?? 'enterprise',
                'superadmin_impersonating' => false,
            ]);
            TenantManager::activateTenant($default);
        }

        return redirect()->to('/admin/tenants')->with('success', 'Kembali ke Workspace Pusat (Landlord).');
    }

    public function migrateOne($id)
    {
        $tenantModel = new TenantModel();
        $tenant      = $tenantModel->find((int) $id);

        if (! $tenant) {
            return redirect()->to('/admin/tenants')->with('error', 'Tenant tidak ditemukan.');
        }

        try {
            TenantManager::migrateTenant($tenant);
            return redirect()->to('/admin/tenants')->with('success', 'Migrasi database `' . $tenant['db_name'] . '` (' . $tenant['name'] . ') selesai!');
        } catch (\Throwable $e) {
            log_message('error', 'TenantController::migrateOne failed for ' . $tenant['db_name'] . ': ' . $e->getMessage());
            return redirect()->to('/admin/tenants')->with('error', 'Gagal menjalankan migrasi untuk database `' . $tenant['db_name'] . '`. Periksa log sistem untuk detail.');
        }
    }

    public function migrateAll()
    {
        $results = TenantManager::migrateAllTenants();
        $ok      = count(array_filter($results, static fn ($r) => $r['status'] === 'ok'));
        $err     = count($results) - $ok;

        $this->recordLog("Menjalankan migrasi massal SaaS: {$ok} sukses, {$err} gagal");

        if ($err > 0) {
            return redirect()->to('/admin/tenants')->with('error', "Migrasi selesai: {$ok} berhasil, {$err} gagal. Periksa log sistem.");
        }

        return redirect()->to('/admin/tenants')->with('success', "Seluruh {$ok} database tenant berhasil dimigrasi ke skema terbaru!");
    }
}
