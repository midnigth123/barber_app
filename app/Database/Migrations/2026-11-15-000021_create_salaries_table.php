<?php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSalariesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'employee_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'month_year'  => ['type' => 'VARCHAR', 'constraint' => 7], // Format: YYYY-MM
            'base_salary' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'commission'  => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'bonus'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'deduction'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_pay'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'status'      => ['type' => 'ENUM', 'constraint' => ['Pending', 'Paid'], 'default' => 'Pending'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('salaries');
    }

    public function down()
    {
        $this->forge->dropTable('salaries');
    }
}