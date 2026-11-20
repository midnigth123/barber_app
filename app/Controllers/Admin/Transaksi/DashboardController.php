<?php

namespace App\Controllers\Admin\Transaksi;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\ServiceModel;

class DashboardController extends BaseController
{
    public function index()
    {
        $db           = \Config\Database::connect();
        $serviceModel = new ServiceModel();
        $productModel = new ProductModel();

        // 1. 7-day daily revenue in ONE grouped query (excluding cancelled transactions)
        $start7Days = date('Y-m-d', strtotime('-6 days'));
        $today      = date('Y-m-d');

        $revRows = $db->table('transactions')
            ->select('DATE(created_at) as trx_date, COALESCE(SUM(total_amount), 0) as daily_total')
            ->where('status !=', 'cancelled')
            ->where('is_active', 1)
            ->where('created_at >=', $start7Days . ' 00:00:00')
            ->where('created_at <=', $today . ' 23:59:59')
            ->groupBy('DATE(created_at)')
            ->get()
            ->getResultArray();

        $revMap = [];
        foreach ($revRows as $r) {
            $revMap[$r['trx_date']] = (float) $r['daily_total'];
        }

        $chartLabels = [];
        $chartData   = [];
        for ($i = 6; $i >= 0; $i--) {
            $dateStr       = date('Y-m-d', strtotime("-{$i} days"));
            $chartLabels[] = date('d M', strtotime($dateStr));
            $chartData[]   = $revMap[$dateStr] ?? 0.0;
        }
        $todayRevenue = $revMap[$today] ?? 0.0;

        // 2. Current month expenses (strictly YEAR + MONTH range so index is used and multi-year doesn't mix)
        $monthStart = date('Y-m-01');
        $monthEnd   = date('Y-m-t');
        $expRow     = $db->table('expenses')
            ->select('COALESCE(SUM(amount), 0) as total')
            ->where('expense_date >=', $monthStart)
            ->where('expense_date <=', $monthEnd)
            ->get()
            ->getRowArray();
        $monthExpenses = (float) ($expRow['total'] ?? 0);

        // 3. Active low-stock products (stock <= min_stock)
        $lowStockProducts = $db->table('products')
            ->where('is_active', 1)
            ->where('stock <= COALESCE(min_stock, 5)', null, false)
            ->orderBy('stock', 'ASC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // 4. Expiring or already-expired batches within +30 days
        $next30Days      = date('Y-m-d', strtotime('+30 days'));
        $expiringBatches = $db->table('product_batches pb')
            ->select('pb.*, p.product_name')
            ->join('products p', 'p.id = pb.product_id', 'inner')
            ->where('p.is_active', 1)
            ->where('pb.qty_remaining >', 0)
            ->where('pb.expired_date IS NOT NULL', null, false)
            ->where('pb.expired_date <=', $next30Days)
            ->orderBy('pb.expired_date', 'ASC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // 5. Today's active queue count (waiting + in_service)
        $activeQueueCount = $db->table('service_queues')
            ->where("DATE(COALESCE(scheduled_at, created_at)) =", $today)
            ->whereIn('status', ['waiting', 'in_service'])
            ->countAllResults();

        // 6. Top 5 services this month
        $topServices = $db->table('transaction_details td')
            ->select("COALESCE(td.item_name_snapshot, s.service_name) as item_name, SUM(td.quantity) as total_qty, SUM(td.price * td.quantity) as total_sales")
            ->join('transactions t', 't.id = td.transaction_id', 'inner')
            ->join('services s', 's.id = td.item_id', 'left')
            ->where('td.item_type', 'service')
            ->where('td.is_active', 1)
            ->where('t.status !=', 'cancelled')
            ->where('t.created_at >=', $monthStart . ' 00:00:00')
            ->groupBy('td.item_id, item_name')
            ->orderBy('total_qty', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // 7. Recent 5 transactions
        $recentTransactions = $db->table('transactions')
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('admin/dashboard/index', [
            'title'               => 'Dashboard Ringkasan',
            'total_services'      => $serviceModel->where('is_active', 1)->countAllResults(),
            'total_products'      => $productModel->where('is_active', 1)->countAllResults(),
            'today_revenue'       => $todayRevenue,
            'month_expenses'      => $monthExpenses,
            'active_queue_count'  => $activeQueueCount,
            'chart_labels'        => $chartLabels,
            'chart_data'          => $chartData,
            'low_stock_products'  => $lowStockProducts,
            'expiring_batches'    => $expiringBatches,
            'top_services'        => $topServices,
            'recent_transactions' => $recentTransactions,
        ]);
    }
}
