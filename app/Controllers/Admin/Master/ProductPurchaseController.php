<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\StockMovementModel;

class ProductPurchaseController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $purchases = $db->table('product_purchases')
            ->select('product_purchases.*, products.product_name, users.name as created_by_name')
            ->join('products', 'products.id = product_purchases.product_id', 'left')
            ->join('users', 'users.id = product_purchases.user_id', 'left')
            ->orderBy('product_purchases.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $products = $db->table('products')
            ->where('is_active', 1)
            ->orderBy('product_name', 'ASC')
            ->get()
            ->getResultArray();

        $suppliers = $db->table('suppliers')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/products/purchases', [
            'title'     => 'Penerimaan Produk (Restock)',
            'purchases' => $purchases,
            'products'  => $products,
            'suppliers' => $suppliers,
        ]);
    }

    public function store()
    {
        $rules = [
            'product_id'     => 'required|is_natural_no_zero',
            'qty_received'   => 'required|is_natural_no_zero',
            'purchase_price' => 'required|decimal|greater_than_equal_to[0]',
            'supplier_name'  => 'permit_empty|max_length[100]',
            'invoice_number' => 'permit_empty|max_length[50]',
            'expired_date'   => 'permit_empty|valid_date[Y-m-d]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/products/receiving')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db        = \Config\Database::connect();
        $productId = (int) $this->request->getPost('product_id');
        $product   = $db->table('products')->where('id', $productId)->where('is_active', 1)->get()->getRowArray();

        if (! $product) {
            return redirect()->to('/admin/products/receiving')->with('error', 'Produk tidak ditemukan atau tidak aktif.');
        }

        $qtyReceived   = (int) $this->request->getPost('qty_received');
        $purchasePrice = $this->parseAmountInput($this->request->getPost('purchase_price'));
        $supplierId    = (int) ($this->request->getPost('supplier_id') ?? 0);
        $supplierName  = trim((string) $this->request->getPost('supplier_name'));
        if ($supplierId > 0) {
            $supRow = $db->table('suppliers')->where('id', $supplierId)->get()->getRowArray();
            if ($supRow) {
                $supplierName = $supRow['name'];
            } else {
                $supplierId = 0;
            }
        }
        $invoiceNumber = trim((string) $this->request->getPost('invoice_number'));
        $expiredDate   = $this->sanitizeDate($this->request->getPost('expired_date'));
        $notes         = trim((string) $this->request->getPost('notes'));

        $batchNumber = 'BAT-' . $productId . '-' . date('Ym') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $now         = date('Y-m-d H:i:s');

        $db->table('product_purchases')->insert([
            'invoice_number' => $invoiceNumber ?: null,
            'batch_number'   => $batchNumber,
            'supplier_id'    => $supplierId > 0 ? $supplierId : null,
            'supplier_name'  => $supplierName ?: null,
            'product_id'     => $productId,
            'qty_received'   => $qtyReceived,
            'purchase_price' => $purchasePrice,
            'expired_date'   => $expiredDate,
            'user_id'        => session()->get('id'),
            'notes'          => $notes ?: null,
            'status'         => 'pending',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        $this->recordLog('Mencatat restock pending "' . $product['product_name'] . '" qty ' . $qtyReceived . ' (Batch: ' . $batchNumber . ')');

        return redirect()->to('/admin/products/receiving')->with('success', 'Penerimaan berhasil dicatat dengan No. Batch: ' . $batchNumber);
    }

    public function confirm($id)
    {
        $id = (int) $id;
        $db = \Config\Database::connect();

        $db->transBegin();
        try {
            // Lock purchase row to prevent double confirmation race condition
            $purchase = $db->query('SELECT * FROM product_purchases WHERE id = ? FOR UPDATE', [$id])->getRowArray();

            if (! $purchase) {
                $db->transRollback();
                return redirect()->to('/admin/products/receiving')->with('error', 'Data penerimaan tidak ditemukan.');
            }

            if ($purchase['status'] === 'confirmed') {
                $db->transRollback();
                return redirect()->to('/admin/products/receiving')->with('error', 'Penerimaan ini sudah dikonfirmasi sebelumnya.');
            }

            $productId   = (int) $purchase['product_id'];
            $qtyReceived = (int) $purchase['qty_received'];
            $unitCost    = (float) ($purchase['purchase_price'] ?? 0);
            $batchNumber = $purchase['batch_number'];
            $expiredDate = $purchase['expired_date'] ?: null;
            $now         = date('Y-m-d H:i:s');

            $product = $db->query('SELECT * FROM products WHERE id = ? FOR UPDATE', [$productId])->getRowArray();
            if (! $product || (int) ($product['is_active'] ?? 0) !== 1) {
                $db->transRollback();
                return redirect()->to('/admin/products/receiving')->with('error', 'Produk terkait sudah tidak ditemukan atau dinonaktifkan.');
            }

            // Preserve legacy batchless stock into a LEG-* batch so SUM(product_batches) does not wipe it
            $existingBatches = (int) $db->table('product_batches')->where('product_id', $productId)->countAllResults();
            if ($existingBatches === 0 && (int) $product['stock'] > 0) {
                $db->table('product_batches')->insert([
                    'product_id'    => $productId,
                    'batch_number'  => 'LEG-' . $productId . '-' . date('Ymd'),
                    'qty_initial'   => (int) $product['stock'],
                    'qty_remaining' => (int) $product['stock'],
                    'unit_cost'     => $unitCost,
                    'expired_date'  => null,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }

            // 1. Confirm purchase
            $db->table('product_purchases')->where('id', $id)->update([
                'status'     => 'confirmed',
                'updated_at' => $now,
            ]);

            // 2. Insert FEFO batch with purchase link & unit cost
            $db->table('product_batches')->insert([
                'product_id'    => $productId,
                'purchase_id'   => $id,
                'batch_number'  => $batchNumber,
                'qty_initial'   => $qtyReceived,
                'qty_remaining' => $qtyReceived,
                'unit_cost'     => $unitCost,
                'expired_date'  => $expiredDate,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $batchId = (int) $db->insertID();

            // 3. Recompute product total stock from active batches for guaranteed consistency
            $sumRow = $db->table('product_batches')
                ->selectSum('qty_remaining', 'total_stock')
                ->where('product_id', $productId)
                ->get()
                ->getRowArray();
            $newBalance = (int) ($sumRow['total_stock'] ?? 0);

            $db->table('products')->where('id', $productId)->update([
                'stock'      => $newBalance,
                'updated_at' => $now,
            ]);

            // 4. Record Kartu Stok (Barang Masuk - Restock)
            StockMovementModel::logMovement(
                $db,
                $productId,
                $batchId,
                'in',
                'purchase',
                $purchase['invoice_number'] ?: $batchNumber,
                $qtyReceived,
                $newBalance,
                $unitCost,
                'Barang Masuk dari Penerimaan (Restock) - Batch ' . $batchNumber
            );

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/admin/products/receiving')->with('error', 'Gagal mengkonfirmasi penerimaan.');
            }

            $db->transCommit();
            $this->recordLog('Konfirmasi restock "' . $product['product_name'] . '" +' . $qtyReceived . ' pcs (Batch: ' . $batchNumber . ')');

            return redirect()->to('/admin/products/receiving')->with('success', 'Penerimaan dikonfirmasi! Batch FEFO aktif dan stok bertambah.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'ProductPurchase confirm error: ' . $e->getMessage());
            return redirect()->to('/admin/products/receiving')->with('error', 'Terjadi kesalahan saat mengkonfirmasi penerimaan.');
        }
    }
}
