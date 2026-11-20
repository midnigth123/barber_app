<?php
<<<<<<< HEAD

=======
>>>>>>> 446ab6162070efaa5b945140b50e3d963df513ce
namespace App\Models;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
<<<<<<< HEAD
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
=======
    protected $table            = 'employees';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = ['name', 'phone', 'position', 'status'];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
>>>>>>> 446ab6162070efaa5b945140b50e3d963df513ce
