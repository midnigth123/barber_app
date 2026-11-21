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

        $session      = session();
        $isLoggedIn   = (bool) $session->get('logged_in');
        $isSuperadmin = (bool) $session->get('is_superadmin');
        $isImperson   = (bool) $session->get('superadmin_impersonating');

        $path = trim($request->getUri()->getPath(), '/');
        if (str_starts_with($path, 'index.php/')) {
            $path = substr($path, strlen('index.php/'));
        }

        $isAuthOrTenantRoute = str_starts_with($path, 'login')
            || str_starts_with($path, 'logout')
            || str_starts_with($path, 'register-tenant')
            || str_starts_with($path, 'admin/tenants');

        // Prevent Host-header subdomain spoofing on authenticated sessions
        if ($isLoggedIn && ! $isImperson) {
            $subSlug     = TenantManager::detectSubdomainSlug();
            $sessionSlug = strtolower(trim((string) ($session->get('tenant_slug') ?? '')));
            if ($subSlug !== null && $sessionSlug !== '' && $subSlug !== $sessionSlug) {
                TenantManager::clearAuthSession();
                return redirect()->to('/login')->with('error', 'Sesi tidak sesuai dengan workspace domain ini. Silakan login kembali.');
            }
        }

        $tenant = TenantManager::resolveActiveTenant();

        // Fail closed: if a logged-in user's tenant was deleted/missing, never fall back to Landlord DB
        if (! $tenant) {
            if ($isLoggedIn && ! $isAuthOrTenantRoute) {
                TenantManager::clearAuthSession();
                return redirect()->to('/login')->with('error', 'Workspace Anda tidak lagi tersedia. Silakan hubungi penyedia SaaS.');
            }
            return null;
        }

        // Check suspension / trial / subscription expiry (Superadmin remains allowed to switch back to Landlord)
        if (! $isSuperadmin && ! $isAuthOrTenantRoute) {
            if (($tenant['status'] ?? 'active') === 'suspended') {
                TenantManager::clearAuthSession();
                return redirect()->to('/login')->with('error', 'Workspace "' . $tenant['name'] . '" sedang ditangguhkan (suspended). Hubungi penyedia SaaS.');
            }
            if (($tenant['status'] ?? 'active') === 'trial' && ! empty($tenant['trial_ends_at']) && date('Y-m-d') > $tenant['trial_ends_at']) {
                TenantManager::clearAuthSession();
                return redirect()->to('/login')->with('error', 'Masa uji coba (trial) workspace "' . $tenant['name'] . '" telah berakhir.');
            }
            if (! empty($tenant['subscription_ends_at']) && date('Y-m-d') > $tenant['subscription_ends_at']) {
                TenantManager::clearAuthSession();
                return redirect()->to('/login')->with('error', 'Masa berlangganan workspace "' . $tenant['name'] . '" telah berakhir.');
            }
        }

        // Switch default DB connection to this tenant's isolated database
        TenantManager::activateTenant($tenant);

        // Refresh display metadata only (never overwrite tenant_id/slug/db from Host header)
        if ($isLoggedIn) {
            $session->set([
                'tenant_name' => $tenant['name'],
                'tenant_plan' => $tenant['plan'] ?? 'pro',
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
