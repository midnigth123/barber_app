<?php

namespace App\Controllers\Admin\Reports;

use App\Controllers\BaseController;
use App\Models\StockOpnameReportModel;

class StockOpname extends BaseController
{
    public function index()
    {
        $model     = new StockOpnameReportModel();
        $startDate = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date'));

        $opnames = $model->getFilteredStockOpname($startDate, $endDate);

        return view('admin/reports/stock_opname', [
            'title'      => 'Laporan Stok Opname',
            'opnames'    => $opnames,
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'setting'    => $this->getShopSetting(),
        ]);
    }

    public function exportCsv()
    {
        $model     = new StockOpnameReportModel();
        $startDate = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date'));
        $opnames   = $model->getFilteredStockOpname($startDate, $endDate);

        $headers = ['Kode Opname', 'Tanggal', 'Produk', 'No. Batch', 'Stok Sistem', 'Stok Fisik', 'Selisih', 'Catatan'];
        $rows    = [];
        foreach ($opnames as $o) {
            $rows[] = [
                $o['opname_code'] ?? '-',
                $o['opname_date'] ?? '-',
                $o['product_name'] ?? '-',
                $o['batch_number'] ?? '-',
                $o['system_stock'],
                $o['physical_stock'],
                $o['difference'],
                $o['notes'] ?? '',
            ];
        }

        return $this->csvResponse('laporan-stok-opname-' . date('Ymd') . '.csv', $headers, $rows);
    }
}
