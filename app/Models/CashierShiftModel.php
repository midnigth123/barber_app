<?php

namespace App\Models;

use CodeIgniter\Model;

class CashierShiftModel extends Model
{
    protected $table         = 'cashier_shifts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'shift_code',
        'user_id',
        'opened_at',
        'closed_at',
        'opening_cash',
        'expected_cash',
        'actual_cash',
        'cash_difference',
        'total_cash_sales',
        'total_non_cash_sales',
        'total_transactions',
        'status',
        'notes',
    ];
}
