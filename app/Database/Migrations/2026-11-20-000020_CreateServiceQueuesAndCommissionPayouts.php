<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateServiceQueuesAndCommissionPayouts extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('service_queues')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'queue_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                ],
                'queue_type' => [
                    'type'       => 'ENUM',
                    'constraint' => ['walk_in', 'booking'],
                    'default'    => 'walk_in',
                ],
                'customer_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'customer_phone' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ],
                'service_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'barber_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'scheduled_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'status' => [
                    'type'       => 'ENUM',
                    'constraint' => ['waiting', 'in_service', 'completed', 'cancelled'],
                    'default'    => 'waiting',
                ],
                'notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'transaction_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('queue_code');
            $this->forge->addKey('status');
            $this->forge->addKey('scheduled_at');
            $this->forge->addKey('barber_id');
            $this->forge->addKey('created_at');
            $this->forge->createTable('service_queues');
        }

        if (! $this->db->tableExists('barber_commission_payouts')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'payout_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                ],
                'barber_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'period_start' => [
                    'type' => 'DATE',
                ],
                'period_end' => [
                    'type' => 'DATE',
                ],
                'total_services' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'total_commission' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0.00,
                ],
                'payment_method' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'Cash',
                ],
                'paid_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('payout_code');
            $this->forge->addKey('barber_id');
            $this->forge->addKey('paid_at');
            $this->forge->createTable('barber_commission_payouts');
        }
    }

    public function down()
    {
        $this->forge->dropTable('barber_commission_payouts', true);
        $this->forge->dropTable('service_queues', true);
    }
}
