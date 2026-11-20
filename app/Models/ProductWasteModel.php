<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductWasteModel extends Model
{
    protected $table            = 'product_wastes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'user_id',
        'waste_code',
        'batch_id',
        'product_id',
        'qty_waste',
        'reason',
        'notes',
        'waste_date',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getFilteredWaste(?string $startDate = null, ?string $endDate = null): array
    {
        $builder = $this->select('product_wastes.*, products.product_name, product_batches.batch_number, product_batches.expired_date, COALESCE(product_batches.unit_cost, 0) as unit_cost, (product_wastes.qty_waste * COALESCE(product_batches.unit_cost, 0)) as estimated_loss')
            ->join('products', 'products.id = product_wastes.product_id', 'left')
            ->join('product_batches', 'product_batches.id = product_wastes.batch_id', 'left');

        if (! empty($startDate)) {
            $builder->where('product_wastes.waste_date >=', $startDate);
        }
        if (! empty($endDate)) {
            $builder->where('product_wastes.waste_date <=', $endDate);
        }

        return $builder->orderBy('product_wastes.waste_date', 'DESC')
            ->orderBy('product_wastes.id', 'DESC')
            ->findAll();
    }
}
