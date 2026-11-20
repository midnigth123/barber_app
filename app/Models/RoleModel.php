<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table         = 'roles';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['name', 'display_name', 'description', 'permissions'];

    public const PERMISSION_GROUPS = [
        'Operasional Harian' => [
            'dashboard' => 'Dashboard Ringkasan',
            'queues'    => 'Antrean & Booking Layanan',
            'pos'       => 'Kasir (POS) & Cetak Struk',
            'shifts'    => 'Shift Kasir & Tutup Kasir',
            'customers' => 'Pelanggan / Member & Poin Loyalitas',
            'barbers'   => 'Performa & Komisi Kapster',
        ],
        'Manajemen Pegawai (HR & Gaji)' => [
            'attendance_self' => 'Absensi, Lembur & Slip Gaji Pribadi',
            'employees'       => 'Data Pegawai & Laporan Absensi',
            'overtime'        => 'Persetujuan Lembur Pegawai',
            'payroll'         => 'Generate & Pembayaran Gaji (Payroll)',
        ],
        'Master & Inventori' => [
            'services'     => 'Layanan, Kategori & Tarif Komisi',
            'products'     => 'Master Produk, Import CSV & Batch FEFO',
            'stock_card'   => 'Kartu Stok (Barang Masuk & Keluar)',
            'receiving'    => 'Penerimaan Produk (Restock)',
            'stock_opname' => 'Stok Opname',
            'waste'        => 'Produk Rusak / Waste',
            'expenses'     => 'Pengeluaran Operasional',
            'suppliers'    => 'Master Supplier / Pemasok',
            'vouchers'     => 'Voucher & Promo Diskon POS',
        ],
        'Laporan & Keuangan' => [
            'reports_transactions' => 'Riwayat & Pembatalan Transaksi',
            'reports_finance'      => 'Laporan Laba Rugi (P&L) & Neraca',
            'reports_inventory'    => 'Laporan Pengeluaran, Opname & Waste',
        ],
        'Sistem & Keamanan' => [
            'users'    => 'Daftar Pengguna, Role & Log Aktivitas',
            'settings' => 'Pengaturan Toko, Logo & PPN',
        ],
    ];

    public const DEFAULT_PERMISSIONS = [
        'admin' => [
            'dashboard', 'queues', 'pos', 'shifts', 'customers', 'barbers',
            'attendance_self', 'employees', 'overtime', 'payroll',
            'services', 'products', 'stock_card', 'receiving', 'stock_opname', 'waste', 'expenses', 'suppliers', 'vouchers',
            'reports_transactions', 'reports_finance', 'reports_inventory',
            'users', 'settings',
        ],
        'cashier' => [
            'dashboard', 'queues', 'pos', 'shifts', 'customers', 'attendance_self', 'reports_transactions',
        ],
        'barber' => [
            'dashboard', 'queues', 'barbers', 'attendance_self',
        ],
    ];

    public static function getAllPermissionLabels(): array
    {
        $flat = [];
        foreach (self::PERMISSION_GROUPS as $items) {
            foreach ($items as $k => $v) {
                $flat[$k] = $v;
            }
        }
        return $flat;
    }

    public function getPermissionsForRole(string $roleName): array
    {
        $roleName = strtolower(trim($roleName));
        if ($roleName === 'admin') {
            return array_keys(self::getAllPermissionLabels());
        }

        $row = $this->where('name', $roleName)->first();
        if ($row && ! empty($row['permissions'])) {
            $decoded = json_decode($row['permissions'], true);
            if (is_array($decoded)) {
                // Backward-compatible expansion for legacy 'reports' permission
                if (in_array('reports', $decoded, true)) {
                    $decoded = array_values(array_unique(array_merge($decoded, ['reports_transactions', 'reports_finance', 'reports_inventory'])));
                }
                return $decoded;
            }
        }

        return self::DEFAULT_PERMISSIONS[$roleName] ?? [];
    }
}
