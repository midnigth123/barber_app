<?php

namespace App\Controllers\Admin\Transaksi;

use App\Controllers\BaseController;
use App\Models\StockMovementModel;

class ReportController extends BaseController
{
    private function getFilteredTransactions(?string $startDate, ?string $endDate, string $paymentMethod = '', string $status = ''): array
    {
        $db      = \Config\Database::connect();
        $builder = $db->table('transactions t')
            ->select('t.*, u.name as cashier_name')
            ->join('users u', 'u.id = t.user_id', 'left');

        if ($startDate) {
            $builder->where('t.created_at >=', $startDate . ' 00:00:00');
        }
        if ($endDate) {
            $builder->where('t.created_at <=', $endDate . ' 23:59:59');
        }
        if (in_array($paymentMethod, ['Cash', 'QRIS', 'Transfer'], true)) {
            $builder->where('t.payment_method', $paymentMethod);
        }
        if (in_array($status, ['success', 'cancelled'], true)) {
            $builder->where('t.status', $status);
        }

        return $builder->orderBy('t.created_at', 'DESC')->get()->getResultArray();
    }

    public function index()
    {
        $startDate     = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate       = $this->sanitizeDate($this->request->getGet('end_date'));
        $paymentMethod = trim((string) ($this->request->getGet('payment_method') ?? ''));
        $status        = trim((string) ($this->request->getGet('status') ?? ''));

        $transactions = $this->getFilteredTransactions($startDate, $endDate, $paymentMethod, $status);

        $totalRevenue  = 0.0;
        $activeCount   = 0;
        $paymentTotals = ['Cash' => 0.0, 'QRIS' => 0.0, 'Transfer' => 0.0];

        foreach ($transactions as $trx) {
            if (($trx['status'] ?? 'success') !== 'cancelled') {
                $amt = (float) $trx['total_amount'];
                $totalRevenue += $amt;
                $activeCount++;
                $pm = $trx['payment_method'] ?? 'Cash';
                if (! isset($paymentTotals[$pm])) {
                    $paymentTotals[$pm] = 0.0;
                }
                $paymentTotals[$pm] += $amt;
            }
        }

        return view('admin/reports/transactions', [
            'title'          => 'Laporan Transaksi Penjualan',
            'transactions'   => $transactions,
            'total_revenue'  => $totalRevenue,
            'total_trx'      => $activeCount,
            'payment_totals' => $paymentTotals,
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'payment_method' => $paymentMethod,
            'status_filter'  => $status,
            'setting'        => $this->getShopSetting(),
        ]);
    }

    public function getDetail($id)
    {
        $db          = \Config\Database::connect();
        $transaction = $db->table('transactions t')
            ->select('t.*, u.name as cashier_name')
            ->join('users u', 'u.id = t.user_id', 'left')
            ->where('t.id', (int) $id)
            ->get()
            ->getRowArray();

        if (! $transaction) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Transaksi tidak ditemukan']);
        }

