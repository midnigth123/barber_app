<?php

namespace App\Controllers\Admin\Reports;

use App\Controllers\BaseController;

class BalanceSheet extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        // 1. Cash Inflows: Active non-cancelled POS transactions
        $revRow = $db->table('transactions')
            ->select('COALESCE(SUM(total_amount), 0) as total_inflow, COALESCE(SUM(ppn_amount), 0) as total_ppn')
            ->where('status !=', 'cancelled')
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        $totalInflow = (float) ($revRow['total_inflow'] ?? 0);
        $ppnPayable  = (float) ($revRow['total_ppn'] ?? 0);

        // 2. Cash Outflows: Operating expenses + confirmed inventory purchases + paid barber commissions
        $expRow        = $db->table('expenses')->select('COALESCE(SUM(amount), 0) as total')->get()->getRowArray();
        $totalExpenses = (float) ($expRow['total'] ?? 0);

        $purchaseRow    = $db->table('product_purchases')
            ->select('COALESCE(SUM(qty_received * purchase_price), 0) as total')
            ->where('status', 'confirmed')
            ->get()
            ->getRowArray();
        $totalPurchases = (float) ($purchaseRow['total'] ?? 0);

        $payoutRow       = $db->table('barber_commission_payouts')
            ->select('COALESCE(SUM(total_commission), 0) as total')
            ->get()
            ->getRowArray();
        $totalCommissionPaid = (float) ($payoutRow['total'] ?? 0);

        // Paid payrolls excluding commission_amount (commission_amount is already counted in barber_commission_payouts)
        $payrollRow = $db->table('employee_payrolls')
            ->select('COALESCE(SUM(GREATEST(0, net_salary - commission_amount)), 0) as total', false)
            ->where('status', 'paid')
            ->get()
            ->getRowArray();
        $totalPayrollPaid = (float) ($payrollRow['total'] ?? 0);

        $cashOnHand = $totalInflow - $totalExpenses - $totalPurchases - $totalCommissionPaid - $totalPayrollPaid;

        // 3. Inventory Asset Value: SUM(product_batches.qty_remaining * unit_cost) for active products
        // Fixes fatal $this->db->raw() crash & non-existent products.purchase_price column
        $invRow = $db->table('product_batches pb')
            ->select('COALESCE(SUM(pb.qty_remaining * COALESCE(pb.unit_cost, 0)), 0) as total_inventory')
            ->join('products p', 'p.id = pb.product_id', 'inner')
            ->where('p.is_active', 1)
            ->where('pb.qty_remaining >', 0)
            ->get()
            ->getRowArray();
        $inventoryValue = (float) ($invRow['total_inventory'] ?? 0);

        $totalAssets = $cashOnHand + $inventoryValue;

        // 4. Liabilities: Unpaid barber commissions + PPN payable
        $commEarnedRow = $db->table('transaction_details td')
            ->select('COALESCE(SUM(td.commission_earned), 0) as total')
            ->join('transactions t', 't.id = td.transaction_id', 'inner')
            ->where('td.is_active', 1)
            ->where('t.status !=', 'cancelled')
            ->where('t.is_active', 1)
            ->get()
            ->getRowArray();
        $totalCommissionEarned = (float) ($commEarnedRow['total'] ?? 0);
        $unpaidCommissions     = max(0, round($totalCommissionEarned - $totalCommissionPaid, 2));

        $totalLiabilities = $unpaidCommissions + $ppnPayable;

        // 5. Equity (Retained Earnings / Net Owner Equity = Total Assets - Total Liabilities)
        $totalEquity = $totalAssets - $totalLiabilities;
        $totalPasiva = $totalLiabilities + $totalEquity;

        return view('admin/reports/balance_sheet', [
            'title'               => 'Laporan Neraca Keuangan (Balance Sheet)',
            'cash_on_hand'        => $cashOnHand,
            'inventory_value'     => $inventoryValue,
            'total_assets'        => $totalAssets,
            'unpaid_commissions'  => $unpaidCommissions,
            'ppn_payable'         => $ppnPayable,
            'total_liabilities'   => $totalLiabilities,
            'total_equity'        => $totalEquity,
            'total_pasiva'        => $totalPasiva,
            'total_inflow'        => $totalInflow,
            'total_expenses'      => $totalExpenses,
            'total_purchases'     => $totalPurchases,
            'total_comm_paid'     => $totalCommissionPaid,
            'setting'             => $this->getShopSetting(),
        ]);
    }
}
