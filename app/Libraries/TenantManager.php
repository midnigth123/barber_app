<?php

namespace App\Libraries;

use App\Models\TenantModel;
use Config\Database;
use Config\Services;

class TenantManager
{
    /**
     * Extract tenant slug from subdomain if accessed via <slug>.domain.tld (not localhost/IP).
     */
    public static function detectSubdomainSlug(?string $host = null): ?string
    {
        $host = strtolower(trim((string) ($host ?? ($_SERVER['HTTP_HOST'] ?? ''))));
        $host = explode(':', $host)[0];

        if ($host === '' || $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }

        $parts = explode('.', $host);
        if (count($parts) >= 3 && ! in_array($parts[0], ['www', 'app', 'admin'], true)) {
            return preg_replace('/[^a-z0-9\-]/', '', $parts[0]) ?: null;
        }

        // Support *.localhost (e.g. kings.localhost)
        if (count($parts) === 2 && $parts[1] === 'localhost' && $parts[0] !== 'www') {
            return preg_replace('/[^a-z0-9\-]/', '', $parts[0]) ?: null;
        }

        return null;
    }

    /**
     * Find a tenant by slug from the central Landlord DB.
     */
    public static function findBySlug(string $slug): ?array
    {
        try {
            $model = new TenantModel();
            return $model->where('slug', strtolower(trim($slug)))->first();
        } catch (\Throwable $e) {
            log_message('error', 'TenantManager::findBySlug failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Return default primary tenant.
     */
    public static function getDefaultTenant(): ?array
    {
        try {
            $model = new TenantModel();
            return $model->where('is_default', 1)->first() ?? $model->orderBy('id', 'ASC')->first();
        } catch (\Throwable $e) {
            log_message('error', 'TenantManager::getDefaultTenant failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Clear authentication & tenant keys without destroying the session storage,
     * so subsequent redirect()->with('error'|'success', ...) flashdata is preserved.
     */
    public static function clearAuthSession(): void
    {
        $session = session();
        $session->remove([
            'id',
            'name',
            'username',
            'role',
            'is_superadmin',
            'superadmin_impersonating',
            'permissions',
            'tenant_id',
            'tenant_slug',
            'tenant_name',
            'tenant_db',
            'tenant_plan',
            'logged_in',
        ]);
        $session->regenerate(true);
    }

    /**
     * Resolve active tenant for the current HTTP request.
     * Authenticated sessions are strictly bound to their session tenant_slug (fail-closed)
     * to prevent Host-header cross-tenant spoofing or deleted-tenant fallback to Landlord.
     */
    public static function resolveActiveTenant(): ?array
    {
        $session = session();
        if ($session->get('logged_in')) {
            $sessionSlug = trim((string) ($session->get('tenant_slug') ?? ''));
            if ($sessionSlug === '') {
                return null;
            }
            return self::findBySlug($sessionSlug);
        }

        $subSlug = self::detectSubdomainSlug();
        if ($subSlug !== null) {
            $t = self::findBySlug($subSlug);
            if ($t) {
                return $t;
            }
        }

        return self::getDefaultTenant();
    }

    /**
     * Switch CI4's default DB connection to the given tenant's isolated database.
     */
    public static function activateTenant(array $tenant): void
    {
        Database::switchTenantDatabase(
            (string) $tenant['db_name'],
            ! empty($tenant['db_hostname']) ? (string) $tenant['db_hostname'] : null,
            ! empty($tenant['db_port']) ? (int) $tenant['db_port'] : null,
            $tenant['db_username'] ?? null,
            $tenant['db_password'] ?? null
        );
    }

    /**
     * Sanitize slug into a safe MySQL database name: barber_tenant_<slug_underscored>.
     */
    public static function buildDatabaseName(string $slug): string
    {
        $clean = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($slug))) ?? 'tenant';
        $clean = trim(preg_replace('/_+/', '_', $clean) ?? $clean, '_');
        return 'barber_tenant_' . substr($clean, 0, 40);
    }

    /**
     * Create isolated MySQL database, run all migrations, seed shop_settings & initial Owner Admin user.
     */
    public static function provisionTenantDatabase(array $tenant, array $ownerAccount): void
    {
        $dbName = (string) $tenant['db_name'];
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            throw new \RuntimeException('Nama database tenant tidak valid.');
        }

        // 1. Create physical isolated MySQL database via Landlord connection
        $landlordDb = Database::connect('landlord');
        $landlordDb->query("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");

        // 2. Run all CodeIgniter migrations on the newly created tenant database
        self::migrateTenant($tenant);

        // 3. Seed tenant shop_settings & Owner Admin account directly inside the new tenant DB
        $tenantDb = self::connectTenantDirect($tenant);
        $now      = date('Y-m-d H:i:s');

        $shopExists = $tenantDb->table('shop_settings')->where('id', 1)->get()->getRowArray();
        $shopData   = [
            'shop_name'      => $tenant['name'],
            'phone'          => $tenant['phone'] ?: '081234567890',
            'address'        => 'Alamat ' . $tenant['name'],
            'receipt_footer' => 'Terima kasih telah berkunjung ke ' . $tenant['name'] . '!',
            'ppn_percentage' => 0.00,
            'updated_at'     => $now,
        ];
        if ($shopExists) {
            $tenantDb->table('shop_settings')->where('id', 1)->update($shopData);
        } else {
            $shopData['id'] = 1;
            $tenantDb->table('shop_settings')->insert($shopData);
        }

        // Insert Owner Admin account inside the tenant's isolated users table
        $ownerUsername = trim((string) $ownerAccount['username']);
        $userExists    = $tenantDb->table('users')->where('username', $ownerUsername)->get()->getRowArray();
        if (! $userExists) {
            $tenantDb->table('users')->insert([
                'name'          => trim((string) $ownerAccount['name']),
                'username'      => $ownerUsername,
                'email'         => trim((string) ($ownerAccount['email'] ?? '')) ?: null,
                'password'      => password_hash((string) $ownerAccount['password'], PASSWORD_DEFAULT),
                'role'          => 'admin',
                'is_superadmin' => 0,
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        $tenantDb->close();
    }

    /**
     * Open a dedicated non-shared connection to a specific tenant DB.
     */
    public static function connectTenantDirect(array $tenant): \CodeIgniter\Database\BaseConnection
    {
        $dbConfig = config(Database::class);
        $base     = $dbConfig->landlord !== [] ? $dbConfig->landlord : $dbConfig->default;

        $cfg             = $base;
        $cfg['database'] = (string) $tenant['db_name'];
        if (! empty($tenant['db_hostname'])) {
            $cfg['hostname'] = (string) $tenant['db_hostname'];
        }
        if (! empty($tenant['db_port'])) {
            $cfg['port'] = (int) $tenant['db_port'];
        }
        if (! empty($tenant['db_username'])) {
            $cfg['username'] = (string) $tenant['db_username'];
        }
        if (! empty($tenant['db_password'])) {
            $cfg['password'] = (string) $tenant['db_password'];
        }

        return Database::connect($cfg, false);
    }

    /**
     * Run latest CodeIgniter migrations on a single tenant's database.
     * Temporarily switches 'default' connection so legacy migrations calling Database::connect()
     * also target the tenant database cleanly, then restores the previous connection.
     */
    public static function migrateTenant(array $tenant): void
    {
        $dbConfig = config(Database::class);
        $prevCfg  = $dbConfig->default;

        try {
            self::activateTenant($tenant);
            $tenantDb = Database::connect('default');
            $runner   = Services::migrations(null, $tenantDb, false);
            $runner->setNamespace('App');
            $runner->latest();
        } finally {
            Database::switchTenantDatabase(
                (string) ($prevCfg['database'] ?? 'db_barber'),
                (string) ($prevCfg['hostname'] ?? 'db'),
                (int) ($prevCfg['port'] ?? 3306),
                $prevCfg['username'] ?? null,
                $prevCfg['password'] ?? null
            );
        }
    }

    /**
     * Run latest migrations across ALL registered tenant databases.
     */
    public static function migrateAllTenants(): array
    {
        $model   = new TenantModel();
        $tenants = $model->orderBy('id', 'ASC')->findAll();
        $results = [];

        foreach ($tenants as $t) {
            try {
                self::migrateTenant($t);
                $results[] = ['slug' => $t['slug'], 'db' => $t['db_name'], 'status' => 'ok', 'message' => 'Migrated'];
            } catch (\Throwable $e) {
                $results[] = ['slug' => $t['slug'], 'db' => $t['db_name'], 'status' => 'error', 'message' => $e->getMessage()];
            }
        }

        return $results;
    }
}
