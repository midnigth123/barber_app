<?php

namespace App\Filters;

use App\Libraries\TenantManager;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class TenantFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Skip CLI requests
        if (is_cli()) {
            return null;
        }

        $tenant = TenantManager::resolveActiveTenant();
        if (! $tenant) {
            return null;
        }

        // Check suspension / expired status (Superadmin remains allowed to switch back to Landlord)
        $isSuperadmin = (bool) session()->get('is_superadmin');
        $path         = trim($request->getUri()->getPath(), '/');
        if (str_starts_with($path, 'index.php/')) {
            $path = substr($path, strlen('index.php/'));
        }

        $isAuthOrTenantRoute = str_starts_with($path, 'login')
            || str_starts_with($path, 'logout')
            || str_starts_with($path, 'register-tenant')
            || str_starts_with($path, 'admin/tenants');

        if (! $isSuperadmin && ! $isAuthOrTenantRoute) {
            if (($tenant['status'] ?? 'active') === 'suspended') {
                session()->destroy();
                return redirect()->to('/login')->with('error', 'Workspace "' . $tenant['name'] . '" sedang ditangguhkan (suspended). Hubungi penyedia SaaS.');
            }
            if (! empty($tenant['subscription_ends_at']) && date('Y-m-d') > $tenant['subscription_ends_at']) {
                session()->destroy();
                return redirect()->to('/login')->with('error', 'Masa berlangganan workspace "' . $tenant['name'] . '" telah berakhir.');
            }
        }

        // Switch default DB connection to this tenant's isolated database
        TenantManager::activateTenant($tenant);

        // Keep tenant metadata available to views & controllers
        if (session()->get('logged_in')) {
            session()->set([
                'tenant_id'   => (int) $tenant['id'],
                'tenant_slug' => $tenant['slug'],
                'tenant_name' => $tenant['name'],
                'tenant_db'   => $tenant['db_name'],
                'tenant_plan' => $tenant['plan'] ?? 'pro',
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
