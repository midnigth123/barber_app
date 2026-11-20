<?php

namespace App\Models;

use CodeIgniter\Model;

class ProfitLossReportModel extends Model
{
    public function getProfitLossData(?string $startDate = null, ?string $endDate = null): array
    {
        $db = \Config\Database::connect();

        // 1. Active transactions summary (excluding cancelled)
        $trxBuilder = $db->table('transactions')
            ->where('status !=', 'cancelled')
            ->where('is_active', 1);

        if (! empty($startDate)) {
            $trxBuilder->where('created_at >=', $startDate . ' 00:00:00');
        }
        if (! empty($endDate)) {
            $trxBuilder->where('created_at <=', $endDate . ' 23:59:59');
        }

        $trxRow = $trxBuilder
            ->select('COUNT(id) as trx_count, COALESCE(SUM(total_amount), 0) as gross_collected, COALESCE(SUM(ppn_amount), 0) as total_ppn, COALESCE(SUM(discount_amount), 0) as total_discount')
            ->get()
            ->getRowArray();

        $grossCollected = (float) ($trxRow['gross_collected'] ?? 0);
        $totalPpn       = (float) ($trxRow['total_ppn'] ?? 0);
        $totalDiscount  = (float) ($trxRow['total_discount'] ?? 0);
        $netRevenue     = max(0, $grossCollected - $totalPpn);

        // 2. Service vs product breakdown, COGS (HPP), and barber commission
        $detBuilder = $db->table('transaction_details td')
            ->join('transactions t', 't.id = td.transaction_id', 'inner')
            ->where('t.status !=', 'cancelled')
            ->where('t.is_active', 1)
            ->where('td.is_active', 1);

        if (! empty($startDate)) {
            $detBuilder->where('t.created_at >=', $startDate . ' 00:00:00');
        }
        if (! empty($endDate)) {
            $detBuilder->where('t.created_at <=', $endDate . ' 23:59:59');
        }

        $detRow = $detBuilder
            ->select("
                COALESCE(SUM(CASE WHEN td.item_type = 'service' THEN td.price * td.quantity ELSE 0 END), 0) as service_revenue,
                COALESCE(SUM(CASE WHEN td.item_type = 'product' THEN td.price * td.quantity ELSE 0 END), 0) as product_revenue,
                COALESCE(SUM(CASE WHEN td.item_type = 'product' THEN td.unit_cost * td.quantity ELSE 0 END), 0) as total_cogs,
                COALESCE(SUM(td.commission_earned), 0) as total_commission
            ", false)
            ->get()
            ->getRowArray();

        $serviceRevenue  = (float) ($detRow['service_revenue'] ?? 0);
        $productRevenue  = (float) ($detRow['product_revenue'] ?? 0);
        $totalCogs       = (float) ($detRow['total_cogs'] ?? 0);
        $totalCommission = (float) ($detRow['total_commission'] ?? 0);

        // 3. Operating expenses
        $expBuilder = $db->table('expenses');
        if (! empty($startDate)) {
            $expBuilder->where('expense_date >=', $startDate);
        }
        if (! empty($endDate)) {
            $expBuilder->where('expense_date <=', $endDate);
        }
        $expRow       = $expBuilder->select('COALESCE(SUM(amount), 0) as total_expense')->get()->getRowArray();
        $totalExpense = (float) ($expRow['total_expense'] ?? 0);

        // 4. Paid Payroll Expense (excluding commission_amount so barber commission is NEVER double-counted!)
        $payrollBuilder = $db->table('employee_payrolls')->where('status', 'paid');
        if (! empty($startDate)) {
            $payrollBuilder->where('paid_at >=', $startDate . ' 00:00:00');
        }
        if (! empty($endDate)) {
            $payrollBuilder->where('paid_at <=', $endDate . ' 23:59:59');
        }
        $payrollRow   = $payrollBuilder->select('COALESCE(SUM(GREATEST(0, net_salary - commission_amount)), 0) as payroll_expense', false)->get()->getRowArray();
        $payrollCost  = (float) ($payrollRow['payroll_expense'] ?? 0);

        // 5. Inventory waste loss
        $wasteBuilder = $db->table('product_wastes pw')
            ->join('product_batches pb', 'pb.id = pw.batch_id', 'left');
        if (! empty($startDate)) {
            $wasteBuilder->where('pw.waste_date >=', $startDate);
        }
        if (! empty($endDate)) {
            $wasteBuilder->where('pw.waste_date <=', $endDate);
        }
        $wasteRow  = $wasteBuilder->select('COALESCE(SUM(pw.qty_waste * COALESCE(pb.unit_cost, 0)), 0) as waste_loss')->get()->getRowArray();
        $wasteLoss = (float) ($wasteRow['waste_loss'] ?? 0);

        $grossProfit = $netRevenue - $totalCogs - $totalCommission;
        $netProfit   = $grossProfit - $totalExpense - $payrollCost - $wasteLoss;

        return [
            'trx_count'        => (int) ($trxRow['trx_count'] ?? 0),
            'gross_collected'  => $grossCollected,
            'total_ppn'        => $totalPpn,
            'total_discount'   => $totalDiscount,
            'total_revenue'    => $netRevenue,
            'service_revenue'  => $serviceRevenue,
            'product_revenue'  => $productRevenue,
            'total_cogs'       => $totalCogs,
            'total_commission' => $totalCommission,
            'payroll_cost'     => $payrollCost,
            'waste_loss'       => $wasteLoss,
            'total_expense'    => $totalExpense,
            'total_expenses'   => $totalExpense,
            'gross_profit'     => $grossProfit,
            'net_profit'       => $netProfit,
        ];
    }
}
