<?php

namespace App\Controllers\Admin\Reports;

use App\Controllers\BaseController;
use App\Models\ProfitLossReportModel;

class ProfitLoss extends BaseController
{
    protected $profitLossModel;
    protected $db;

    public function __construct()
    {
        $this->profitLossModel = new ProfitLossReportModel();
        $this->db = \Config\Database::connect(); // Tambahkan koneksi db jika butuh ambil rincian
    }

    public function index()
    {
        $startDate = $this->request->getGet('start_date') ?? date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?? date('Y-m-t');

        // Ambil data utama dari model
        $reportData = $this->profitLossModel->getProfitLossData($startDate, $endDate);

        // Ambil rincian data transaksi & pengeluaran untuk tabel di view
        $transactions = $this->db->table('transactions')
            ->where('created_at >=', $startDate . ' 00:00:00')
            ->where('created_at <=', $endDate . ' 23:59:59')
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        $expensesList = $this->db->table('expenses')
            ->where('expense_date >=', $startDate)
            ->where('expense_date <=', $endDate)
            ->orderBy('expense_date', 'DESC')
            ->get()->getResultArray();

        $data = [
            'title'          => 'Laporan Laba Rugi',
            'total_revenue'  => $reportData['total_revenue'] ?? 0,
            'total_expenses' => $reportData['total_expense'] ?? 0, // Diubah pakai 's' agar cocok dengan view
            'net_profit'     => $reportData['net_profit'] ?? 0,
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'transactions'   => $transactions,   // Ditambahkan untuk tabel view
            'expenses_list'  => $expensesList    // Ditambahkan untuk tabel view
        ];

        return view('admin/reports/profit_loss', $data);
    }
}
