<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\StockMovementModel;

class ProductController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $products = $db->table('products p')
            ->select('p.*, COALESCE(SUM(CASE WHEN pb.qty_remaining > 0 THEN 1 ELSE 0 END), 0) as active_batches')
            ->join('product_batches pb', 'pb.product_id = p.id', 'left')
            ->groupBy('p.id')
            ->orderBy('p.is_active', 'DESC')
            ->orderBy('p.product_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/products/product', [
            'title'    => 'Kelola Produk',
            'products' => $products,
        ]);
    }

    /**
     * Tambah barang manual: stok awal selalu 0 (penambahan stok wajib lewat Penerimaan / Restock atau Import CSV).
     */
    public function create()
    {
        $rules = [
            'product_name' => 'required|min_length[2]|max_length[255]',
            'price'        => 'required|decimal|greater_than_equal_to[0]',
            'min_stock'    => 'permit_empty|is_natural',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/products')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $productModel = new ProductModel();

        // Enforce SaaS Tenant Plan product quota
        $activeTenant = \App\Libraries\TenantManager::resolveActiveTenant();
        if ($activeTenant && ! empty($activeTenant['max_products'])) {
            $currentProducts = $productModel->where('is_active', 1)->countAllResults();
            if ($currentProducts >= (int) $activeTenant['max_products']) {
                return redirect()->to('/admin/products')->with('error', 'Kuota produk paket ' . strtoupper((string) ($activeTenant['plan'] ?? 'pro')) . ' sudah penuh (' . (int) $activeTenant['max_products'] . ' produk). Upgrade paket tenant Anda.');
            }
        }

        $productName  = trim((string) $this->request->getPost('product_name'));
        $price        = $this->parseAmountInput($this->request->getPost('price'));
        $minStock     = max(0, (int) ($this->request->getPost('min_stock') ?? 5));

        $productModel->insert([
            'product_name'  => $productName,
            'selling_price' => $price,
            'stock'         => 0,
            'min_stock'     => $minStock,
            'is_active'     => 1,
        ]);

        $this->recordLog('Menambahkan master produk baru: ' . $productName . ' (Stok awal: 0 — menunggu penerimaan barang)');

        return redirect()->to('/admin/products')->with('success', 'Master produk "' . $productName . '" berhasil ditambahkan! Silakan lakukan Penerimaan (Restock) untuk mengisi stok.');
    }

    public function update($id)
    {
        $id           = (int) $id;
        $productModel = new ProductModel();
        $product      = $productModel->find($id);

        if (! $product) {
            return redirect()->to('/admin/products')->with('error', 'Produk tidak ditemukan.');
        }

        $rules = [
            'product_name' => 'required|min_length[2]|max_length[255]',
            'price'        => 'required|decimal|greater_than_equal_to[0]',
            'min_stock'    => 'permit_empty|is_natural',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/products')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $productName = trim((string) $this->request->getPost('product_name'));
        $price       = $this->parseAmountInput($this->request->getPost('price'));
        $minStock    = $this->request->getPost('min_stock');
        $minStock    = ($minStock !== null && $minStock !== '') ? max(0, (int) $minStock) : (int) ($product['min_stock'] ?? 5);

        $productModel->update($id, [
            'product_name'  => $productName,
            'selling_price' => $price,
            'min_stock'     => $minStock,
        ]);

        $this->recordLog('Memperbarui produk: ' . $productName . ' (Harga: Rp ' . number_format($price, 0, ',', '.') . ')');

        return redirect()->to('/admin/products')->with('success', 'Produk berhasil diperbarui!');
    }

    public function delete($id)
    {
        $id           = (int) $id;
        $productModel = new ProductModel();
        $product      = $productModel->find($id);

        if (! $product) {
            return redirect()->to('/admin/products')->with('error', 'Produk tidak ditemukan.');
        }

        $newStatus = ((int) $product['is_active'] === 1) ? 0 : 1;

        // Enforce SaaS Tenant Plan product quota when re-activating a product
        if ($newStatus === 1) {
            $activeTenant = \App\Libraries\TenantManager::resolveActiveTenant();
            if ($activeTenant && ! empty($activeTenant['max_products'])) {
                $currentProducts = $productModel->where('is_active', 1)->countAllResults();
                if ($currentProducts >= (int) $activeTenant['max_products']) {
                    return redirect()->to('/admin/products')->with('error', 'Gagal mengaktifkan: kuota produk paket ' . strtoupper((string) ($activeTenant['plan'] ?? 'pro')) . ' sudah penuh (' . (int) $activeTenant['max_products'] . ' produk).');
                }
            }
        }

        $productModel->update($id, ['is_active' => $newStatus]);

        $action = $newStatus === 1 ? 'Mengaktifkan kembali' : 'Menonaktifkan';
        $this->recordLog($action . ' produk: ' . $product['product_name']);

        return redirect()->to('/admin/products')->with('success', $action . ' produk "' . $product['product_name'] . '" berhasil!');
    }

    public function getBatches($productId)
    {
        $db      = \Config\Database::connect();
        $batches = $db->table('product_batches')
            ->where('product_id', (int) $productId)
            ->where('qty_remaining >', 0)
            // True FEFO: non-null soonest expiry first, NULL expiry last
            ->orderBy('expired_date IS NULL', 'ASC', false)
            ->orderBy('expired_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON($batches);
    }

    /**
     * Download sample CSV template for Master Product Import.
     */
    public function downloadTemplate()
    {
        $headers = ['product_name', 'selling_price', 'min_stock', 'initial_stock', 'unit_cost', 'expired_date', 'supplier_name'];
        $rows    = [
            ['Pomade Waterbased Strong 100g', 65000, 5, 20, 38000, date('Y-m-d', strtotime('+1 year')), 'Supplier Utama'],
            ['Hair Tonic Ginseng 150ml', 45000, 5, 15, 25000, date('Y-m-d', strtotime('+18 months')), 'Supplier Utama'],
        ];

        return $this->csvResponse('template-import-produk.csv', $headers, $rows);
    }

    /**
     * Import Master Products from CSV.
     * Any row with initial_stock > 0 automatically creates confirmed restock, FEFO batch,
     * syncs product stock, and logs "Barang Masuk" in Kartu Stok (stock_movements).
     */
    public function importCsv()
    {
        $rules = [
            'csv_file' => 'uploaded[csv_file]|max_size[csv_file,2048]|ext_in[csv_file,csv,txt]|mime_in[csv_file,text/csv,text/plain,application/csv,application/vnd.ms-excel,application/octet-stream]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/products')->with('error', 'File CSV tidak valid: ' . implode(' ', $this->validator->getErrors()));
        }

        $file = $this->request->getFile('csv_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->to('/admin/products')->with('error', 'File CSV gagal diunggah.');
        }

        $rawContent = @file_get_contents($file->getTempName());
        if ($rawContent === false || trim($rawContent) === '') {
            return redirect()->to('/admin/products')->with('error', 'File CSV kosong.');
        }

        // Strip UTF-8 BOM if present
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent) ?? $rawContent;

        $fp = fopen('php://temp', 'r+');
        fwrite($fp, $rawContent);
        rewind($fp);

        // Detect delimiter from first non-empty line via stream without duplicating full file in RAM
        $firstNonEmpty = '';
        while (($ln = fgets($fp)) !== false) {
            if (trim($ln) !== '') {
                $firstNonEmpty = $ln;
                break;
            }
        }
        $delimiter = (substr_count($firstNonEmpty, ';') > substr_count($firstNonEmpty, ',')) ? ';' : ',';
        rewind($fp);

        $headerRow = fgetcsv($fp, 0, $delimiter, '"', '');
        if (! is_array($headerRow) || $headerRow === []) {
            fclose($fp);
            return redirect()->to('/admin/products')->with('error', 'Header CSV tidak terbaca.');
        }

        $headers = array_map(static fn ($h) => strtolower(trim((string) $h)), $headerRow);
        $colIdx  = array_flip($headers);

        if (! isset($colIdx['product_name']) || ! isset($colIdx['selling_price'])) {
            fclose($fp);
            return redirect()->to('/admin/products')->with('error', 'Kolom wajib "product_name" dan "selling_price" tidak ditemukan. Gunakan template CSV yang tersedia.');
        }

        $db           = \Config\Database::connect();
        $importRef    = 'CSV-' . date('Ymd-His');
        $now          = date('Y-m-d H:i:s');
        $userId       = session()->get('id');
        $createdCnt   = 0;
        $updatedCnt   = 0;
        $stockInCnt   = 0;
        $skippedCnt   = 0;
        $processedRow = 0;
        $maxRows      = 1000;

        // Enforce SaaS Tenant Plan product quota
        $activeTenant = \App\Libraries\TenantManager::resolveActiveTenant();
        $maxProducts  = ($activeTenant && ! empty($activeTenant['max_products'])) ? (int) $activeTenant['max_products'] : 0;

        $db->transBegin();
        try {
            // Preload existing products & suppliers to eliminate N+1 full-table scans inside CSV loop
            $existingProducts = [];
            $activeCount      = 0;
            foreach ($db->table('products')->select('id, product_name, stock, is_active')->get()->getResultArray() as $ep) {
                $existingProducts[strtolower(trim((string) $ep['product_name']))] = $ep;
                if ((int) $ep['is_active'] === 1) {
                    $activeCount++;
                }
            }

            $supplierMap = [];
            foreach ($db->table('suppliers')->select('id, name')->where('is_active', 1)->get()->getResultArray() as $sup) {
                $supplierMap[strtolower(trim((string) $sup['name']))] = (int) $sup['id'];
            }

            while (($row = fgetcsv($fp, 0, $delimiter, '"', '')) !== false) {
                if (! is_array($row) || count(array_filter($row, static fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $processedRow++;
                if ($processedRow > $maxRows) {
                    throw new \RuntimeException("Maksimal {$maxRows} baris per sekali import CSV.");
                }

                $name       = mb_substr(trim((string) ($row[$colIdx['product_name']] ?? '')), 0, 255);
                $rawPrice   = trim((string) ($row[$colIdx['selling_price']] ?? ''));
                if ($name === '' || $rawPrice === '' || ! preg_match('/^[\d.,\sRp]+$/i', $rawPrice)) {
                    $skippedCnt++;
                    continue;
                }

                $sellingPrice = $this->parseAmountInput($rawPrice);
                if ($sellingPrice < 0) {
                    $skippedCnt++;
                    continue;
                }

                $minStock = isset($colIdx['min_stock']) && trim((string) ($row[$colIdx['min_stock']] ?? '')) !== ''
                    ? max(0, (int) $row[$colIdx['min_stock']])
                    : 5;
                $initialStock = isset($colIdx['initial_stock']) && trim((string) ($row[$colIdx['initial_stock']] ?? '')) !== ''
                    ? max(0, (int) $row[$colIdx['initial_stock']])
                    : 0;
                $unitCost = isset($colIdx['unit_cost']) && trim((string) ($row[$colIdx['unit_cost']] ?? '')) !== ''
                    ? max(0, $this->parseAmountInput($row[$colIdx['unit_cost']]))
                    : 0.0;
                $expiredDate  = isset($colIdx['expired_date']) ? $this->sanitizeDate($row[$colIdx['expired_date']] ?? null) : null;
                $supplierName = isset($colIdx['supplier_name']) ? mb_substr(trim((string) ($row[$colIdx['supplier_name']] ?? '')), 0, 100) : '';
                $supplierId   = $supplierName !== '' ? ($supplierMap[strtolower($supplierName)] ?? null) : null;

                $nameKey  = strtolower($name);
                $existing = $existingProducts[$nameKey] ?? null;

                if ($existing) {
                    $productId = (int) $existing['id'];
                    $wasActive = (int) $existing['is_active'] === 1;
                    if (! $wasActive && $maxProducts > 0 && $activeCount >= $maxProducts) {
                        throw new \RuntimeException("Import melebihi kuota produk paket tenant ({$maxProducts} produk aktif).");
                    }
                    $db->table('products')->where('id', $productId)->update([
                        'selling_price' => $sellingPrice,
                        'min_stock'     => $minStock,
                        'is_active'     => 1,
                        'updated_at'    => $now,
                    ]);
                    if (! $wasActive) {
                        $activeCount++;
                        $existingProducts[$nameKey]['is_active'] = 1;
                    }
                    $updatedCnt++;
                } else {
                    if ($maxProducts > 0 && $activeCount >= $maxProducts) {
                        throw new \RuntimeException("Import melebihi kuota produk paket tenant ({$maxProducts} produk aktif).");
                    }
                    $db->table('products')->insert([
                        'product_name'  => $name,
                        'selling_price' => $sellingPrice,
                        'stock'         => 0,
                        'min_stock'     => $minStock,
                        'is_active'     => 1,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                    $productId = (int) $db->insertID();
                    $activeCount++;
                    $existingProducts[$nameKey] = ['id' => $productId, 'product_name' => $name, 'stock' => 0, 'is_active' => 1];
                    $createdCnt++;
                }

                // If initial_stock > 0, record as confirmed receiving + FEFO batch + Kartu Stok (Barang Masuk)
                if ($initialStock > 0) {
                    // Lock product row and preserve legacy batchless stock before adding new batch
                    $lockedProd = $db->query('SELECT id, stock FROM products WHERE id = ? FOR UPDATE', [$productId])->getRowArray();
                    $batchCnt   = (int) $db->table('product_batches')->where('product_id', $productId)->countAllResults();
                    if ($batchCnt === 0 && $lockedProd && (int) $lockedProd['stock'] > 0) {
                        $db->table('product_batches')->insert([
                            'product_id'    => $productId,
                            'batch_number'  => 'LEG-' . $productId . '-' . date('Ymd'),
                            'qty_initial'   => (int) $lockedProd['stock'],
                            'qty_remaining' => (int) $lockedProd['stock'],
                            'unit_cost'     => $unitCost,
                            'expired_date'  => null,
                            'created_at'    => $now,
                            'updated_at'    => $now,
                        ]);
                    }

                    $batchNumber = 'CSV-' . $productId . '-' . date('Ym') . '-' . strtoupper(bin2hex(random_bytes(3)));

                    $db->table('product_purchases')->insert([
                        'invoice_number' => $importRef,
                        'batch_number'   => $batchNumber,
                        'supplier_id'    => $supplierId,
                        'supplier_name'  => $supplierName !== '' ? $supplierName : 'Import CSV Master',
                        'product_id'     => $productId,
                        'qty_received'   => $initialStock,
                        'purchase_price' => $unitCost,
                        'expired_date'   => $expiredDate,
                        'user_id'        => $userId,
                        'notes'          => 'Barang Masuk otomatis dari Import CSV Master Produk',
                        'status'         => 'confirmed',
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ]);
                    $purchaseId = (int) $db->insertID();

                    $db->table('product_batches')->insert([
                        'product_id'    => $productId,
                        'purchase_id'   => $purchaseId,
                        'batch_number'  => $batchNumber,
                        'qty_initial'   => $initialStock,
                        'qty_remaining' => $initialStock,
                        'unit_cost'     => $unitCost,
                        'expired_date'  => $expiredDate,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                    $batchId = (int) $db->insertID();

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
                        'in',
                        'csv_import',
                        $importRef,
                        $initialStock,
                        $newBalance,
                        $unitCost,
                        'Barang Masuk dari Import CSV Master Barang (Batch: ' . $batchNumber . ')',
                        $userId ? (int) $userId : null
                    );

                    $stockInCnt++;
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/admin/products')->with('error', 'Gagal mengimpor file CSV.');
            }

            $db->transCommit();
            $this->recordLog("Import CSV Master Produk [{$importRef}]: {$createdCnt} baru, {$updatedCnt} diperbarui, {$stockInCnt} stok masuk ke Kartu Stok");

            return redirect()->to('/admin/products')->with(
                'success',
                "Import CSV berhasil! {$createdCnt} produk baru, {$updatedCnt} diperbarui, {$stockInCnt} mutasi Barang Masuk tercatat di Kartu Stok" . ($skippedCnt > 0 ? " ({$skippedCnt} baris dilewati)." : '.')
            );
        } catch (\RuntimeException $e) {
            $db->transRollback();
            return redirect()->to('/admin/products')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Import CSV error: ' . $e->getMessage());
            return redirect()->to('/admin/products')->with('error', 'Terjadi kesalahan saat memproses file CSV.');
        } finally {
            if (is_resource($fp)) {
                fclose($fp);
            }
        }
    }

    private function applyStockCardFilters(\CodeIgniter\Database\BaseBuilder $builder, ?int $productId, string $source, ?string $startDate, ?string $endDate): void
    {
        if ($productId && $productId > 0) {
            $builder->where('sm.product_id', $productId);
        }
        if ($source !== '' && isset(StockMovementModel::SOURCE_LABELS[$source])) {
            $builder->where('sm.source', $source);
        }
        if ($startDate) {
            $builder->where('sm.created_at >=', $startDate . ' 00:00:00');
        }
        if ($endDate) {
            $builder->where('sm.created_at <=', $endDate . ' 23:59:59');
        }
    }

    private function buildStockCardQuery(?int $productId, string $source, ?string $startDate, ?string $endDate, ?int $limit = 500): array
    {
        $db      = \Config\Database::connect();
        $builder = $db->table('stock_movements sm')
            ->select('sm.*, p.product_name, pb.batch_number, u.name as operator_name')
            ->join('products p', 'p.id = sm.product_id', 'left')
            ->join('product_batches pb', 'pb.id = sm.batch_id', 'left')
            ->join('users u', 'u.id = sm.user_id', 'left');

        $this->applyStockCardFilters($builder, $productId, $source, $startDate, $endDate);
        $builder->orderBy('sm.created_at', 'DESC')->orderBy('sm.id', 'DESC');
        if ($limit !== null) {
            $builder->limit($limit);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Halaman Kartu Stok (Riwayat Barang Masuk & Keluar).
     */
    public function stockCard()
    {
        $db           = \Config\Database::connect();
        $productModel = new ProductModel();
        $productId    = $this->request->getGet('product_id') ? (int) $this->request->getGet('product_id') : null;
        $source       = trim((string) ($this->request->getGet('source') ?? ''));
        $startDate    = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate      = $this->sanitizeDate($this->request->getGet('end_date'));

        $movements = $this->buildStockCardQuery($productId, $source, $startDate, $endDate, 500);

        // Compute accurate KPI totals in SQL across ALL matching rows (not truncated at 500)
        $sumBuilder = $db->table('stock_movements sm')
            ->select('COALESCE(SUM(sm.qty_in), 0) as total_in, COALESCE(SUM(sm.qty_out), 0) as total_out', false);
        $this->applyStockCardFilters($sumBuilder, $productId, $source, $startDate, $endDate);
        $sumRow = $sumBuilder->get()->getRowArray();

        return view('admin/products/stock_card', [
            'title'         => 'Kartu Stok (Barang Masuk & Keluar)',
            'movements'     => $movements,
            'products'      => $productModel->select('id, product_name')->orderBy('product_name', 'ASC')->findAll(),
            'source_labels' => StockMovementModel::SOURCE_LABELS,
            'product_id'    => $productId,
            'source_filter' => $source,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'total_in'      => (int) ($sumRow['total_in'] ?? 0),
            'total_out'     => (int) ($sumRow['total_out'] ?? 0),
        ]);
    }

    public function exportStockCardCsv()
    {
        $productId = $this->request->getGet('product_id') ? (int) $this->request->getGet('product_id') : null;
        $source    = trim((string) ($this->request->getGet('source') ?? ''));
        $startDate = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date'));

        // Unbounded export (capped high at 10,000 for safety instead of silently truncating at 500)
        $movements = $this->buildStockCardQuery($productId, $source, $startDate, $endDate, 10000);

        $headers = ['Tanggal', 'Produk', 'No. Batch', 'Jenis Mutasi', 'Sumber', 'Referensi', 'Masuk', 'Keluar', 'Saldo Akhir', 'HPP/Unit', 'Petugas', 'Catatan'];
        $rows    = [];
        foreach ($movements as $m) {
            $rows[] = [
                $m['created_at'],
                $m['product_name'] ?? '-',
                $m['batch_number'] ?? '-',
                $m['movement_type'] === 'in' ? 'Barang Masuk' : 'Barang Keluar',
                StockMovementModel::SOURCE_LABELS[$m['source']] ?? $m['source'],
                $m['reference_code'] ?? '-',
                $m['qty_in'],
                $m['qty_out'],
                $m['balance_after'],
                $m['unit_cost'],
                $m['operator_name'] ?? '-',
                $m['notes'] ?? '',
            ];
        }

        return $this->csvResponse('kartu-stok-' . date('Ymd') . '.csv', $headers, $rows);
    }
}
