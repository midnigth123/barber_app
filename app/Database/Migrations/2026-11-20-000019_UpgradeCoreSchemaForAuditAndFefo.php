<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpgradeCoreSchemaForAuditAndFefo extends Migration
{
    private function addIndexIfNotExists(string $table, string $indexName, string $columns, bool $unique = false): void
    {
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
        // 1. services: category_id
        if (! $this->db->fieldExists('category_id', 'services')) {
            $this->forge->addColumn('services', [
                'category_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'id',
                ],
            ]);
        }
        $this->addIndexIfNotExists('services', 'idx_services_category_id', '`category_id`');

        // 2. products: min_stock
        if (! $this->db->fieldExists('min_stock', 'products')) {
            $this->forge->addColumn('products', [
                'min_stock' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 5,
                    'after'      => 'stock',
                ],
            ]);
        }

        // 3. product_batches: purchase_id, unit_cost, nullable expired_date, updated_at
        $batchCols = [];
        if (! $this->db->fieldExists('purchase_id', 'product_batches')) {
            $batchCols['purchase_id'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'product_id',
            ];
        }
        if (! $this->db->fieldExists('unit_cost', 'product_batches')) {
            $batchCols['unit_cost'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'qty_remaining',
            ];
        }
        if (! $this->db->fieldExists('updated_at', 'product_batches')) {
            $batchCols['updated_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }
        if ($batchCols !== []) {
            $this->forge->addColumn('product_batches', $batchCols);
        }
        $this->forge->modifyColumn('product_batches', [
            'expired_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
        ]);
        $this->addIndexIfNotExists('product_batches', 'idx_product_batches_expired_date', '`expired_date`');

        // 4. transactions: cashier user_id, subtotal, discount, ppn, paid/change, queue_id, updated_at
        $trxCols = [];
        if (! $this->db->fieldExists('user_id', 'transactions')) {
            $trxCols['user_id'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id',
            ];
        }
        if (! $this->db->fieldExists('subtotal', 'transactions')) {
            $trxCols['subtotal'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'customer_name',
            ];
        }
        if (! $this->db->fieldExists('discount_amount', 'transactions')) {
            $trxCols['discount_amount'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'subtotal',
            ];
        }
        if (! $this->db->fieldExists('ppn_percentage', 'transactions')) {
            $trxCols['ppn_percentage'] = [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => 0.00,
                'after'      => 'discount_amount',
            ];
        }
        if (! $this->db->fieldExists('ppn_amount', 'transactions')) {
            $trxCols['ppn_amount'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'ppn_percentage',
            ];
        }
        if (! $this->db->fieldExists('paid_amount', 'transactions')) {
            $trxCols['paid_amount'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'total_amount',
            ];
        }
        if (! $this->db->fieldExists('change_amount', 'transactions')) {
            $trxCols['change_amount'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'paid_amount',
            ];
        }
        if (! $this->db->fieldExists('queue_id', 'transactions')) {
            $trxCols['queue_id'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'payment_method',
            ];
        }
        if (! $this->db->fieldExists('updated_at', 'transactions')) {
            $trxCols['updated_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }
        if ($trxCols !== []) {
            $this->forge->addColumn('transactions', $trxCols);
        }
        $this->db->query('UPDATE transactions SET subtotal = total_amount, paid_amount = total_amount WHERE subtotal = 0 AND total_amount > 0');
        $this->addIndexIfNotExists('transactions', 'idx_transactions_created_at', '`created_at`');
        $this->addIndexIfNotExists('transactions', 'idx_transactions_status', '`status`');
        $this->addIndexIfNotExists('transactions', 'idx_transactions_user_id', '`user_id`');
        $this->addIndexIfNotExists('transactions', 'uniq_transactions_invoice_code', '`invoice_code`', true);

        // 5. transaction_details: item_name_snapshot, batch_id, unit_cost, commission_rate
        $detailCols = [];
        if (! $this->db->fieldExists('item_name_snapshot', 'transaction_details')) {
            $detailCols['item_name_snapshot'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'item_id',
            ];
        }
        if (! $this->db->fieldExists('batch_id', 'transaction_details')) {
            $detailCols['batch_id'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'item_name_snapshot',
            ];
        }
        if (! $this->db->fieldExists('unit_cost', 'transaction_details')) {
            $detailCols['unit_cost'] = [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
                'after'      => 'price',
            ];
        }
        if (! $this->db->fieldExists('commission_rate', 'transaction_details')) {
            $detailCols['commission_rate'] = [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => 0.00,
                'after'      => 'barber_id',
            ];
        }
        if ($detailCols !== []) {
            $this->forge->addColumn('transaction_details', $detailCols);
        }
        // Backfill shop_revenue and item_name_snapshot for existing rows
        $this->db->query("UPDATE transaction_details SET shop_revenue = GREATEST(0, (price * quantity) - commission_earned) WHERE shop_revenue = 0 AND item_type = 'service'");
        $this->db->query("UPDATE transaction_details SET shop_revenue = (price * quantity) WHERE shop_revenue = 0 AND item_type = 'product'");
        $this->db->query("UPDATE transaction_details td JOIN services s ON td.item_type = 'service' AND td.item_id = s.id SET td.item_name_snapshot = s.service_name WHERE td.item_name_snapshot IS NULL");
        $this->db->query("UPDATE transaction_details td JOIN products p ON td.item_type = 'product' AND td.item_id = p.id SET td.item_name_snapshot = p.product_name WHERE td.item_name_snapshot IS NULL");

        $this->addIndexIfNotExists('transaction_details', 'idx_td_item', '`item_type`, `item_id`');
        $this->addIndexIfNotExists('transaction_details', 'idx_td_barber_id', '`barber_id`');
        $this->addIndexIfNotExists('transaction_details', 'idx_td_batch_id', '`batch_id`');

        // 6. roles: permissions JSON + seed default roles
        if (! $this->db->fieldExists('permissions', 'roles')) {
            $this->forge->addColumn('roles', [
                'permissions' => [
                    'type' => 'TEXT',
                    'null' => true,
                    'after' => 'description',
                ],
            ]);
        }
        $defaultRoles = [
            [
                'name'         => 'admin',
                'display_name' => 'Administrator / Owner',
                'description'  => 'Akses penuh ke seluruh fitur sistem, operasional, inventori, keuangan, dan manajemen pengguna.',
                'permissions'  => json_encode(['dashboard', 'queues', 'pos', 'barbers', 'services', 'products', 'reports', 'users', 'settings']),
            ],
            [
                'name'         => 'cashier',
                'display_name' => 'Kasir',
                'description'  => 'Fokus operasional harian: antrean & booking, transaksi kasir (POS), cetak struk, dan riwayat transaksi.',
                'permissions'  => json_encode(['dashboard', 'queues', 'pos', 'reports_transactions']),
            ],
            [
                'name'         => 'barber',
                'display_name' => 'Barber / Kapster',
                'description'  => 'Melihat antrean layanan, ringkasan performa kerja, dan rekap komisi pribadi secara transparan.',
                'permissions'  => json_encode(['dashboard', 'queues', 'barbers']),
            ],
        ];
        foreach ($defaultRoles as $r) {
            $exists = $this->db->table('roles')->where('name', $r['name'])->get()->getRowArray();
            if (! $exists) {
                $this->db->table('roles')->insert($r);
            } elseif (empty($exists['permissions'])) {
                $this->db->table('roles')->where('id', $exists['id'])->update(['permissions' => $r['permissions']]);
            }
        }

        // 7. Audit columns & indexes for stock_opnames, product_wastes, expenses, activity_logs
        if (! $this->db->fieldExists('user_id', 'stock_opnames')) {
            $this->forge->addColumn('stock_opnames', [
                'user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'id'],
            ]);
        }
        if (! $this->db->fieldExists('user_id', 'product_wastes')) {
            $this->forge->addColumn('product_wastes', [
                'user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'id'],
            ]);
        }
        if (! $this->db->fieldExists('updated_at', 'product_wastes')) {
            $this->forge->addColumn('product_wastes', [
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
        }
        if (! $this->db->fieldExists('user_id', 'expenses')) {
            $this->forge->addColumn('expenses', [
                'user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'id'],
            ]);
        }

        $this->addIndexIfNotExists('expenses', 'idx_expenses_date', '`expense_date`');
        $this->addIndexIfNotExists('product_wastes', 'idx_wastes_date', '`waste_date`');
        $this->addIndexIfNotExists('product_wastes', 'idx_wastes_batch_id', '`batch_id`');
        $this->addIndexIfNotExists('stock_opname_details', 'idx_sod_opname_id', '`opname_id`');
        $this->addIndexIfNotExists('stock_opname_details', 'idx_sod_batch_id', '`batch_id`');
        $this->addIndexIfNotExists('activity_logs', 'idx_logs_created_at', '`created_at`');
        $this->addIndexIfNotExists('activity_logs', 'idx_logs_user_id', '`user_id`');

        // 8. Ensure at least one active admin exists so RBAC activation does not lock out the owner
        $hasAdmin = $this->db->table('users')
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->countAllResults();

        if ($hasAdmin === 0) {
            $firstUser = $this->db->table('users')->orderBy('id', 'ASC')->get(1)->getRowArray();
            if ($firstUser) {
                $this->db->table('users')->where('id', $firstUser['id'])->update([
                    'role'      => 'admin',
                    'is_active' => 1,
                ]);
            }
        }
    }

    public function down()
    {
        // Non-destructive rollback for added columns only
        $drops = [
            'services'            => ['category_id'],
            'products'            => ['min_stock'],
            'product_batches'     => ['purchase_id', 'unit_cost'],
            'transactions'        => ['user_id', 'subtotal', 'discount_amount', 'ppn_percentage', 'ppn_amount', 'paid_amount', 'change_amount', 'queue_id', 'updated_at'],
            'transaction_details' => ['item_name_snapshot', 'batch_id', 'unit_cost', 'commission_rate'],
            'roles'               => ['permissions'],
            'stock_opnames'       => ['user_id'],
            'product_wastes'      => ['user_id', 'updated_at'],
            'expenses'            => ['user_id'],
        ];

        foreach ($drops as $table => $cols) {
            foreach ($cols as $col) {
                if ($this->db->fieldExists($col, $table)) {
                    $this->forge->dropColumn($table, $col);
                }
            }
        }
    }
}
