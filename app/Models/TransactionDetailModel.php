<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionDetailModel extends Model
{
    protected $table         = 'transaction_details';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'transaction_id',
        'item_type',
        'item_id',
        'item_name_snapshot',
        'batch_id',
        'price',
        'unit_cost',
        'quantity',
        'barber_id',
        'commission_rate',
        'commission_earned',
        'shop_revenue',
        'is_active',
    ];
}
