<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionModel extends Model
{
    protected $table         = 'transactions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'user_id',
        'invoice_code',
        'customer_name',
        'customer_id',
        'subtotal',
        'discount_amount',
        'voucher_id',
        'voucher_code',
        'ppn_percentage',
        'ppn_amount',
        'total_amount',
        'paid_amount',
        'change_amount',
        'payment_method',
        'queue_id',
        'shift_id',
        'points_earned',
        'status',
        'cancellation_reason',
        'is_active',
        'created_at',
        'updated_at',
    ];
}
