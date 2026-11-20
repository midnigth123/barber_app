<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSaasTenantsTable extends Migration
{
    public function up()
    {
        // 1. Central SaaS tenants registry (used on Landlord DB)
        if (! $this->db->tableExists('tenants')) {
            $this->forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tenant_code'          => ['type' => 'VARCHAR', 'constraint' => 30],
                'slug'                 => ['type' => 'VARCHAR', 'constraint' => 60],
                'name'                 => ['type' => 'VARCHAR', 'constraint' => 150],
                'owner_name'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'owner_email'          => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'phone'                => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'db_hostname'          => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'db'],
                'db_port'              => ['type' => 'INT', 'constraint' => 5, 'default' => 3306],
                'db_name'              => ['type' => 'VARCHAR', 'constraint' => 100],
                'db_username'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'db_password'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'plan'                 => ['type' => 'ENUM', 'constraint' => ['starter', 'pro', 'enterprise'], 'default' => 'pro'],
                'max_users'            => ['type' => 'INT', 'constraint' => 11, 'default' => 10],
                'max_products'         => ['type' => 'INT', 'constraint' => 11, 'default' => 500],
                'status'               => ['type' => 'ENUM', 'constraint' => ['active', 'trial', 'suspended'], 'default' => 'active'],
                'trial_ends_at'        => ['type' => 'DATE', 'null' => true],
                'subscription_ends_at' => ['type' => 'DATE', 'null' => true],
                'is_default'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('tenant_code');
            $this->forge->addUniqueKey('slug');
            $this->forge->addUniqueKey('db_name');
            $this->forge->addKey('status');
            $this->forge->createTable('tenants');
        }

        // 2. Add is_superadmin flag on users
        if (! $this->db->fieldExists('is_superadmin', 'users')) {
            $this->forge->addColumn('users', [
                'is_superadmin' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'role',
                ],
            ]);
        }

        // 3. Seed primary landlord DB as the Default Tenant (only when migrating Landlord DB)
        $currentDbName = $this->db->getDatabase();
        $landlordDb    = config(\Config\Database::class)->landlord['database'] ?? 'db_barber';

        if ($currentDbName === $landlordDb) {
            $exists = $this->db->table('tenants')->where('slug', 'default')->get()->getRowArray();
            if (! $exists) {
                $shop = $this->db->tableExists('shop_settings')
                    ? $this->db->table('shop_settings')->where('id', 1)->get()->getRowArray()
                    : null;

                $this->db->table('tenants')->insert([
                    'tenant_code' => 'TNT-DEFAULT',
                    'slug'        => 'default',
                    'name'        => $shop['shop_name'] ?? 'Barbershop Pusat',
                    'owner_name'  => 'Owner Utama',
                    'phone'       => $shop['phone'] ?? null,
                    'db_hostname' => config(\Config\Database::class)->landlord['hostname'] ?? 'db',
                    'db_port'     => (int) (config(\Config\Database::class)->landlord['port'] ?? 3306),
                    'db_name'     => $landlordDb,
                    'plan'        => 'enterprise',
                    'max_users'   => 999,
                    'max_products'=> 9999,
                    'status'      => 'active',
                    'is_default'  => 1,
                    'created_at'  => date('Y-m-d H:i:s'),
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
            }

            // Promote primary admin user on Landlord DB to Superadmin
            $hasSuper = $this->db->table('users')->where('is_superadmin', 1)->countAllResults();
            if ($hasSuper === 0) {
                $firstAdmin = $this->db->table('users')->where('role', 'admin')->orderBy('id', 'ASC')->get(1)->getRowArray();
                if ($firstAdmin) {
                    $this->db->table('users')->where('id', $firstAdmin['id'])->update(['is_superadmin' => 1]);
                }
            }
        }

        // 4. Synchronize fine-grained role permissions aligned to all existing modules
        if ($this->db->tableExists('roles') && $this->db->fieldExists('permissions', 'roles')) {
            $fineGrained = [
                'admin' => [
                    'dashboard', 'queues', 'pos', 'shifts', 'customers', 'barbers',
                    'attendance_self', 'employees', 'overtime', 'payroll',
                    'services', 'products', 'stock_card', 'receiving', 'stock_opname', 'waste', 'expenses', 'suppliers', 'vouchers',
                    'reports_transactions', 'reports_finance', 'reports_inventory',
                    'users', 'settings',
                ],
                'cashier' => [
                    'dashboard', 'queues', 'pos', 'shifts', 'customers', 'attendance_self', 'reports_transactions',
                ],
                'barber' => [
                    'dashboard', 'queues', 'barbers', 'attendance_self',
                ],
            ];
            foreach ($fineGrained as $roleName => $perms) {
                $this->db->table('roles')->where('name', $roleName)->update([
                    'permissions' => json_encode($perms),
                ]);
            }
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('is_superadmin', 'users')) {
            $this->forge->dropColumn('users', 'is_superadmin');
        }
        $this->forge->dropTable('tenants', true);
    }
}
