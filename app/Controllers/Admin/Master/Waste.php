<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\StockMovementModel;

class Waste extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $wastes = $db->table('product_wastes pw')
            ->select('pw.*, p.product_name, pb.batch_number, pb.expired_date, COALESCE(pb.unit_cost, 0) as unit_cost')
            ->join('products p', 'p.id = pw.product_id', 'left')
            ->join('product_batches pb', 'pb.id = pw.batch_id', 'left')
            ->orderBy('pw.id', 'DESC')
            ->get()
            ->getResultArray();

        // Single query for all batches in true FEFO order; derive non-zero batches in PHP (eliminates duplicate query)
        $allBatches = $db->table('product_batches pb')
            ->select('pb.id as batch_id, pb.batch_number, pb.qty_remaining, pb.expired_date, p.product_name, p.id as product_id')
            ->join('products p', 'p.id = pb.product_id', 'inner')
            ->orderBy('pb.expired_date IS NULL', 'ASC', false)
            ->orderBy('pb.expired_date', 'ASC')
            ->orderBy('pb.id', 'ASC')
            ->get()
            ->getResultArray();

        $batches = array_values(array_filter($allBatches, static fn ($b) => (int) $b['qty_remaining'] > 0));

        return view('admin/products/waste', [
            'title'      => 'Manajemen Waste Produk',
            'wastes'     => $wastes,
            'batches'    => $batches,
            'allBatches' => $allBatches,
        ]);
    }

    public function store()
    {
        $rules = [
            'batch_id'   => 'required|is_natural_no_zero',
            'qty_waste'  => 'required|is_natural_no_zero',
            'reason'     => 'required|min_length[2]|max_length[100]',
            'waste_date' => 'required|valid_date[Y-m-d]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db        = \Config\Database::connect();
        $batchId   = (int) $this->request->getPost('batch_id');
        $qtyWaste  = (int) $this->request->getPost('qty_waste');
        $reason    = trim((string) $this->request->getPost('reason'));
        $notes     = trim((string) ($this->request->getPost('notes') ?? ''));
        $wasteDate = (string) $this->request->getPost('waste_date');

        $db->transBegin();
        try {
            $batch = $db->query('SELECT * FROM product_batches WHERE id = ? FOR UPDATE', [$batchId])->getRowArray();
            if (! $batch) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Batch produk tidak ditemukan.');
            }

            if ($qtyWaste > (int) $batch['qty_remaining']) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Jumlah waste melebihi sisa stok batch (' . (int) $batch['qty_remaining'] . ').');
            }

            $productId = (int) $batch['product_id'];
            // Lock parent product row before summing/updating stock
            $db->query('SELECT id FROM products WHERE id = ? FOR UPDATE', [$productId]);
            $wasteCode = 'WST-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $now       = date('Y-m-d H:i:s');

            $db->table('product_wastes')->insert([
                'user_id'    => session()->get('id'),
                'waste_code' => $wasteCode,
                'batch_id'   => $batchId,
                'product_id' => $productId,
                'qty_waste'  => $qtyWaste,
                'reason'     => $reason,
                'notes'      => $notes ?: null,
                'waste_date' => $wasteDate,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $db->table('product_batches')->where('id', $batchId)->update([
                'qty_remaining' => (int) $batch['qty_remaining'] - $qtyWaste,
                'updated_at'    => $now,
            ]);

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

            StockMovementModel::logMovement(
                $db,
                $productId,
                $batchId,
                'out',
                'waste',
                $wasteCode,
                $qtyWaste,
                $newBalance,
                (float) ($batch['unit_cost'] ?? 0),
                'Barang Keluar (Waste: ' . $reason . ')'
            );

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Gagal menyimpan data waste.');
            }

            $db->transCommit();
            $this->recordLog('Mencatat waste ' . $wasteCode . ' (Batch ' . $batch['batch_number'] . ', qty: ' . $qtyWaste . ', alasan: ' . $reason . ')');

            return redirect()->to('/admin/products/waste')->with('success', 'Data waste berhasil dicatat dan stok gudang disesuaikan.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Waste store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan data waste.');
        }
    }

    public function update($id)
    {
        $id    = (int) $id;
        $rules = [
            'batch_id'   => 'required|is_natural_no_zero',
            'qty_waste'  => 'required|is_natural_no_zero',
            'reason'     => 'required|min_length[2]|max_length[100]',
            'waste_date' => 'required|valid_date[Y-m-d]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/products/waste')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db          = \Config\Database::connect();
        $newBatchId  = (int) $this->request->getPost('batch_id');
        $newQtyWaste = (int) $this->request->getPost('qty_waste');
        $reason      = trim((string) $this->request->getPost('reason'));
        $notes       = trim((string) ($this->request->getPost('notes') ?? ''));
        $wasteDate   = (string) $this->request->getPost('waste_date');

        $db->transBegin();
        try {
            $oldWaste = $db->query('SELECT * FROM product_wastes WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $oldWaste) {
                $db->transRollback();
                return redirect()->to('/admin/products/waste')->with('error', 'Data waste tidak ditemukan.');
            }

            $now      = date('Y-m-d H:i:s');
            $oldBatch = $db->query('SELECT * FROM product_batches WHERE id = ? FOR UPDATE', [(int) $oldWaste['batch_id']])->getRowArray();
            if ($oldBatch) {
                $db->table('product_batches')->where('id', $oldBatch['id'])->update([
                    'qty_remaining' => (int) $oldBatch['qty_remaining'] + (int) $oldWaste['qty_waste'],
                    'updated_at'    => $now,
                ]);
            }

            $newBatch = $db->query('SELECT * FROM product_batches WHERE id = ? FOR UPDATE', [$newBatchId])->getRowArray();
            if (! $newBatch || $newQtyWaste > (int) $newBatch['qty_remaining']) {
                $db->transRollback();
                return redirect()->to('/admin/products/waste')->with('error', 'Batch tidak valid atau jumlah waste melebihi sisa stok tersedia.');
            }

            $db->table('product_batches')->where('id', $newBatchId)->update([
                'qty_remaining' => (int) $newBatch['qty_remaining'] - $newQtyWaste,
                'updated_at'    => $now,
            ]);

            $db->table('product_wastes')->where('id', $id)->update([
                'batch_id'   => $newBatchId,
                'product_id' => (int) $newBatch['product_id'],
                'qty_waste'  => $newQtyWaste,
                'reason'     => $reason,
                'notes'      => $notes ?: null,
                'waste_date' => $wasteDate,
                'updated_at' => $now,
            ]);

            $productIds = array_unique([(int) $oldWaste['product_id'], (int) $newBatch['product_id']]);
            sort($productIds);
            $productBalances = [];
            foreach ($productIds as $prodId) {
                $db->query('SELECT id FROM products WHERE id = ? FOR UPDATE', [$prodId]);
                $sumRow = $db->table('product_batches')
                    ->selectSum('qty_remaining', 'total_stock')
                    ->where('product_id', $prodId)
                    ->get()
                    ->getRowArray();

                $bal                      = (int) ($sumRow['total_stock'] ?? 0);
                $productBalances[$prodId] = $bal;

                $db->table('products')->where('id', $prodId)->update([
                    'stock'      => $bal,
                    'updated_at' => $now,
                ]);
            }

            // Record stock_movements for both reverted old waste & newly applied waste so Kartu Stok stays in sync
            $oldProdId = (int) $oldWaste['product_id'];
            $newProdId = (int) $newBatch['product_id'];
            $oldQty    = (int) $oldWaste['qty_waste'];
            if ($oldBatch && ($oldBatch['id'] != $newBatchId || $oldQty !== $newQtyWaste)) {
                $balanceAfterRevert = ($oldProdId === $newProdId)
                    ? ($productBalances[$oldProdId] + $newQtyWaste)
                    : $productBalances[$oldProdId];
                StockMovementModel::logMovement(
                    $db,
                    $oldProdId,
                    (int) $oldBatch['id'],
                    'in',
                    'waste_revert',
                    $oldWaste['waste_code'],
                    $oldQty,
                    $balanceAfterRevert,
                    (float) ($oldBatch['unit_cost'] ?? 0),
                    'Penyesuaian ubah Waste (pengembalian batch lama)'
                );
                StockMovementModel::logMovement(
                    $db,
                    $newProdId,
                    $newBatchId,
                    'out',
                    'waste',
                    $oldWaste['waste_code'],
                    $newQtyWaste,
                    $productBalances[$newProdId],
                    (float) ($newBatch['unit_cost'] ?? 0),
                    'Penyesuaian ubah Waste (' . $reason . ')'
                );
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/admin/products/waste')->with('error', 'Gagal memperbarui data waste.');
            }

            $db->transCommit();
            $this->recordLog('Memperbarui waste ' . $oldWaste['waste_code'] . ' (qty baru: ' . $newQtyWaste . ')');

            return redirect()->to('/admin/products/waste')->with('success', 'Data waste berhasil diperbarui dan stok disesuaikan.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Waste update error: ' . $e->getMessage());
            return redirect()->to('/admin/products/waste')->with('error', 'Terjadi kesalahan saat memperbarui data waste.');
        }
    }

    public function delete($id)
    {
        $id = (int) $id;
        $db = \Config\Database::connect();

        $db->transBegin();
        try {
            $waste = $db->query('SELECT * FROM product_wastes WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $waste) {
                $db->transRollback();
                return redirect()->to('/admin/products/waste')->with('error', 'Data waste tidak ditemukan.');
            }

            $now   = date('Y-m-d H:i:s');
            $batch = $db->query('SELECT * FROM product_batches WHERE id = ? FOR UPDATE', [(int) $waste['batch_id']])->getRowArray();
            if ($batch) {
                $db->table('product_batches')->where('id', $batch['id'])->update([
                    'qty_remaining' => (int) $batch['qty_remaining'] + (int) $waste['qty_waste'],
                    'updated_at'    => $now,
                ]);

                $sumRow = $db->table('product_batches')
                    ->selectSum('qty_remaining', 'total_stock')
                    ->where('product_id', (int) $waste['product_id'])
                    ->get()
                    ->getRowArray();
                $newBalance = (int) ($sumRow['total_stock'] ?? 0);

                $db->table('products')->where('id', (int) $waste['product_id'])->update([
                    'stock'      => $newBalance,
                    'updated_at' => $now,
                ]);

                StockMovementModel::logMovement(
                    $db,
                    (int) $waste['product_id'],
                    (int) $waste['batch_id'],
                    'in',
                    'waste_revert',
                    $waste['waste_code'],
                    (int) $waste['qty_waste'],
                    $newBalance,
                    (float) ($batch['unit_cost'] ?? 0),
                    'Pengembalian stok dari penghapusan catatan Waste'
                );
            }

            $db->table('product_wastes')->where('id', $id)->delete();

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/admin/products/waste')->with('error', 'Gagal menghapus data waste.');
            }

            $db->transCommit();
            $this->recordLog('Menghapus waste ' . $waste['waste_code'] . ' dan mengembalikan ' . $waste['qty_waste'] . ' pcs ke stok');

            return redirect()->to('/admin/products/waste')->with('success', 'Data waste berhasil dihapus dan stok dikembalikan.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Waste delete error: ' . $e->getMessage());
            return redirect()->to('/admin/products/waste')->with('error', 'Terjadi kesalahan saat menghapus data waste.');
        }
    }
}
