<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeePayrollModel extends Model
{
    protected $table         = 'employee_payrolls';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'payroll_code',
        'employee_id',
        'period_month',
        'period_start',
        'period_end',
        'present_days',
        'late_days',
        'absent_days',
        'base_salary',
        'allowance',
        'commission_amount',
        'overtime_amount',
        'bonus_amount',
        'deduction_amount',
        'net_salary',
        'payment_method',
        'status',
        'paid_at',
        'notes',
        'created_by',
    ];
}
