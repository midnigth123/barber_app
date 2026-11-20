<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCrmShiftsVouchersSuppliersTables extends Migration
{
    public function up()
    {
        // 1. customers (CRM & Loyalty)
        if (! $this->db->tableExists('customers')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'customer_code'      => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'               => ['type' => 'VARCHAR', 'constraint' => 120],
                'phone'              => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'email'              => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'haircut_preference' => ['type' => 'TEXT', 'null' => true],
                'points'             => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'total_visits'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'total_spent'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'last_visit_at'      => ['type' => 'DATETIME', 'null' => true],
                'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('customer_code');
            $this->forge->addKey('phone');
            $this->forge->createTable('customers');
        }

        // 2. cashier_shifts (Cash Drawer Reconciliation)
        if (! $this->db->tableExists('cashier_shifts')) {
            $this->forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'shift_code'           => ['type' => 'VARCHAR', 'constraint' => 30],
                'user_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'opened_at'            => ['type' => 'DATETIME'],
                'closed_at'            => ['type' => 'DATETIME', 'null' => true],
                'opening_cash'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'expected_cash'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'actual_cash'          => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
                'cash_difference'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'total_cash_sales'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'total_non_cash_sales' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'total_transactions'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'status'               => ['type' => 'ENUM', 'constraint' => ['open', 'closed'], 'default' => 'open'],
                'notes'                => ['type' => 'TEXT', 'null' => true],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('shift_code');
            $this->forge->addKey('user_id');
            $this->forge->addKey('status');
            $this->forge->createTable('cashier_shifts');
        }

        // 3. vouchers (Promo & Discount Codes)
        if (! $this->db->tableExists('vouchers')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'           => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'           => ['type' => 'VARCHAR', 'constraint' => 120],
                'discount_type'  => ['type' => 'ENUM', 'constraint' => ['percent', 'fixed'], 'default' => 'percent'],
                'discount_value' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'min_purchase'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'max_discount'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
                'usage_limit'    => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'used_count'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'valid_from'     => ['type' => 'DATE', 'null' => true],
                'valid_until'    => ['type' => 'DATE', 'null' => true],
                'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('code');
            $this->forge->createTable('vouchers');
        }

        // 4. suppliers
        if (! $this->db->tableExists('suppliers')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'supplier_code'  => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'           => ['type' => 'VARCHAR', 'constraint' => 120],
                'contact_person' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'phone'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'email'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'address'        => ['type' => 'TEXT', 'null' => true],
                'notes'          => ['type' => 'TEXT', 'null' => true],
                'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('supplier_code');
            $this->forge->createTable('suppliers');
        }

        // 5. Additive integration columns on transactions & product_purchases
        $trxCols = [];
        if (! $this->db->fieldExists('customer_id', 'transactions')) {
            $trxCols['customer_id'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'customer_name'];
        }
        if (! $this->db->fieldExists('voucher_id', 'transactions')) {
            $trxCols['voucher_id'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'discount_amount'];
        }
        if (! $this->db->fieldExists('voucher_code', 'transactions')) {
            $trxCols['voucher_code'] = ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'after' => 'voucher_id'];
        }
        if (! $this->db->fieldExists('shift_id', 'transactions')) {
            $trxCols['shift_id'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'queue_id'];
        }
        if (! $this->db->fieldExists('points_earned', 'transactions')) {
            $trxCols['points_earned'] = ['type' => 'INT', 'constraint' => 11, 'default' => 0, 'after' => 'shift_id'];
        }
        if ($trxCols !== []) {
            $this->forge->addColumn('transactions', $trxCols);
        }

        if (! $this->db->fieldExists('supplier_id', 'product_purchases')) {
            $this->forge->addColumn('product_purchases', [
                'supplier_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'batch_number'],
            ]);
        }

        // 6. Update seeded roles permissions cleanly to include new modules
        $roleUpdates = [
            'admin'   => ['dashboard', 'queues', 'pos', 'shifts', 'customers', 'barbers', 'employees', 'attendance_self', 'services', 'products', 'suppliers', 'vouchers', 'reports_transactions', 'reports', 'users', 'settings'],
            'cashier' => ['dashboard', 'queues', 'pos', 'shifts', 'customers', 'attendance_self', 'reports_transactions'],
            'barber'  => ['dashboard', 'queues', 'barbers', 'attendance_self'],
        ];
        foreach ($roleUpdates as $roleName => $perms) {
            $this->db->table('roles')->where('name', $roleName)->update([
                'permissions' => json_encode($perms),
            ]);
        }
    }

    public function down()
    {
        foreach (['customer_id', 'voucher_id', 'voucher_code', 'shift_id', 'points_earned'] as $col) {
            if ($this->db->fieldExists($col, 'transactions')) {
                $this->forge->dropColumn('transactions', $col);
            }
        }
        if ($this->db->fieldExists('supplier_id', 'product_purchases')) {
            $this->forge->dropColumn('product_purchases', 'supplier_id');
        }
        $this->forge->dropTable('suppliers', true);
        $this->forge->dropTable('vouchers', true);
        $this->forge->dropTable('cashier_shifts', true);
        $this->forge->dropTable('customers', true);
    }
}
