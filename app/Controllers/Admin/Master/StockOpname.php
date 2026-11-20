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
        $db         = \Config\Database::connect();
        $today      = date('Ymd');
        $opnameCode = 'OPN-' . $today . '-' . strtoupper(bin2hex(random_bytes(3)));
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

        $allBatches = $db->table('product_batches')
            ->orderBy('expired_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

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

            foreach ($opnameData as $batchId => $data) {
                $batchId = (int) $batchId;
                if (! isset($data['physical_stock']) || $data['physical_stock'] === '') {
                    continue;
                }
                $physicalStock = (int) $data['physical_stock'];
                if ($physicalStock < 0) {
                    $db->transRollback();
                    return redirect()->back()->with('error', 'Stok fisik tidak boleh bernilai negatif.');
                }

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

                $db->table('product_batches')->where('id', $batchId)->update([
                    'qty_remaining' => $physicalStock,
                    'updated_at'    => $now,
                ]);

                $affectedProductIds[$productId] = true;
                if ($difference !== 0) {
                    $movementQueue[] = [
                        'product_id' => $productId,
                        'batch_id'   => $batchId,
                        'type'       => $difference > 0 ? 'in' : 'out',
                        'qty'        => abs($difference),
                        'unit_cost'  => (float) ($batch['unit_cost'] ?? 0),
                        'batch_no'   => $batch['batch_number'],
                    ];
                }
            }

            // Recompute product stock once per affected product (no redundant SUM inside batch loop)
            $productBalances = [];
            foreach (array_keys($affectedProductIds) as $productId) {
                $sumRow = $db->table('product_batches')
                    ->selectSum('qty_remaining', 'total_stock')
                    ->where('product_id', $productId)
                    ->get()
                    ->getRowArray();

                $bal                         = (int) ($sumRow['total_stock'] ?? 0);
                $productBalances[$productId] = $bal;

                $db->table('products')->where('id', $productId)->update([
                    'stock'      => $bal,
                    'updated_at' => $now,
                ]);
            }

            foreach ($movementQueue as $mv) {
                StockMovementModel::logMovement(
                    $db,
                    $mv['product_id'],
                    $mv['batch_id'],
                    $mv['type'],
                    'stock_opname',
                    $sessionRow['opname_code'],
                    $mv['qty'],
                    $productBalances[$mv['product_id']] ?? 0,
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
