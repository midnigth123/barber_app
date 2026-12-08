<?php

namespace App\Filters;

use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $userId  = $session->get('id');

        if (! $session->get('logged_in') || empty($userId)) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(401)->setJSON([
                    'status'  => 'error',
                    'message' => 'Sesi telah berakhir. Silakan login kembali.',
                ]);
            }

            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $isSuperImpersonating = (bool) $session->get('superadmin_impersonating') && (bool) $session->get('is_superadmin');

        if ($isSuperImpersonating) {
            // Verify superadmin account against central Landlord database (explicit non-secret columns)
            $landlordDb = Database::connect('landlord');
            $user       = $landlordDb->table('users')
                ->select('id, name, username, role, is_active, is_superadmin')
                ->where('id', (int) $userId)
                ->get()
                ->getRowArray();
            if (! $user || (int) $user['is_active'] !== 1 || (int) ($user['is_superadmin'] ?? 0) !== 1) {
                \App\Libraries\TenantManager::clearAuthSession();
                return redirect()->to('/login')->with('error', 'Sesi Superadmin tidak valid.');
            }
            $roleName    = 'admin';
            $permissions = array_keys(RoleModel::getAllPermissionLabels());
            $session->set(['role' => 'admin', 'permissions' => $permissions]);
        } else {
            // Select explicit non-secret columns (never fetch password hashes on every request)
            $userModel = new UserModel();
            $user      = $userModel
                ->select('id, name, username, role, is_active, is_superadmin')
                ->find($userId);

            if (! $user || (int) $user['is_active'] !== 1) {
                \App\Libraries\TenantManager::clearAuthSession();
                if ($request->isAJAX()) {
                    return service('response')->setStatusCode(401)->setJSON([
                        'status'  => 'error',
                        'message' => 'Akun Anda tidak aktif atau tidak ditemukan.',
                    ]);
                }

                return redirect()->to('/login')->with('error', 'Akun Anda dinonaktifkan. Hubungi Administrator.');
            }

            $roleName    = strtolower(trim((string) $user['role']));
            $roleModel   = new RoleModel();
            $permissions = $roleModel->getPermissionsForRole($roleName);

            // Preserve superadmin flag only if already authenticated as superadmin on Landlord DB (never auto-promote)
            $currentDb  = Database::connect('default')->getDatabase();
            $landlordDb = config(Database::class)->landlord['database'] ?? 'db_barber';
            $isSuper    = (bool) $session->get('is_superadmin')
                && ($currentDb === $landlordDb)
                && ((int) ($user['is_superadmin'] ?? 0) === 1);

            $session->set([
                'name'          => $user['name'],
                'username'      => $user['username'],
                'role'          => $roleName,
                'is_superadmin' => $isSuper,
                'permissions'   => $permissions,
            ]);
        }

        $path = trim($request->getUri()->getPath(), '/');
        if (str_starts_with($path, 'index.php/')) {
            $path = substr($path, strlen('index.php/'));
        }
        $parts    = explode('/', $path);
        $adminIdx = array_search('admin', $parts, true);
        $module   = ($adminIdx !== false && isset($parts[$adminIdx + 1])) ? strtolower($parts[$adminIdx + 1]) : '';
        $sub      = ($adminIdx !== false && isset($parts[$adminIdx + 2])) ? strtolower($parts[$adminIdx + 2]) : '';

        // SaaS Tenant Control Plane: Superadmin ONLY
        if ($module === 'tenants') {
            if (! (bool) $session->get('is_superadmin')) {
                if ($request->isAJAX()) {
                    return service('response')->setStatusCode(403)->setJSON([
                        'status'  => 'error',
                        'message' => 'Hanya Superadmin SaaS yang dapat mengakses Manajemen Tenant.',
                    ]);
                }
                return redirect()->to('/admin/dashboard')->with('error', 'Hanya Superadmin SaaS yang dapat mengakses Manajemen Tenant.');
            }
            return null;
        }

        // Tenant Admin has full access to all tenant modules
        if ($roleName === 'admin') {
            return null;
        }

        if (in_array($module, ['update-profile', 'update-password'], true)) {
            return null;
        }

        $has = static fn (string ...$keys): bool => count(array_intersect($keys, $permissions)) > 0;
        $allowed = false;

        switch ($module) {
            case 'dashboard':
                $allowed = $has('dashboard');
                break;

            case 'queues':
                $allowed = $has('queues');
                break;

            case 'pos':
                $allowed = $has('pos');
                break;

            case 'shifts':
                $allowed = $has('shifts', 'pos');
                break;

            case 'customers':
                $allowed = $has('customers');
                break;

            case 'barbers':
                $allowed = $has('barbers');
                break;

            case 'employees':
                if ($sub === 'attendance') {
                    $allowed = $has('employees', 'attendance_self');
                } elseif ($sub === 'overtime') {
                    // Strictly separate overtime admin permission from general employees permission
                    $allowed = $has('overtime', 'attendance_self');
                } elseif ($sub === 'payroll') {
                    // Strictly separate payroll permission from general employees permission
                    $allowed = $has('payroll', 'attendance_self');
                } else {
                    $allowed = $has('employees');
                }
                break;

            case 'media':
                $allowed = $has('employees', 'attendance_self');
                break;

            case 'services':
                $allowed = $has('services');
                break;

            case 'products':
                if ($sub === 'stock-card') {
                    $allowed = $has('stock_card', 'products');
                } elseif ($sub === 'receiving') {
                    $allowed = $has('receiving');
                } elseif ($sub === 'stock-opname') {
                    $allowed = $has('stock_opname');
                } elseif ($sub === 'waste') {
                    $allowed = $has('waste');
                } elseif ($sub === 'expenses') {
                    $allowed = $has('expenses');
                } else {
                    $allowed = $has('products');
                }
                break;

            case 'suppliers':
                $allowed = $has('suppliers');
                break;

            case 'vouchers':
                $allowed = ($sub === 'validate') ? $has('vouchers', 'pos') : $has('vouchers');
                break;

            case 'reports':
                if ($sub === 'cancel-transaction') {
                    // Transaction void is restricted to Admin only (admin short-circuits above)
                    $allowed = false;
                } elseif (in_array($sub, ['transactions', 'transaction-detail'], true)) {
                    $allowed = $has('reports_transactions', 'reports_finance');
                } elseif (in_array($sub, ['profit-loss', 'balance-sheet'], true)) {
                    $allowed = $has('reports_finance');
                } elseif (in_array($sub, ['expenses', 'stock-opname', 'waste'], true)) {
                    $allowed = $has('reports_inventory', 'reports_finance');
                } else {
                    $allowed = false;
                }
                break;

            case 'users':
                $allowed = $has('users');
                break;

            case 'settings':
                $allowed = $has('settings');
                break;

            default:
                $allowed = false;
                break;
        }

        if (! $allowed) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(403)->setJSON([
                    'status'  => 'error',
                    'message' => 'Anda tidak memiliki hak akses untuk fitur ini.',
                ]);
            }

            if ($module === 'dashboard') {
                return redirect()->to('/login')->with('error', 'Role Anda tidak memiliki akses ke panel ini.');
            }

            return redirect()->to('/admin/dashboard')->with('error', 'Akses ditolak: Anda tidak memiliki hak akses ke menu tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
