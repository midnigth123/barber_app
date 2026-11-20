<?php

namespace App\Models;

use CodeIgniter\Model;

class StockOpnameReportModel extends Model
{
    protected $table            = 'stock_opname_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'opname_id',
        'batch_id',
        'system_stock',
        'physical_stock',
        'difference',
    ];

    public function getFilteredStockOpname(?string $startDate = null, ?string $endDate = null): array
    {
        $builder = $this->select('stock_opname_details.*, stock_opnames.opname_code, stock_opnames.start_date as opname_date, stock_opnames.end_date, stock_opnames.notes, stock_opnames.status as opname_status, products.product_name, product_batches.batch_number, product_batches.unit_cost')
            ->join('stock_opnames', 'stock_opnames.id = stock_opname_details.opname_id', 'inner')
            ->join('product_batches', 'product_batches.id = stock_opname_details.batch_id', 'left')
            ->join('products', 'products.id = product_batches.product_id', 'left')
            ->where('stock_opnames.status', 'completed');

        if (! empty($startDate)) {
            $builder->where('stock_opnames.start_date >=', $startDate . ' 00:00:00');
        }
        if (! empty($endDate)) {
            $builder->where('stock_opnames.start_date <=', $endDate . ' 23:59:59');
        }

        return $builder->orderBy('stock_opnames.start_date', 'DESC')
            ->orderBy('stock_opname_details.id', 'DESC')
            ->findAll();
    }
}
