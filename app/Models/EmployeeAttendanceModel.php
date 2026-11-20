<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeAttendanceModel extends Model
{
    protected $table         = 'employee_attendances';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'employee_id',
        'attendance_date',
        'check_in',
        'check_out',
        'status',
        'late_minutes',
        'notes',
        'check_in_photo',
        'check_out_photo',
        'face_match_score',
        'verification_method',
        'recorded_by',
    ];
}
