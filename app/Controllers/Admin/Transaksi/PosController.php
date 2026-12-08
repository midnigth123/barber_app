<?php

namespace App\Controllers\Admin\Transaksi;

use App\Controllers\BaseController;
use App\Models\CashierShiftModel;
use App\Models\CustomerModel;
use App\Models\ProductModel;
use App\Models\ServiceQueueModel;
use App\Models\StockMovementModel;
use App\Models\TransactionDetailModel;
use App\Models\TransactionModel;
use App\Models\UserModel;

class PosController extends BaseController
{
    public function index()
    {
        $db            = \Config\Database::connect();
        $productModel  = new ProductModel();
        $userModel     = new UserModel();
        $customerModel = new CustomerModel();
        $shiftModel    = new CashierShiftModel();

        $services = $db->table('services s')
            ->select('s.*, sc.category_name')
            ->join('service_categories sc', 'sc.id = s.category_id', 'left')
            ->where('s.is_active', 1)
            ->orderBy('s.service_name', 'ASC')
            ->get()
            ->getResultArray();

        $categories = $db->table('service_categories')
            ->orderBy('category_name', 'ASC')
            ->get()
            ->getResultArray();

        $barbers = $userModel
            ->where('role', 'barber')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        if ($barbers === []) {
            $barbers = $userModel
                ->where('is_active', 1)
                ->orderBy('name', 'ASC')
                ->findAll();
        }

        $customers = $customerModel
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        $activeShift = $shiftModel
            ->where('user_id', (int) session()->get('id'))
            ->where('status', 'open')
            ->first();

        $liveShiftStats = [
            'trx_count'      => 0,
            'cash_sales'     => 0.0,
            'non_cash_sales' => 0.0,
            'expected_cash'  => 0.0,
        ];
        if ($activeShift) {
            $sRow = $db->table('transactions')
                ->select("
                    COUNT(id) as trx_count,
                    COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN total_amount ELSE 0 END), 0) as cash_sales,
                    COALESCE(SUM(CASE WHEN payment_method != 'Cash' THEN total_amount ELSE 0 END), 0) as non_cash_sales
                ", false)
                ->where('shift_id', (int) $activeShift['id'])
                ->where('status !=', 'cancelled')
                ->where('is_active', 1)
                ->get()
                ->getRowArray();

            $liveShiftStats['trx_count']      = (int) ($sRow['trx_count'] ?? 0);
            $liveShiftStats['cash_sales']     = (float) ($sRow['cash_sales'] ?? 0);
            $liveShiftStats['non_cash_sales'] = (float) ($sRow['non_cash_sales'] ?? 0);
            $liveShiftStats['expected_cash']  = (float) $activeShift['opening_cash'] + $liveShiftStats['cash_sales'];
        }

        $preloadQueue = null;
        $queueId      = (int) ($this->request->getGet('queue_id') ?? 0);
        if ($queueId > 0) {
            $preloadQueue = $db->table('service_queues sq')
                ->select('sq.*, s.service_name, s.price as service_price, s.commission_rate, u.name as barber_name')
                ->join('services s', 's.id = sq.service_id', 'left')
                ->join('users u', 'u.id = sq.barber_id', 'left')
                ->where('sq.id', $queueId)
                ->whereIn('sq.status', ['waiting', 'in_service'])
                ->get()
                ->getRowArray();
        }

