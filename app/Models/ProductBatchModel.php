<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductBatchModel extends Model
{
    protected $table            = 'product_batches';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'product_id',
        'purchase_id',
        'batch_number',
        'qty_initial',
        'qty_remaining',
        'unit_cost',
        'expired_date',
        'created_at',
        'updated_at',
    ];
}
