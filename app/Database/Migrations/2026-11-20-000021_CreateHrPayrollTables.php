<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHrPayrollTables extends Migration
{
    public function up()
    {
        // 1. employees
        if (! $this->db->tableExists('employees')) {
            $this->forge->addField([
                'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'user_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'employee_code'          => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'                   => ['type' => 'VARCHAR', 'constraint' => 120],
                'position'               => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Kapster / Barber'],
                'phone'                  => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'join_date'              => ['type' => 'DATE', 'null' => true],
                'base_salary'            => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'allowance'              => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'shift_start'            => ['type' => 'TIME', 'default' => '09:00:00'],
                'shift_end'              => ['type' => 'TIME', 'default' => '18:00:00'],
                'late_penalty_per_day'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 10000.00],
                'absent_penalty_per_day' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 50000.00],
                'overtime_rate_per_hour' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 20000.00],
                'is_active'              => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'             => ['type' => 'DATETIME', 'null' => true],
                'updated_at'             => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('employee_code');
            $this->forge->addUniqueKey('user_id');
            $this->forge->createTable('employees');
        }

        // 2. employee_attendances
        if (! $this->db->tableExists('employee_attendances')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'employee_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'attendance_date' => ['type' => 'DATE'],
                'check_in'        => ['type' => 'TIME', 'null' => true],
                'check_out'       => ['type' => 'TIME', 'null' => true],
                'status'          => ['type' => 'ENUM', 'constraint' => ['present', 'late', 'permit', 'sick', 'absent'], 'default' => 'present'],
                'late_minutes'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'notes'           => ['type' => 'TEXT', 'null' => true],
                'recorded_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['employee_id', 'attendance_date']);
            $this->forge->addKey('attendance_date');
            $this->forge->addKey('status');
            $this->forge->createTable('employee_attendances');
        }

        // 3. employee_overtimes
        if (! $this->db->tableExists('employee_overtimes')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'employee_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'overtime_date' => ['type' => 'DATE'],
                'hours'         => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 1.00],
                'rate_per_hour' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'total_pay'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'reason'        => ['type' => 'TEXT', 'null' => true],
                'status'        => ['type' => 'ENUM', 'constraint' => ['pending', 'approved', 'rejected'], 'default' => 'pending'],
                'approved_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('employee_id');
            $this->forge->addKey('overtime_date');
            $this->forge->addKey('status');
            $this->forge->createTable('employee_overtimes');
        }

        // 4. employee_payrolls
        if (! $this->db->tableExists('employee_payrolls')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'payroll_code'      => ['type' => 'VARCHAR', 'constraint' => 30],
                'employee_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'period_month'      => ['type' => 'VARCHAR', 'constraint' => 7],
                'period_start'      => ['type' => 'DATE'],
                'period_end'        => ['type' => 'DATE'],
                'present_days'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'late_days'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'absent_days'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'base_salary'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'allowance'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'commission_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'overtime_amount'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'bonus_amount'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'deduction_amount'  => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'net_salary'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
                'payment_method'    => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Cash'],
                'status'            => ['type' => 'ENUM', 'constraint' => ['draft', 'paid'], 'default' => 'draft'],
                'paid_at'           => ['type' => 'DATETIME', 'null' => true],
                'notes'             => ['type' => 'TEXT', 'null' => true],
                'created_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('payroll_code');
            $this->forge->addUniqueKey(['employee_id', 'period_month']);
            $this->forge->addKey('status');
            $this->forge->addKey('paid_at');
            $this->forge->createTable('employee_payrolls');
        }
    }

    public function down()
    {
        $this->forge->dropTable('employee_payrolls', true);
        $this->forge->dropTable('employee_overtimes', true);
        $this->forge->dropTable('employee_attendances', true);
        $this->forge->dropTable('employees', true);
    }
}
