<?php

namespace App\Models;

use CodeIgniter\Model;

class BarberCommissionPayoutModel extends Model
{
    protected $table            = 'barber_commission_payouts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'payout_code',
        'barber_id',
        'period_start',
        'period_end',
        'total_services',
        'total_commission',
        'payment_method',
        'paid_at',
        'notes',
        'created_by',
    ];
}
