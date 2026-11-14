<?php

namespace App\Controllers\Admin\Reports;

use App\Controllers\BaseController;

class BalanceSheet extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function index()
    {
        // 1. ASET LANCAR: Kas di Tangan
        // Akumulasi seluruh pendapatan kas dikurangi seluruh pengeluaran dari awal berdiri
        $totalRevenueAll = $this->db->table('transactions')->selectSum('total_amount')->get()->getRow()->total_amount ?? 0;
        $totalExpenseAll = $this->db->table('expenses')->selectSum('amount')->get()->getRow()->amount ?? 0;
        $cashOnHand = $totalRevenueAll - $totalExpenseAll;

        // 2. ASET TETAP / PERSEDIAAN: Nilai Stok Barang (Inventory)
        $inventoryAsset = 0;
        if ($this->db->table('products')->countAllResults() > 0) {
            $inventoryAsset = $this->db->table('products')
                ->selectSum($this->db->raw('stock * purchase_price'), 'total')
                ->get()->getRow()->total ?? 0;
        }

        // Total Aktiva (Aset)
        $totalAssets = $cashOnHand + $inventoryAsset;

        // 3. KEWAJIBAN (Liabilitas): Utang Usaha
        // Karena belum ada modul utang, kita set 0 terlebih dahulu secara default
        $totalLiabilities = 0;

        // 4. EKUITAS (Modal Usaha)
        // Dalam persamaan neraca (Aset = Kewajiban + Modal), maka Modal = Total Aset - Utang
        $totalEquity = $totalAssets - $totalLiabilities;

        $data = [
            'title'             => 'Laporan Neraca',
            'cash_on_hand'      => $cashOnHand,
            'inventory_asset'   => $inventoryAsset,
            'total_assets'      => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity'      => $totalEquity
        ];

        return view('admin/reports/balance_sheet', $data);
    }
}
