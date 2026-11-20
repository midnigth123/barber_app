<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
    protected $table         = 'employees';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id',
        'employee_code',
        'name',
        'position',
        'phone',
        'join_date',
        'base_salary',
        'allowance',
        'shift_start',
        'shift_end',
        'late_penalty_per_day',
        'absent_penalty_per_day',
        'overtime_rate_per_hour',
        'is_active',
        'face_descriptor',
        'face_photo',
        'face_enrolled_at',
    ];
}
