<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFaceRecognitionToAttendance extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('employees')) {
            $empFields = [];
            if (! $this->db->fieldExists('face_descriptor', 'employees')) {
                $empFields['face_descriptor'] = [
                    'type' => 'LONGTEXT',
                    'null' => true,
                    'after' => 'is_active',
                ];
            }
            if (! $this->db->fieldExists('face_photo', 'employees')) {
                $empFields['face_photo'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'is_active',
                ];
            }
            if (! $this->db->fieldExists('face_enrolled_at', 'employees')) {
                $empFields['face_enrolled_at'] = [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'is_active',
                ];
            }
            if ($empFields !== []) {
                $this->forge->addColumn('employees', $empFields);
            }
        }

        if ($this->db->tableExists('employee_attendances')) {
            $attFields = [];
            if (! $this->db->fieldExists('check_in_photo', 'employee_attendances')) {
                $attFields['check_in_photo'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'notes',
                ];
            }
            if (! $this->db->fieldExists('check_out_photo', 'employee_attendances')) {
                $attFields['check_out_photo'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'notes',
                ];
            }
            if (! $this->db->fieldExists('face_match_score', 'employee_attendances')) {
                $attFields['face_match_score'] = [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'null'       => true,
                    'after'      => 'notes',
                ];
            }
            if (! $this->db->fieldExists('verification_method', 'employee_attendances')) {
                $attFields['verification_method'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'face_scan',
                    'null'       => false,
                    'after'      => 'notes',
                ];
            }
            if ($attFields !== []) {
                $this->forge->addColumn('employee_attendances', $attFields);
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('employees')) {
            foreach (['face_descriptor', 'face_photo', 'face_enrolled_at'] as $col) {
                if ($this->db->fieldExists($col, 'employees')) {
                    $this->forge->dropColumn('employees', $col);
                }
            }
        }

        if ($this->db->tableExists('employee_attendances')) {
            foreach (['check_in_photo', 'check_out_photo', 'face_match_score', 'verification_method'] as $col) {
                if ($this->db->fieldExists($col, 'employee_attendances')) {
                    $this->forge->dropColumn('employee_attendances', $col);
                }
            }
        }
    }
}
