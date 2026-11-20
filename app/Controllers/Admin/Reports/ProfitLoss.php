<?php

namespace App\Controllers\Admin\Reports;

use App\Controllers\BaseController;
use App\Models\ProfitLossReportModel;

class ProfitLoss extends BaseController
{
    public function index()
    {
        $model     = new ProfitLossReportModel();
        $startDate = $this->sanitizeDate($this->request->getGet('start_date')) ?? date('Y-m-01');
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date')) ?? date('Y-m-d');

        $report = $model->getProfitLossData($startDate, $endDate);

        return view('admin/reports/profit_loss', array_merge($report, [
            'title'      => 'Laporan Laba Rugi (Profit & Loss)',
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'setting'    => $this->getShopSetting(),
        ]));
    }

    public function exportCsv()
    {
        $model     = new ProfitLossReportModel();
        $startDate = $this->sanitizeDate($this->request->getGet('start_date')) ?? date('Y-m-01');
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date')) ?? date('Y-m-d');

        $r = $model->getProfitLossData($startDate, $endDate);

        $headers = ['Komponen', 'Nominal (Rp)'];
        $rows    = [
            ['Periode', "{$startDate} s/d {$endDate}"],
            ['Pendapatan Jasa Cukur / Grooming', $r['service_revenue']],
            ['Pendapatan Penjualan Produk', $r['product_revenue']],
            ['Total Diskon', -$r['total_discount']],
            ['Pendapatan Bersih (Excl. PPN)', $r['total_revenue']],
            ['HPP Produk Terjual (COGS)', -$r['total_cogs']],
            ['Komisi Kapster', -$r['total_commission']],
            ['Laba Kotor (Gross Profit)', $r['gross_profit']],
            ['Pengeluaran Operasional', -$r['total_expense']],
            ['Beban Gaji & Tunjangan Pegawai', -$r['payroll_cost']],
            ['Kerugian Produk Rusak/Waste', -$r['waste_loss']],
            ['Laba / Rugi Bersih (Net Profit)', $r['net_profit']],
            ['PPN Terkumpul (Titipan Pajak)', $r['total_ppn']],
        ];

        return $this->csvResponse("laporan-laba-rugi-{$startDate}-sd-{$endDate}.csv", $headers, $rows);
    }
}
