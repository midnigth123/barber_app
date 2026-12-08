<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPerformanceAndIntegrityIndexes extends Migration
{
    private function addIndexIfNotExists(string $table, string $indexName, string $columns, bool $unique = false): void
    {
        if (! $this->db->tableExists($table)) {
            return;
        }

        $exists = $this->db->query(
            'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        )->getRow();

        if (! $exists) {
            $type = $unique ? 'UNIQUE INDEX' : 'INDEX';
            $this->db->query("ALTER TABLE `{$table}` ADD {$type} `{$indexName}` ({$columns})");
        }
    }

    public function up()
    {
        // High-frequency POS, Shift & Layout queries
        if ($this->db->fieldExists('is_active', 'transactions')) {
            $this->addIndexIfNotExists('transactions', 'idx_transactions_shift_status', '`shift_id`, `status`, `is_active`');
        }
        $this->addIndexIfNotExists('transactions', 'idx_transactions_customer_id', '`customer_id`');
        $this->addIndexIfNotExists('transactions', 'idx_transactions_voucher_id', '`voucher_id`');
        $this->addIndexIfNotExists('transactions', 'idx_transactions_queue_id', '`queue_id`');
        $this->addIndexIfNotExists('cashier_shifts', 'idx_cashier_shifts_user_status', '`user_id`, `status`');

        // Auth & RBAC hot-path queries
        if ($this->db->tableExists('users')) {
            $dupUser = $this->db->query('SELECT username FROM users GROUP BY username HAVING COUNT(*) > 1 LIMIT 1')->getRow();
            $this->addIndexIfNotExists('users', 'idx_users_username', '`username`', $dupUser === null);
            if ($this->db->fieldExists('is_active', 'users')) {
                $this->addIndexIfNotExists('users', 'idx_users_role_active', '`role`, `is_active`');
            }
        }
        if ($this->db->tableExists('roles')) {
            $dupRole = $this->db->query('SELECT name FROM roles GROUP BY name HAVING COUNT(*) > 1 LIMIT 1')->getRow();
            $this->addIndexIfNotExists('roles', 'idx_roles_name', '`name`', $dupRole === null);
        }

        // HR & Payroll hot-path queries
        if ($this->db->fieldExists('is_active', 'employees')) {
            $this->addIndexIfNotExists('employees', 'idx_employees_active', '`is_active`');
        }
        $this->addIndexIfNotExists('employee_payrolls', 'idx_payrolls_period_month', '`period_month`');
        $this->addIndexIfNotExists('employee_payrolls', 'idx_payrolls_status_paid', '`status`, `paid_at`');
        $this->addIndexIfNotExists('employee_overtimes', 'idx_overtimes_emp_status_date', '`employee_id`, `status`, `overtime_date`');

        // Inventory & FEFO hot-path queries
        $this->addIndexIfNotExists('product_batches', 'idx_batches_purchase_id', '`purchase_id`');
        $this->addIndexIfNotExists('product_batches', 'idx_batches_fefo', '`product_id`, `qty_remaining`, `expired_date`');
        $this->addIndexIfNotExists('product_purchases', 'idx_purchases_supplier_id', '`supplier_id`');
        $this->addIndexIfNotExists('product_purchases', 'idx_purchases_status', '`status`');
    }

    public function down()
    {
        $drops = [
            ['transactions', 'idx_transactions_shift_status'],
            ['transactions', 'idx_transactions_customer_id'],
            ['transactions', 'idx_transactions_voucher_id'],
            ['transactions', 'idx_transactions_queue_id'],
            ['cashier_shifts', 'idx_cashier_shifts_user_status'],
            ['users', 'idx_users_username'],
            ['users', 'idx_users_role_active'],
            ['roles', 'idx_roles_name'],
            ['employees', 'idx_employees_active'],
            ['employee_payrolls', 'idx_payrolls_period_month'],
            ['employee_payrolls', 'idx_payrolls_status_paid'],
            ['employee_overtimes', 'idx_overtimes_emp_status_date'],
            ['product_batches', 'idx_batches_purchase_id'],
            ['product_batches', 'idx_batches_fefo'],
            ['product_purchases', 'idx_purchases_supplier_id'],
            ['product_purchases', 'idx_purchases_status'],
        ];

        foreach ($drops as [$table, $idx]) {
            if (! $this->db->tableExists($table)) {
                continue;
            }
            $exists = $this->db->query(
                'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$table, $idx]
            )->getRow();
            if ($exists) {
                $this->db->query("ALTER TABLE `{$table}` DROP INDEX `{$idx}`");
            }
        }
    }
}