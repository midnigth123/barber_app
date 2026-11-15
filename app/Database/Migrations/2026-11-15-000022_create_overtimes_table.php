<?php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOvertimesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'employee_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'date'        => ['type' => 'DATE'],
            'hours'       => ['type' => 'INT', 'constraint' => 3, 'default' => 1],
            'amount'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'description' => ['type' => 'TEXT', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('overtimes');
    }

    public function down()
    {
        $this->forge->dropTable('overtimes');
    }
}