        return view('admin/pos/sales', [
            'title'            => 'Kasir (POS) Transaksi',
            'products'         => $productModel->where('is_active', 1)->orderBy('product_name', 'ASC')->findAll(),
            'services'         => $services,
            'categories'       => $categories,
            'barbers'          => $barbers,
            'customers'        => $customers,
            'active_shift'     => $activeShift,
            'live_shift_stats' => $liveShiftStats,
            'setting'          => $this->getShopSetting(),
            'preloadQueue'     => $preloadQueue,
            'queue_id_param'   => $queueId,
        ]);
    }

    public function store()
    {
        $db        = \Config\Database::connect();
        $cartItems = $this->request->getPost('items');

        if (! is_array($cartItems) || $cartItems === []) {
            return redirect()->back()->with('error', 'Keranjang belanja masih kosong! Pilih layanan atau produk terlebih dahulu.');
        }

        $paymentMethod  = trim((string) $this->request->getPost('payment_method'));
        $allowedMethods = ['Cash', 'QRIS', 'Transfer'];
        if (! in_array($paymentMethod, $allowedMethods, true)) {
            return redirect()->back()->with('error', 'Metode pembayaran tidak valid.');
        }

        $customerId    = (int) ($this->request->getPost('customer_id') ?? 0);
        $customerName  = trim((string) ($this->request->getPost('customer_name') ?? ''));
        $customerName  = $customerName !== '' ? mb_substr($customerName, 0, 100) : 'Umum';
        $voucherCode   = strtoupper(trim((string) ($this->request->getPost('voucher_code') ?? '')));
        $discountInput = max(0, $this->parseAmountInput($this->request->getPost('discount_amount') ?? 0));
        $paidInput     = max(0, $this->parseAmountInput($this->request->getPost('paid_amount') ?? 0));
        $queueId       = (int) ($this->request->getPost('queue_id') ?? 0);

        $setting = $this->getShopSetting();
        $ppnPct  = max(0, min(100, (float) ($setting['ppn_percentage'] ?? 0)));

        $transactionModel = new TransactionModel();
        $detailModel      = new TransactionDetailModel();

        $db->transBegin();
        try {
            // Lock active cashier shift INSIDE transaction so concurrent Shift Close cannot orphan this sale
            $activeShift = $db->query(
                'SELECT id FROM cashier_shifts WHERE user_id = ? AND status = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [(int) session()->get('id'), 'open']
            )->getRowArray();

            if (! $activeShift) {
                $db->transRollback();
                return redirect()->to('/admin/pos')->with('error', 'Silakan buka shift kasir (input modal awal laci) terlebih dahulu sebelum melakukan transaksi.');
            }

            $shiftId = (int) $activeShift['id'];

            // Lock queue row if checking out from Antrean & Booking to prevent double-billing
            $lockedQueue = null;
            if ($queueId > 0) {
                $lockedQueue = $db->query('SELECT id, status FROM service_queues WHERE id = ? FOR UPDATE', [$queueId])->getRowArray();
                if (! $lockedQueue || ! in_array($lockedQueue['status'], ['waiting', 'in_service'], true)) {
                    $db->transRollback();
                    return redirect()->to('/admin/pos')->with('error', 'Antrean tersebut sudah selesai atau dibatalkan sebelumnya.');
                }
            }

            // Optional member lookup
            $customerRow = null;
            if ($customerId > 0) {
                $customerRow = $db->query('SELECT * FROM customers WHERE id = ? AND is_active = 1 FOR UPDATE', [$customerId])->getRowArray();
                if ($customerRow) {
                    $customerName = $customerRow['name'];
                } else {
                    $customerId = 0;
                }
            }

            $subtotalAmount  = 0.0;
            $preparedLines   = [];
            $productStockMap = [];

            foreach ($cartItems as $rawItem) {
                if (! is_array($rawItem)) {
                    continue;
                }

                $itemType = strtolower(trim((string) ($rawItem['item_type'] ?? '')));
                $itemId   = (int) ($rawItem['item_id'] ?? 0);
                $qty      = (int) ($rawItem['quantity'] ?? 0);

                if (! in_array($itemType, ['service', 'product'], true) || $itemId <= 0 || $qty <= 0) {
                    $db->transRollback();
                    return redirect()->back()->with('error', 'Data item atau jumlah (qty) pada keranjang tidak valid.');
                }

                if ($itemType === 'service') {
                    $service = $db->table('services')->where('id', $itemId)->where('is_active', 1)->get()->getRowArray();
                    if (! $service) {
                        $db->transRollback();
                        return redirect()->back()->with('error', 'Salah satu layanan tidak ditemukan atau sudah nonaktif.');
                    }

                    $barberId = ! empty($rawItem['barber_id']) ? (int) $rawItem['barber_id'] : null;
                    if ($barberId !== null) {
                        $barber = $db->table('users')->where('id', $barberId)->where('is_active', 1)->get()->getRowArray();
                        if (! $barber) {
                            $db->transRollback();
                            return redirect()->back()->with('error', 'Kapster/barber yang dipilih tidak valid atau nonaktif.');
                        }
                    }

                    $unitPrice      = (float) $service['price'];
                    $lineTotal      = $unitPrice * $qty;
                    $commissionRate = max(0, min(100, (float) ($service['commission_rate'] ?? 30)));
                    $commission     = $barberId !== null ? round($lineTotal * ($commissionRate / 100), 2) : 0.0;
                    $shopRevenue    = max(0, $lineTotal - $commission);

                    $subtotalAmount += $lineTotal;
                    $preparedLines[] = [
                        'item_type'          => 'service',
                        'item_id'            => $itemId,
                        'item_name_snapshot' => $service['service_name'],
                        'batch_id'           => null,
                        'price'              => $unitPrice,
                        'unit_cost'          => 0.00,
                        'quantity'           => $qty,
                        'barber_id'          => $barberId,
                        'commission_rate'    => $barberId !== null ? $commissionRate : 0.00,
                        'commission_earned'  => $commission,
                        'shop_revenue'       => $shopRevenue,
                        'is_active'          => 1,
                    ];
                } else {
                    $product = $db->query('SELECT * FROM products WHERE id = ? AND is_active = 1 FOR UPDATE', [$itemId])->getRowArray();
                    if (! $product) {
                        $db->transRollback();
                        return redirect()->back()->with('error', 'Salah satu produk tidak ditemukan atau sudah nonaktif.');
                    }

                    $batches = $db->query(
                        'SELECT * FROM product_batches WHERE product_id = ? AND qty_remaining > 0 ORDER BY (expired_date IS NULL) ASC, expired_date ASC, id ASC FOR UPDATE',
                        [$itemId]
                    )->getResultArray();

                    $totalBatchStock = 0;
                    foreach ($batches as $b) {
                        $totalBatchStock += (int) $b['qty_remaining'];
                    }

                    if ($totalBatchStock === 0 && (int) $product['stock'] >= $qty) {
                        $now      = date('Y-m-d H:i:s');
                        $lastCost = $db->table('product_purchases')
                            ->select('purchase_price')
                            ->where('product_id', $itemId)
                            ->where('purchase_price >', 0)
                            ->orderBy('id', 'DESC')
                            ->get(1)
                            ->getRowArray();
                        $legacyUnitCost = (float) ($lastCost['purchase_price'] ?? 0.00);

                        $db->table('product_batches')->insert([
                            'product_id'    => $itemId,
                            'batch_number'  => 'LEG-' . $itemId . '-' . date('Ymd'),
                            'qty_initial'   => (int) $product['stock'],
                            'qty_remaining' => (int) $product['stock'],
                            'unit_cost'     => $legacyUnitCost,
                            'expired_date'  => null,
                            'created_at'    => $now,
                            'updated_at'    => $now,
                        ]);
                        $batches = $db->query(
                            'SELECT * FROM product_batches WHERE product_id = ? AND qty_remaining > 0 ORDER BY (expired_date IS NULL) ASC, expired_date ASC, id ASC FOR UPDATE',
                            [$itemId]
                        )->getResultArray();
                        $totalBatchStock = (int) $product['stock'];
                    }

                    if ($totalBatchStock < $qty) {
                        $db->transRollback();
                        return redirect()->back()->with('error', 'Stok produk "' . $product['product_name'] . '" tidak mencukupi (tersedia: ' . $totalBatchStock . ', diminta: ' . $qty . ').');
                    }

                    $unitPrice = (float) $product['selling_price'];
                    $remaining = $qty;
                    $now       = date('Y-m-d H:i:s');

                    $runningBalance = $totalBatchStock;
                    foreach ($batches as $batch) {
                        if ($remaining <= 0) {
                            break;
                        }
                        $avail = (int) $batch['qty_remaining'];
                        $take  = min($remaining, $avail);
                        $runningBalance -= $take;

                        $db->table('product_batches')->where('id', $batch['id'])->update([
                            'qty_remaining' => $avail - $take,
                            'updated_at'    => $now,
                        ]);

                        $lineTotal = $unitPrice * $take;
                        $subtotalAmount += $lineTotal;

                        $preparedLines[] = [
                            'item_type'          => 'product',
                            'item_id'            => $itemId,
                            'item_name_snapshot' => $product['product_name'],
                            'batch_id'           => (int) $batch['id'],
                            'price'              => $unitPrice,
                            'unit_cost'          => (float) ($batch['unit_cost'] ?? 0),
                            'quantity'           => $take,
                            'balance_after'      => max(0, $runningBalance),
                            'barber_id'          => null,
                            'commission_rate'    => 0.00,
                            'commission_earned'  => 0.00,
                            'shop_revenue'       => $lineTotal,
                            'is_active'          => 1,
                        ];

                        $remaining -= $take;
                    }

                    $sumRow = $db->table('product_batches')
                        ->selectSum('qty_remaining', 'total_stock')
                        ->where('product_id', $itemId)
                        ->get()
                        ->getRowArray();

                    $finalProdStock           = (int) ($sumRow['total_stock'] ?? 0);
                    $productStockMap[$itemId] = $finalProdStock;

                    $db->table('products')->where('id', $itemId)->update([
                        'stock'      => $finalProdStock,
                        'updated_at' => $now,
                    ]);
                }
            }

            if ($preparedLines === []) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Tidak ada item valid untuk diproses.');
            }

            // Server-side voucher validation & atomic usage increment
            $voucherId      = null;
            $appliedVCode   = null;
            $discountAmount = min($subtotalAmount, $discountInput);

            if ($voucherCode !== '') {
                $voucher = $db->query('SELECT * FROM vouchers WHERE code = ? AND is_active = 1 FOR UPDATE', [$voucherCode])->getRowArray();
                $today   = date('Y-m-d');

                if (! $voucher) {
                    $db->transRollback();
                    return redirect()->back()->with('error', 'Kode voucher "' . $voucherCode . '" tidak ditemukan atau tidak aktif.');
                }
                if (! empty($voucher['valid_from']) && $today < $voucher['valid_from']) {
                    $db->transRollback();
                    return redirect()->back()->with('error', 'Kode voucher belum mulai berlaku.');
                }
                if (! empty($voucher['valid_until']) && $today > $voucher['valid_until']) {
                    $db->transRollback();
                    return redirect()->back()->with('error', 'Kode voucher sudah kedaluwarsa.');
                }
                if ($voucher['usage_limit'] !== null && (int) $voucher['used_count'] >= (int) $voucher['usage_limit']) {
                    $db->transRollback();
                    return redirect()->back()->with('error', 'Kuota pemakaian voucher sudah habis.');
                }
                if ($subtotalAmount < (float) $voucher['min_purchase']) {
                    $db->transRollback();
                    return redirect()->back()->with('error', 'Minimal belanja untuk voucher ini adalah Rp ' . number_format((float) $voucher['min_purchase'], 0, ',', '.') . '.');
                }

                if ($voucher['discount_type'] === 'percent') {
                    $vDisc = round($subtotalAmount * ((float) $voucher['discount_value'] / 100), 2);
                    if ($voucher['max_discount'] !== null && (float) $voucher['max_discount'] > 0) {
                        $vDisc = min($vDisc, (float) $voucher['max_discount']);
                    }
                } else {
                    $vDisc = min($subtotalAmount, (float) $voucher['discount_value']);
                }

                $discountAmount = min($subtotalAmount, $vDisc);
                $voucherId      = (int) $voucher['id'];
                $appliedVCode   = $voucher['code'];

                $db->table('vouchers')->where('id', $voucherId)->update([
                    'used_count' => (int) $voucher['used_count'] + 1,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // Standardize IDR PPN & GrandTotal to integer Rupiah matching frontend POS Math.round()
            $taxableAmount = max(0, $subtotalAmount - $discountAmount);
            $ppnAmount     = round($taxableAmount * ($ppnPct / 100), 0);
            $grandTotal    = round($taxableAmount + $ppnAmount, 0);

            if ($paymentMethod === 'Cash') {
                $paidAmount = $paidInput > 0 ? $paidInput : $grandTotal;
                if ($paidAmount < $grandTotal) {
                    $db->transRollback();
                    return redirect()->back()->with('error', 'Uang tunai yang diterima (Rp ' . number_format($paidAmount, 0, ',', '.') . ') kurang dari total tagihan (Rp ' . number_format($grandTotal, 0, ',', '.') . ').');
                }
                $changeAmount = round($paidAmount - $grandTotal, 2);
            } else {
                $paidAmount   = $grandTotal;
                $changeAmount = 0.00;
            }

            // Only award loyalty points on positive paid transactions (no free points on Rp 0)
            $pointsEarned = ($customerRow && $grandTotal > 0) ? max(1, (int) floor($grandTotal / 50000)) : 0;
            $invoiceCode  = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

            $transactionId = $transactionModel->insert([
                'user_id'         => session()->get('id'),
                'invoice_code'    => $invoiceCode,
                'customer_name'   => $customerName,
                'customer_id'     => $customerRow ? $customerId : null,
                'subtotal'        => $subtotalAmount,
                'discount_amount' => $discountAmount,
                'voucher_id'      => $voucherId,
                'voucher_code'    => $appliedVCode,
                'ppn_percentage'  => $ppnPct,
                'ppn_amount'      => $ppnAmount,
                'total_amount'    => $grandTotal,
                'paid_amount'     => $paidAmount,
                'change_amount'   => $changeAmount,
                'payment_method'  => $paymentMethod,
                'queue_id'        => $queueId > 0 ? $queueId : null,
                'shift_id'        => $shiftId,
                'points_earned'   => $pointsEarned,
                'status'          => 'success',
                'is_active'       => 1,
            ]);

            if (! $transactionId) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Gagal menyimpan header transaksi.');
            }

            foreach ($preparedLines as $line) {
                $lineBalanceAfter = $line['balance_after'] ?? null;
                unset($line['balance_after']);
                $line['transaction_id'] = $transactionId;
                $detailModel->insert($line);

                if ($line['item_type'] === 'product') {
                    $bal = $lineBalanceAfter !== null
                        ? (int) $lineBalanceAfter
                        : (int) ($productStockMap[(int) $line['item_id']] ?? 0);
                    StockMovementModel::logMovement(
                        $db,
                        (int) $line['item_id'],
                        $line['batch_id'] ? (int) $line['batch_id'] : null,
                        'out',
                        'pos_sale',
                        $invoiceCode,
                        (int) $line['quantity'],
                        $bal,
                        (float) ($line['unit_cost'] ?? 0),
                        'Penjualan POS kepada ' . $customerName
                    );
                }
            }

            // Update member loyalty points & visit history
            if ($customerRow) {
                $now = date('Y-m-d H:i:s');
                $db->table('customers')->where('id', $customerId)->update([
                    'points'        => (int) $customerRow['points'] + $pointsEarned,
                    'total_visits'  => (int) $customerRow['total_visits'] + 1,
                    'total_spent'   => (float) $customerRow['total_spent'] + $grandTotal,
                    'last_visit_at' => $now,
                    'updated_at'    => $now,
                ]);
            }

            if ($lockedQueue) {
                $db->table('service_queues')->where('id', (int) $lockedQueue['id'])->update([
                    'status'         => 'completed',
                    'transaction_id' => $transactionId,
                    'updated_at'     => date('Y-m-d H:i:s'),
                ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Gagal menyelesaikan transaksi POS.');
            }

            $db->transCommit();

            $this->recordLog(
                'Transaksi POS [' . $invoiceCode . '] - Pelanggan: ' . $customerName .
                ($appliedVCode ? ' [Voucher: ' . $appliedVCode . ']' : '') .
                ' (' . $paymentMethod . ', Total: Rp ' . number_format($grandTotal, 0, ',', '.') . ')'
            );

            return redirect()->to('/admin/pos/receipt/' . $transactionId)->with('success', 'Transaksi berhasil! Invoice: ' . $invoiceCode);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'POS store error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memproses transaksi POS.');
        }
    }

    public function receipt($id)
    {
        $db = \Config\Database::connect();

        $transaction = $db->table('transactions t')
            ->select('t.*, u.name as cashier_name')
            ->join('users u', 'u.id = t.user_id', 'left')
            ->where('t.id', (int) $id)
            ->get()
            ->getRowArray();

        if (! $transaction) {
            return redirect()->to('/admin/pos')->with('error', 'Data transaksi tidak ditemukan.');
        }

        $details = $db->table('transaction_details td')
            ->select("td.*, COALESCE(td.item_name_snapshot, CASE WHEN td.item_type = 'service' THEN s.service_name ELSE p.product_name END) as item_name, u.name as barber_name", false)
            ->join('services s', "td.item_type = 'service' AND s.id = td.item_id", 'left')
            ->join('products p', "td.item_type = 'product' AND p.id = td.item_id", 'left')
            ->join('users u', 'u.id = td.barber_id', 'left')
            ->where('td.transaction_id', (int) $id)
            ->get()
            ->getResultArray();

        return view('admin/pos/receipt', [
            'title'       => 'Struk Transaksi ' . $transaction['invoice_code'],
            'transaction' => $transaction,
            'details'     => $details,
            'setting'     => $this->getShopSetting(),
        ]);
    }
}
