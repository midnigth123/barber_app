<?php

namespace App\Controllers\Admin\Reports;

use App\Controllers\BaseController;
use App\Models\ExpenseReportModel;

class Expenses extends BaseController
{
    public function index()
    {
        $model     = new ExpenseReportModel();
        $startDate = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date'));

        $expenses = $model->getFilteredExpenses($startDate, $endDate);

        return view('admin/reports/expenses', [
            'title'      => 'Laporan Pengeluaran Operasional',
            'expenses'   => $expenses,
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'setting'    => $this->getShopSetting(),
        ]);
    }

    public function exportCsv()
    {
        $model     = new ExpenseReportModel();
        $startDate = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date'));
        $expenses  = $model->getFilteredExpenses($startDate, $endDate);

        $headers = ['Tanggal', 'Judul Pengeluaran', 'Kategori', 'Nominal (Rp)', 'Keterangan', 'Dicatat Oleh'];
        $rows    = [];
        foreach ($expenses as $e) {
            $rows[] = [
                $e['expense_date'],
                $e['title'],
                $e['category'],
                $e['amount'],
                $e['description'] ?? '',
                $e['created_by_name'] ?? '-',
            ];
        }

        return $this->csvResponse('laporan-pengeluaran-' . date('Ymd') . '.csv', $headers, $rows);
    }
}
