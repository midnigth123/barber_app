<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeOvertimeModel extends Model
{
    protected $table         = 'employee_overtimes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'employee_id',
        'overtime_date',
        'hours',
        'rate_per_hour',
        'total_pay',
        'reason',
        'status',
        'approved_by',
    ];
}
