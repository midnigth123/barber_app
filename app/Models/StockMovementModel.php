<?php

namespace App\Models;

use CodeIgniter\Model;

class StockMovementModel extends Model
{
    protected $table         = 'stock_movements';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'product_id',
        'batch_id',
        'movement_type',
        'source',
        'reference_code',
        'qty_in',
        'qty_out',
        'balance_after',
        'unit_cost',
        'notes',
        'user_id',
        'created_at',
    ];

    public const SOURCE_LABELS = [
        'csv_import'   => 'Import CSV Master Barang',
        'purchase'     => 'Penerimaan (Restock)',
        'pos_sale'     => 'Penjualan POS',
        'pos_void'     => 'Void / Batal Transaksi',
        'stock_opname' => 'Penyesuaian Stok Opname',
        'waste'        => 'Produk Rusak / Waste',
        'waste_revert' => 'Pembatalan / Hapus Waste',
    ];

    /**
     * Record a single stock card movement using the given DB connection (safe inside transactions).
     */
    public static function logMovement(
        \CodeIgniter\Database\BaseConnection $db,
        int $productId,
        ?int $batchId,
        string $movementType,
        string $source,
        ?string $referenceCode,
        int $qty,
        int $balanceAfter,
        float $unitCost = 0.0,
        ?string $notes = null,
        ?int $userId = null
    ): void {
        if ($qty <= 0) {
            return;
        }

        $isIn = strtolower($movementType) === 'in';
        $db->table('stock_movements')->insert([
            'product_id'     => $productId,
            'batch_id'       => $batchId,
            'movement_type'  => $isIn ? 'in' : 'out',
            'source'         => $source,
            'reference_code' => $referenceCode,
            'qty_in'         => $isIn ? $qty : 0,
            'qty_out'        => $isIn ? 0 : $qty,
            'balance_after'  => max(0, $balanceAfter),
            'unit_cost'      => max(0, $unitCost),
            'notes'          => $notes,
            'user_id'        => $userId ?? session()->get('id'),
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
    }
}
