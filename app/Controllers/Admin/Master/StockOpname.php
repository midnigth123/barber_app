<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\StockMovementModel;

class StockOpname extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $opnameList = $db->table('stock_opnames so')
            ->select('so.*, users.name as created_by_name')
            ->join('users', 'users.id = so.user_id', 'left')
            ->orderBy('so.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/products/stock_opname', [
            'title'      => 'Manajemen Stok Opname',
            'opnameList' => $opnameList,
        ]);
    }

    public function start()
    {
        $db = \Config\Database::connect();

        // Prevent creating multiple concurrent open opname sessions
        $inProgress = $db->table('stock_opnames')
            ->select('id, opname_code')
            ->where('status', 'progress')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if ($inProgress) {
            return redirect()->to('/admin/products/stock-opname/process/' . (int) $inProgress['id'])
                ->with('error', 'Masih ada sesi stok opname berjalan (' . $inProgress['opname_code'] . '). Selesaikan sesi ini terlebih dahulu.');
        }

        $today      = date('Ymd');
        $opnameCode = 'OPN-' . $today . '-' . strtoupper(bin2hex(random_bytes(4)));
        $now        = date('Y-m-d H:i:s');

        $db->table('stock_opnames')->insert([
            'user_id'     => session()->get('id'),
            'opname_code' => $opnameCode,
            'start_date'  => $now,
            'status'      => 'progress',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $opnameId = (int) $db->insertID();
        $this->recordLog('Memulai sesi stok opname baru: ' . $opnameCode);

        return redirect()->to('/admin/products/stock-opname/process/' . $opnameId);
    }

    public function process($opnameId)
    {
        $opnameId      = (int) $opnameId;
        $db            = \Config\Database::connect();
        $opnameSession = $db->table('stock_opnames')->where('id', $opnameId)->get()->getRowArray();

        if (! $opnameSession) {
            return redirect()->to('/admin/products/stock-opname')->with('error', 'Sesi stok opname tidak ditemukan.');
        }

        if ($opnameSession['status'] === 'completed') {
            return redirect()->to('/admin/products/stock-opname')->with('error', 'Sesi stok opname ini sudah selesai dan tidak dapat diubah lagi.');
        }

        // Single query for active products & single query for all batches (eliminates N+1)
        $products = $db->table('products')
            ->select('id as product_id, product_name, stock as total_stock')
            ->where('is_active', 1)
            ->orderBy('product_name', 'ASC')
            ->get()
            ->getResultArray();

        // Only load non-empty batches of active products in true FEFO order (prevents max_input_vars truncation)
        $activeProductIds = array_map(static fn ($p) => (int) $p['product_id'], $products);
        $allBatches       = [];
        if ($activeProductIds !== []) {
            $allBatches = $db->table('product_batches')
                ->select('id, product_id, batch_number, qty_remaining, expired_date')
                ->whereIn('product_id', $activeProductIds)
                ->where('qty_remaining >', 0)
                ->orderBy('expired_date IS NULL', 'ASC', false)
                ->orderBy('expired_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        }

        $batchesByProduct = [];
        foreach ($allBatches as $batch) {
            $batchesByProduct[$batch['product_id']][] = $batch;
        }

        foreach ($products as &$product) {
            $product['batches'] = $batchesByProduct[$product['product_id']] ?? [];
        }
        unset($product);

        return view('admin/products/stock_opname_create', [
            'title'         => 'Proses Stok Opname',
            'opnameSession' => $opnameSession,
            'products'      => $products,
        ]);
    }

    public function store($opnameId)
    {
        $opnameId   = (int) $opnameId;
        $db         = \Config\Database::connect();
        $opnameData = $this->request->getPost('opname');
        $notes      = trim((string) ($this->request->getPost('notes') ?? ''));

        if (! is_array($opnameData) || $opnameData === []) {
            return redirect()->back()->with('error', 'Tidak ada data stok fisik yang dikirim.');
        }

        $db->transBegin();
        try {
            $sessionRow = $db->query('SELECT * FROM stock_opnames WHERE id = ? FOR UPDATE', [$opnameId])->getRowArray();
            if (! $sessionRow) {
                $db->transRollback();
                return redirect()->to('/admin/products/stock-opname')->with('error', 'Sesi stok opname tidak ditemukan.');
            }
            if ($sessionRow['status'] === 'completed') {
                $db->transRollback();
                return redirect()->to('/admin/products/stock-opname')->with('error', 'Sesi stok opname sudah diselesaikan sebelumnya.');
            }

            $affectedProductIds = [];
            $movementQueue      = [];
            $now                = date('Y-m-d H:i:s');

            // Sort batch IDs ascending to guarantee canonical lock order and prevent deadlocks
            ksort($opnameData, SORT_NUMERIC);

            foreach ($opnameData as $batchId => $data) {
                $batchId = (int) $batchId;
                if (! isset($data['physical_stock']) || $data['physical_stock'] === '') {
                    continue;
                }
                if (! is_numeric($data['physical_stock']) || (int) $data['physical_stock'] < 0) {
                    $db->transRollback();
                    return redirect()->back()->with('error', 'Stok fisik harus berupa angka bulat non-negatif.');
                }
                $physicalStock = (int) $data['physical_stock'];

                $batch = $db->query('SELECT * FROM product_batches WHERE id = ? FOR UPDATE', [$batchId])->getRowArray();
                if (! $batch) {
                    continue;
                }

                $productId   = (int) $batch['product_id'];
                $systemStock = (int) $batch['qty_remaining'];
                $difference  = $physicalStock - $systemStock;

                $existingDetail = $db->table('stock_opname_details')
                    ->where('opname_id', $opnameId)
                    ->where('batch_id', $batchId)
                    ->get()
                    ->getRowArray();

                $detailPayload = [
                    'opname_id'      => $opnameId,
                    'batch_id'       => $batchId,
                    'system_stock'   => $systemStock,
                    'physical_stock' => $physicalStock,
                    'difference'     => $difference,
                ];

                if ($existingDetail) {
                    $db->table('stock_opname_details')->where('id', $existingDetail['id'])->update($detailPayload);
                } else {
                    $db->table('stock_opname_details')->insert($detailPayload);
                }

                // Only update batch & product stock when there is an actual difference
                if ($difference !== 0) {
                    $db->table('product_batches')->where('id', $batchId)->update([
                        'qty_remaining' => $physicalStock,
                        'updated_at'    => $now,
                    ]);

                    $affectedProductIds[$productId] = true;
                    $movementQueue[] = [
                        'product_id' => $productId,
                        'batch_id'   => $batchId,
                        'type'       => $difference > 0 ? 'in' : 'out',
                        'qty'        => abs($difference),
                        'delta'      => $difference,
                        'unit_cost'  => (float) ($batch['unit_cost'] ?? 0),
                        'batch_no'   => $batch['batch_number'],
                    ];
                }
            }

            // Lock affected products in canonical ID order and recompute stock once per product
            $sortedProdIds = array_keys($affectedProductIds);
            sort($sortedProdIds);
            $productFinalBalances = [];
            $productDeltaTotals   = [];
            foreach ($movementQueue as $mv) {
                $pid = $mv['product_id'];
                $productDeltaTotals[$pid] = ($productDeltaTotals[$pid] ?? 0) + $mv['delta'];
            }

            foreach ($sortedProdIds as $productId) {
                $db->query('SELECT id FROM products WHERE id = ? FOR UPDATE', [$productId]);
                $sumRow = $db->table('product_batches')
                    ->selectSum('qty_remaining', 'total_stock')
                    ->where('product_id', $productId)
                    ->get()
                    ->getRowArray();

                $bal                              = (int) ($sumRow['total_stock'] ?? 0);
                $productFinalBalances[$productId] = $bal;

                $db->table('products')->where('id', $productId)->update([
                    'stock'      => $bal,
                    'updated_at' => $now,
                ]);
            }

            // Compute progressive running balance per movement for multi-batch adjustments
            $runningBalances = [];
            foreach ($sortedProdIds as $pid) {
                $runningBalances[$pid] = ($productFinalBalances[$pid] ?? 0) - ($productDeltaTotals[$pid] ?? 0);
            }
            foreach ($movementQueue as $mv) {
                $pid = $mv['product_id'];
                $runningBalances[$pid] = max(0, ($runningBalances[$pid] ?? 0) + $mv['delta']);
                StockMovementModel::logMovement(
                    $db,
                    $pid,
                    $mv['batch_id'],
                    $mv['type'],
                    'stock_opname',
                    $sessionRow['opname_code'],
                    $mv['qty'],
                    $runningBalances[$pid],
                    $mv['unit_cost'],
                    'Penyesuaian Stok Opname (Batch ' . $mv['batch_no'] . ')'
                );
            }

            $db->table('stock_opnames')->where('id', $opnameId)->update([
                'end_date'   => $now,
                'status'     => 'completed',
                'notes'      => $notes !== '' ? $notes : $sessionRow['notes'],
                'updated_at' => $now,
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Gagal menyimpan stok opname.');
            }

            $db->transCommit();
            $this->recordLog('Menyelesaikan stok opname ' . $sessionRow['opname_code'] . ' (' . count($affectedProductIds) . ' produk disesuaikan)');

            return redirect()->to('/admin/products/stock-opname')->with('success', 'Stok opname berhasil diselesaikan dan stok produk tersinkronisasi!');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'StockOpname store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan data stok opname.');
        }
    }

    public function detail($opnameId)
    {
        $opnameId      = (int) $opnameId;
        $db            = \Config\Database::connect();
        $opnameSession = $db->table('stock_opnames')->where('id', $opnameId)->get()->getRowArray();

        if (! $opnameSession) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Sesi tidak ditemukan']);
        }

        $details = $db->table('stock_opname_details sod')
            ->select('sod.*, p.id as product_id, p.product_name, pb.batch_number, pb.expired_date')
            ->join('product_batches pb', 'pb.id = sod.batch_id', 'left')
            ->join('products p', 'p.id = pb.product_id', 'left')
            ->where('sod.opname_id', $opnameId)
            ->get()
            ->getResultArray();

        $productsMap = [];
        foreach ($details as $row) {
            $prodKey = $row['product_id'] ? ('p_' . $row['product_id']) : ('orphan_' . $row['id']);
            if (! isset($productsMap[$prodKey])) {
                $productsMap[$prodKey] = [
                    'product_id'   => $row['product_id'],
                    'product_name' => $row['product_name'] ?? 'Produk Dihapus',
                    'batches'      => [],
                ];
            }

            $productsMap[$prodKey]['batches'][] = [
                'batch_number'  => $row['batch_number'] ?? '-',
                'expired_date'  => $row['expired_date'] ?? '-',
                'system_stock'  => (int) $row['system_stock'],
                'qty_remaining' => (int) $row['physical_stock'],
                'difference'    => (int) $row['difference'],
            ];
        }

        return $this->response->setJSON([
            'status'        => true,
            'opnameSession' => $opnameSession,
            'products'      => array_values($productsMap),
        ]);
    }
}
