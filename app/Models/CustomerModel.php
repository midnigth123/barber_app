<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomerModel extends Model
{
    protected $table         = 'customers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'customer_code',
        'name',
        'phone',
        'email',
        'haircut_preference',
        'points',
        'total_visits',
        'total_spent',
        'last_visit_at',
        'is_active',
    ];
}