        // Single query join — fixes generic "Layanan Cukur"/"Produk" bug & eliminates N+1
        $details = $db->table('transaction_details td')
            ->select("td.*, COALESCE(td.item_name_snapshot, CASE WHEN td.item_type = 'service' THEN s.service_name ELSE p.product_name END) as item_name, u.name as barber_name, pb.batch_number", false)
            ->join('services s', "td.item_type = 'service' AND s.id = td.item_id", 'left')
            ->join('products p', "td.item_type = 'product' AND p.id = td.item_id", 'left')
            ->join('users u', 'u.id = td.barber_id', 'left')
            ->join('product_batches pb', 'pb.id = td.batch_id', 'left')
            ->where('td.transaction_id', (int) $id)
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'transaction' => $transaction,
            'details'     => $details,
        ]);
    }

    public function cancel($id)
    {
        // Restrict transaction void to Administrator only to prevent cashier fraud & shift tampering
        if (strtolower((string) session()->get('role')) !== 'admin') {
            return redirect()->back()->with('error', 'Hanya Administrator yang berwenang membatalkan (void) transaksi.');
        }

        $id     = (int) $id;
        $reason = trim((string) $this->request->getPost('cancellation_reason'));

        if ($reason === '') {
            return redirect()->back()->with('error', 'Alasan pembatalan wajib diisi!');
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            // Lock transaction row to prevent double-cancel race condition
            $transaction = $db->query('SELECT * FROM transactions WHERE id = ? FOR UPDATE', [$id])->getRowArray();

            if (! $transaction) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Data transaksi tidak ditemukan.');
            }

            if (($transaction['status'] ?? 'success') === 'cancelled') {
                $db->transRollback();
                return redirect()->back()->with('error', 'Transaksi ini sudah pernah dibatalkan sebelumnya.');
            }

            $now = date('Y-m-d H:i:s');

            // 1. Mark transaction cancelled
            $db->table('transactions')->where('id', $id)->update([
                'status'              => 'cancelled',
                'cancellation_reason' => $reason,
                'updated_at'          => $now,
            ]);

            // 2. Restore stock to exact FEFO batches & products using $row['item_id'] (FIXED from $row['id'])
            $details            = $db->table('transaction_details')->where('transaction_id', $id)->get()->getResultArray();
            $affectedProductIds = [];

            foreach ($details as $row) {
                if ($row['item_type'] === 'product') {
                    $productId = (int) $row['item_id'];
                    $qty       = (int) $row['quantity'];

                    if (! empty($row['batch_id'])) {
                        $batch = $db->query('SELECT * FROM product_batches WHERE id = ? FOR UPDATE', [(int) $row['batch_id']])->getRowArray();
                        if ($batch) {
                            $db->table('product_batches')->where('id', $batch['id'])->update([
                                'qty_remaining' => (int) $batch['qty_remaining'] + $qty,
                                'updated_at'    => $now,
                            ]);
                        }
                    } else {
                        // Legacy transaction without batch_id: restore to latest batch if available
                        $latestBatch = $db->query(
                            'SELECT * FROM product_batches WHERE product_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                            [$productId]
                        )->getRowArray();

                        if ($latestBatch) {
                            $db->table('product_batches')->where('id', $latestBatch['id'])->update([
                                'qty_remaining' => (int) $latestBatch['qty_remaining'] + $qty,
                                'updated_at'    => $now,
                            ]);
                        } else {
                            // No batches exist at all -> increment products.stock directly
                            $db->query('UPDATE products SET stock = stock + ?, updated_at = ? WHERE id = ?', [$qty, $now, $productId]);
                        }
                    }

                    $affectedProductIds[$productId] = true;
                }
            }

            // Deactivate detail lines so commissions & analytics exclude cancelled sales
            $db->table('transaction_details')->where('transaction_id', $id)->update(['is_active' => 0]);

            // Reverse customer loyalty points & visit count if transaction belonged to a member
            if (! empty($transaction['customer_id'])) {
                $cust = $db->query('SELECT * FROM customers WHERE id = ? FOR UPDATE', [(int) $transaction['customer_id']])->getRowArray();
                if ($cust) {
                    $db->table('customers')->where('id', (int) $cust['id'])->update([
                        'points'       => max(0, (int) $cust['points'] - (int) ($transaction['points_earned'] ?? 0)),
                        'total_visits' => max(0, (int) $cust['total_visits'] - 1),
                        'total_spent'  => max(0, (float) $cust['total_spent'] - (float) $transaction['total_amount']),
                        'updated_at'   => $now,
                    ]);
                }
            }

            // Restore voucher usage count if a voucher was used
            if (! empty($transaction['voucher_id'])) {
                $v = $db->query('SELECT * FROM vouchers WHERE id = ? FOR UPDATE', [(int) $transaction['voucher_id']])->getRowArray();
                if ($v) {
                    $db->table('vouchers')->where('id', (int) $v['id'])->update([
                        'used_count' => max(0, (int) $v['used_count'] - 1),
                        'updated_at' => $now,
                    ]);
                }
            }

            // Unlink associated queue if any so it does not remain erroneously marked completed for a voided bill
            if (! empty($transaction['queue_id'])) {
                $db->table('service_queues')
                    ->where('id', (int) $transaction['queue_id'])
                    ->where('transaction_id', $id)
                    ->update([
                        'status'         => 'cancelled',
                        'transaction_id' => null,
                        'updated_at'     => $now,
                    ]);
            }

            // Lock affected products in canonical ID order, re-sync products.stock & log Kartu Stok (Barang Masuk - Void)
            $sortedPids     = array_keys($affectedProductIds);
            sort($sortedPids);
            $productStockMap = [];
            foreach ($sortedPids as $productId) {
                $db->query('SELECT id FROM products WHERE id = ? FOR UPDATE', [$productId]);
                $sumRow = $db->table('product_batches')
                    ->select('COUNT(id) as cnt, COALESCE(SUM(qty_remaining), 0) as total_stock', false)
                    ->where('product_id', $productId)
                    ->get()
                    ->getRowArray();

                if ((int) ($sumRow['cnt'] ?? 0) > 0) {
                    $bal = (int) ($sumRow['total_stock'] ?? 0);
                    $db->table('products')->where('id', $productId)->update([
                        'stock'      => $bal,
                        'updated_at' => $now,
                    ]);
                    $productStockMap[$productId] = $bal;
                } else {
                    $pRow = $db->table('products')->select('stock')->where('id', $productId)->get()->getRowArray();
                    $productStockMap[$productId] = (int) ($pRow['stock'] ?? 0);
                }
            }

            foreach ($details as $row) {
                if ($row['item_type'] === 'product') {
                    $pid = (int) $row['item_id'];
                    StockMovementModel::logMovement(
                        $db,
                        $pid,
                        ! empty($row['batch_id']) ? (int) $row['batch_id'] : null,
                        'in',
                        'pos_void',
                        $transaction['invoice_code'],
                        (int) $row['quantity'],
                        $productStockMap[$pid] ?? 0,
                        (float) ($row['unit_cost'] ?? 0),
                        'Pengembalian stok dari Void Transaksi (' . $reason . ')'
                    );
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Gagal membatalkan transaksi.');
            }

            $db->transCommit();
            $this->recordLog('Membatalkan transaksi [' . $transaction['invoice_code'] . '] - Alasan: ' . $reason);

            return redirect()->back()->with('success', 'Transaksi ' . $transaction['invoice_code'] . ' berhasil dibatalkan dan stok produk telah dikembalikan.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Cancel transaction error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat membatalkan transaksi.');
        }
    }

    public function exportCsv()
    {
        $startDate     = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate       = $this->sanitizeDate($this->request->getGet('end_date'));
        $paymentMethod = trim((string) ($this->request->getGet('payment_method') ?? ''));
        $status        = trim((string) ($this->request->getGet('status') ?? ''));

        $transactions = $this->getFilteredTransactions($startDate, $endDate, $paymentMethod, $status);

        $headers = ['Invoice', 'Tanggal', 'Pelanggan', 'Kasir', 'Metode', 'Subtotal', 'Diskon', 'PPN', 'Total', 'Status', 'Alasan Batal'];
        $rows    = [];
        foreach ($transactions as $t) {
            $rows[] = [
                $t['invoice_code'],
                $t['created_at'],
                $t['customer_name'],
                $t['cashier_name'] ?? '-',
                $t['payment_method'],
                $t['subtotal'] ?? $t['total_amount'],
                $t['discount_amount'] ?? 0,
                $t['ppn_amount'] ?? 0,
                $t['total_amount'],
                $t['status'] ?? 'success',
                $t['cancellation_reason'] ?? '',
            ];
        }

        return $this->csvResponse('laporan-transaksi-' . date('Ymd') . '.csv', $headers, $rows);
    }
}
