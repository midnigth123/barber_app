<?php

namespace App\Controllers\Admin\Reports;

use App\Controllers\BaseController;
use App\Models\ProductWasteModel;

class Waste extends BaseController
{
    public function index()
    {
        $model     = new ProductWasteModel();
        $startDate = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date'));

        $wastes = $model->getFilteredWaste($startDate, $endDate);

        return view('admin/reports/waste', [
            'title'      => 'Laporan Produk Rusak / Waste',
            'wastes'     => $wastes,
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'setting'    => $this->getShopSetting(),
        ]);
    }

    public function exportCsv()
    {
        $model     = new ProductWasteModel();
        $startDate = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date'));
        $wastes    = $model->getFilteredWaste($startDate, $endDate);

        $headers = ['Kode Waste', 'Tanggal', 'Produk', 'No. Batch', 'Qty', 'Estimasi Kerugian (Rp)', 'Alasan', 'Catatan'];
        $rows    = [];
        foreach ($wastes as $w) {
            $rows[] = [
                $w['waste_code'] ?? '-',
                $w['waste_date'] ?? '-',
                $w['product_name'] ?? '-',
                $w['batch_number'] ?? '-',
                $w['qty_waste'],
                $w['estimated_loss'] ?? 0,
                $w['reason'] ?? '-',
                $w['notes'] ?? '',
            ];
        }

        return $this->csvResponse('laporan-waste-' . date('Ymd') . '.csv', $headers, $rows);
    }
}
