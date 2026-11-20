<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStockMovementsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('stock_movements')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'product_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'batch_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'movement_type'  => ['type' => 'ENUM', 'constraint' => ['in', 'out'], 'default' => 'in'],
                'source'         => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'purchase'],
                'reference_code' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'qty_in'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'qty_out'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'balance_after'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'unit_cost'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'notes'          => ['type' => 'TEXT', 'null' => true],
                'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('product_id');
            $this->forge->addKey('batch_id');
            $this->forge->addKey('source');
            $this->forge->addKey('created_at');
            $this->forge->createTable('stock_movements');
        }
    }

    public function down()
    {
        $this->forge->dropTable('stock_movements', true);
    }
}
