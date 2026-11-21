<?php
$session     = session();
$userRole    = strtolower((string) ($session->get('role') ?? 'guest'));
$isSuperadmin = (bool) $session->get('is_superadmin');
$isImpersonating = (bool) $session->get('superadmin_impersonating');
$tenantName  = (string) ($session->get('tenant_name') ?? '');
$tenantDb    = (string) ($session->get('tenant_db') ?? '');
$permissions = $session->get('permissions');
if (! is_array($permissions)) {
    $permissions = ($userRole === 'admin') ? array_keys(\App\Models\RoleModel::getAllPermissionLabels()) : [];
}
$can = static function (string ...$perms) use ($userRole, $permissions): bool {
    if ($userRole === 'admin') {
        return true;
    }
    foreach ($perms as $p) {
        if (in_array($p, $permissions, true)) {
            return true;
        }
    }
    return false;
};

$currentPath = trim(service('uri')->getPath(), '/');
if (str_starts_with($currentPath, 'index.php/')) {
    $currentPath = substr($currentPath, strlen('index.php/'));
}
$isActive = static function (string $prefix, bool $exact = false) use ($currentPath): bool {
    return $exact ? ($currentPath === $prefix) : ($currentPath === $prefix || str_starts_with($currentPath, $prefix . '/'));
};

$roleLabelMap = [
    'admin'   => 'Owner / Admin',
    'cashier' => 'Kasir',
    'barber'  => 'Barber / Kapster',
];
$roleLabel = $roleLabelMap[$userRole] ?? ucfirst($userRole);

$shopSetting = (new \App\Models\SettingModel())->find(1) ?? [];
$shopName    = $shopSetting['shop_name'] ?? 'Barber App';
$pageTitle   = $title ?? 'Dashboard';

$servicesOpen  = $isActive('admin/services');
$productsOpen  = $isActive('admin/products') || $isActive('admin/suppliers');
$employeesOpen = $isActive('admin/employees');
$reportsOpen   = $isActive('admin/reports') || $isActive('admin/shifts');
$usersOpen     = $isActive('admin/users') || $isActive('admin/settings');

$layoutActiveShift   = null;
$layoutShiftCash     = 0.0;
$layoutShiftExpected = 0.0;
// Skip shift query during Superadmin impersonation or for roles without POS/shift access
if ($session->get('logged_in') && $session->get('id') && ! $isImpersonating && $can('pos', 'shifts')) {
    try {
        $layoutDb          = \Config\Database::connect();
        $layoutActiveShift = $layoutDb->table('cashier_shifts')
            ->select('id, shift_code, opened_at, opening_cash')
            ->where('user_id', (int) $session->get('id'))
            ->where('status', 'open')
            ->get()
            ->getRowArray();

        if ($layoutActiveShift) {
            $shiftSalesRow = $layoutDb->table('transactions')
                ->select("COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN total_amount ELSE 0 END), 0) as cash_sales", false)
                ->where('shift_id', (int) $layoutActiveShift['id'])
                ->where('status !=', 'cancelled')
                ->where('is_active', 1)
                ->get()
                ->getRowArray();
            $layoutShiftCash     = (float) ($shiftSalesRow['cash_sales'] ?? 0);
            $layoutShiftExpected = (float) $layoutActiveShift['opening_cash'] + $layoutShiftCash;
        }
    } catch (\Throwable $e) {
        log_message('warning', 'Layout shift summary error: ' . $e->getMessage());
        $layoutActiveShift = null;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token-name" content="<?= esc(csrf_token()) ?>">
    <meta name="csrf-token-hash" content="<?= esc(csrf_hash()) ?>">
    <title><?= esc($pageTitle) ?> — <?= esc($shopName) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon-scissors.svg') ?>?v=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --sidebar-width: 265px;
            --primary-dark: #111111;
            --primary-dark-2: #1a1a1a;
            --accent-gold: #d4af37;
            --accent-gold-hover: #c59b27;
            --bg-light: #f4f6f9;
            --text-dark: #1f2937;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-light);
            color: var(--text-dark);
            overflow-x: hidden;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background-color: var(--primary-dark);
            color: #ffffff;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1045;
            display: flex;
            flex-direction: column;
            transition: transform 0.25s ease;
            box-shadow: 4px 0 18px rgba(0, 0, 0, 0.14);
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1040;
        }

        .sidebar-backdrop.show {
            display: block;
        }

        .sidebar-header {
            padding: 20px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.15rem;
            font-weight: 800;
            color: #ffffff;
            text-decoration: none;
            letter-spacing: 0.4px;
            overflow: hidden;
        }

        .brand-logo i {
            color: var(--accent-gold);
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .brand-logo span {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-menu {
            padding: 14px 12px 24px;
            list-style: none;
            margin: 0;
            flex-grow: 1;
            overflow-y: auto;
        }

        .sidebar-menu::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 10px;
        }

        .sidebar-category {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #6b7280;
            padding: 14px 14px 6px;
            font-weight: 700;
            list-style: none;
        }

        .sidebar-item {
            margin-bottom: 3px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 14px;
            color: #a1a1aa;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }

        .sidebar-link i {
            font-size: 1.05rem;
            width: 20px;
            text-align: center;
        }

        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.06);
            color: #ffffff;
        }

        .sidebar-link.active {
            background: linear-gradient(90deg, rgba(212, 175, 55, 0.2), rgba(212, 175, 55, 0.06));
            color: var(--accent-gold);
            font-weight: 700;
            border-left: 3px solid var(--accent-gold);
        }

        .sidebar-dropdown-toggle::after {
            content: '\F282';
            font-family: 'bootstrap-icons';
            margin-left: auto;
            font-size: 0.72rem;
            transition: transform 0.25s ease;
        }

        .sidebar-dropdown-toggle[aria-expanded="true"]::after {
            transform: rotate(180deg);
        }

        .sidebar-submenu {
            list-style: none;
            padding-left: 16px;
            margin: 4px 0 6px;
        }

        .sidebar-sublink {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 12px;
            color: #9ca3af;
            text-decoration: none;
            font-size: 0.84rem;
            border-radius: 8px;
            transition: all 0.2s ease;
            margin-bottom: 2px;
        }

        .sidebar-sublink i {
            font-size: 0.92rem;
            width: 18px;
            text-align: center;
            flex-shrink: 0;
            opacity: 0.85;
        }

        .sidebar-sublink.active i,
        .sidebar-sublink:hover i {
            opacity: 1;
        }

        .sidebar-sublink:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.05);
        }

        .sidebar-sublink.active {
            color: var(--accent-gold);
            font-weight: 700;
            background-color: rgba(212, 175, 55, 0.12);
        }

        /* Main Wrapper */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.25s ease;
        }

        /* Top Navbar */
        .navbar-top {
            background-color: #ffffff;
            height: 66px;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .page-header-title {
            font-size: 1.08rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }

        .btn-sidebar-toggle {
            display: none;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            color: #111111;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            align-items: center;
            justify-content: center;
        }

        .user-profile-dropdown .dropdown-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #111827;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 10px;
            transition: background 0.2s;
        }

        .user-profile-dropdown .dropdown-toggle:hover {
            background-color: #f3f4f6;
        }

        .user-profile-dropdown .dropdown-toggle::after {
            display: none;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #d4af37, #b88f1e);
            color: #111111;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.9rem;
        }

        .user-profile-dropdown .dropdown-menu {
            border: none;
            border-radius: 14px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.14);
            min-width: 240px;
            z-index: 1035;
        }

        /* Content Body */
        .content-body {
            padding: 24px;
            flex-grow: 1;
        }

        .btn-gold {
            background-color: var(--accent-gold);
            color: #111111;
            font-weight: 700;
            border: none;
        }

        .btn-gold:hover {
            background-color: var(--accent-gold-hover);
            color: #111111;
        }

        .btn-dark-gold {
            background-color: #111111;
            color: var(--accent-gold);
            font-weight: 700;
            border: none;
        }

        .btn-dark-gold:hover {
            background-color: #262626;
            color: #f3d266;
        }

        /* Responsive Mobile & Tablet */
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-wrapper {
                margin-left: 0;
            }
            .btn-sidebar-toggle {
                display: inline-flex;
            }
            .content-body {
                padding: 16px;
            }
            .navbar-top {
                padding: 0 16px;
            }
        }

        @media print {
            .sidebar, .sidebar-backdrop, .navbar-top, .no-print {
                display: none !important;
            }
            .main-wrapper {
                margin-left: 0 !important;
            }
            .content-body {
                padding: 0 !important;
            }
        }
    </style>

    <?= $this->renderSection('styles') ?>
</head>
<body>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- SIDEBAR -->
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-header">
        <a href="<?= base_url('admin/dashboard') ?>" class="brand-logo">
            <i class="bi bi-scissors"></i>
            <span><?= esc($shopName) ?></span>
        </a>
        <button type="button" class="btn btn-sm text-white-50 d-lg-none border-0" id="btnCloseSidebar" aria-label="Tutup Menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-category">Menu Utama</li>

        <?php if ($can('dashboard')): ?>
        <li class="sidebar-item">
            <a href="<?= base_url('admin/dashboard') ?>" class="sidebar-link <?= $isActive('admin/dashboard', true) ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($can('queues')): ?>
        <li class="sidebar-item">
            <a href="<?= base_url('admin/queues') ?>" class="sidebar-link <?= $isActive('admin/queues') ? 'active' : '' ?>">
                <i class="bi bi-calendar2-check-fill"></i>
                <span>Antrean & Booking</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($can('pos')): ?>
        <li class="sidebar-item">
            <a href="<?= base_url('admin/pos') ?>" class="sidebar-link <?= $isActive('admin/pos') ? 'active' : '' ?>">
                <i class="bi bi-cart-check-fill"></i>
                <span>Kasir (POS)</span>
                <?php if (! empty($layoutActiveShift)): ?>
                <span class="badge bg-success ms-auto rounded-pill" style="font-size: 0.62rem;">BUKA</span>
                <?php endif; ?>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($can('customers')): ?>
        <li class="sidebar-item">
            <a href="<?= base_url('admin/customers') ?>" class="sidebar-link <?= $isActive('admin/customers') ? 'active' : '' ?>">
                <i class="bi bi-person-hearts"></i>
                <span>Pelanggan / Member</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($can('barbers')): ?>
        <li class="sidebar-item">
            <a href="<?= base_url('admin/barbers/commissions') ?>" class="sidebar-link <?= $isActive('admin/barbers') ? 'active' : '' ?>">
                <i class="bi bi-award-fill"></i>
                <span>Kapster & Komisi</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($can('employees', 'overtime', 'payroll', 'attendance_self')): ?>
        <li class="sidebar-category">Manajemen Pegawai (HR)</li>
        <li class="sidebar-item">
            <a class="sidebar-link sidebar-dropdown-toggle <?= $employeesOpen ? 'active' : '' ?>" data-bs-toggle="collapse" href="#submenuPegawai" role="button" aria-expanded="<?= $employeesOpen ? 'true' : 'false' ?>">
                <i class="bi bi-people-fill"></i>
                <span>Pegawai & Gaji</span>
            </a>
            <div class="collapse <?= $employeesOpen ? 'show' : '' ?>" id="submenuPegawai">
                <ul class="sidebar-submenu">
                    <?php if ($can('employees')): ?>
                    <li><a href="<?= base_url('admin/employees') ?>" class="sidebar-sublink <?= $isActive('admin/employees', true) ? 'active' : '' ?>"><i class="bi bi-person-vcard"></i><span>Data Pegawai</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('employees', 'attendance_self')): ?>
                    <li><a href="<?= base_url('admin/employees/attendance') ?>" class="sidebar-sublink <?= $isActive('admin/employees/attendance') ? 'active' : '' ?>"><i class="bi bi-person-bounding-box"></i><span>Absensi Scan Wajah</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('overtime', 'attendance_self')): ?>
                    <li><a href="<?= base_url('admin/employees/overtime') ?>" class="sidebar-sublink <?= $isActive('admin/employees/overtime') ? 'active' : '' ?>"><i class="bi bi-clock-fill"></i><span>Lembur (Overtime)</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('payroll', 'attendance_self')): ?>
                    <li><a href="<?= base_url('admin/employees/payroll') ?>" class="sidebar-sublink <?= $isActive('admin/employees/payroll') ? 'active' : '' ?>"><i class="bi bi-cash-coin"></i><span>Penggajian & Slip Gaji</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('employees')): ?>
                    <li><a href="<?= base_url('admin/employees/reports/attendance') ?>" class="sidebar-sublink <?= $isActive('admin/employees/reports') ? 'active' : '' ?>"><i class="bi bi-calendar-week"></i><span>Rekap Keterlambatan</span></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </li>
        <?php endif; ?>

        <?php if ($can('services', 'products', 'stock_card', 'receiving', 'stock_opname', 'waste', 'expenses', 'suppliers', 'vouchers')): ?>
        <li class="sidebar-category">Master & Inventori</li>
        <?php endif; ?>

        <?php if ($can('services')): ?>
        <li class="sidebar-item">
            <a class="sidebar-link sidebar-dropdown-toggle <?= $servicesOpen ? 'active' : '' ?>" data-bs-toggle="collapse" href="#submenuLayanan" role="button" aria-expanded="<?= $servicesOpen ? 'true' : 'false' ?>">
                <i class="bi bi-scissors"></i>
                <span>Layanan Cukur</span>
            </a>
            <div class="collapse <?= $servicesOpen ? 'show' : '' ?>" id="submenuLayanan">
                <ul class="sidebar-submenu">
                    <li><a href="<?= base_url('admin/services') ?>" class="sidebar-sublink <?= $isActive('admin/services', true) ? 'active' : '' ?>"><i class="bi bi-list-ul"></i><span>Daftar Layanan</span></a></li>
                    <li><a href="<?= base_url('admin/services/categories') ?>" class="sidebar-sublink <?= $isActive('admin/services/categories') ? 'active' : '' ?>"><i class="bi bi-tags"></i><span>Kategori Layanan</span></a></li>
                    <li><a href="<?= base_url('admin/services/commissions') ?>" class="sidebar-sublink <?= $isActive('admin/services/commissions') ? 'active' : '' ?>"><i class="bi bi-percent"></i><span>Tarif Komisi Layanan</span></a></li>
                </ul>
            </div>
        </li>
        <?php endif; ?>

        <?php if ($can('products', 'stock_card', 'receiving', 'stock_opname', 'waste', 'expenses', 'suppliers')): ?>
        <li class="sidebar-item">
            <a class="sidebar-link sidebar-dropdown-toggle <?= $productsOpen ? 'active' : '' ?>" data-bs-toggle="collapse" href="#submenuProduk" role="button" aria-expanded="<?= $productsOpen ? 'true' : 'false' ?>">
                <i class="bi bi-box-seam-fill"></i>
                <span>Produk & Stok</span>
            </a>
            <div class="collapse <?= $productsOpen ? 'show' : '' ?>" id="submenuProduk">
                <ul class="sidebar-submenu">
                    <?php if ($can('products')): ?>
                    <li><a href="<?= base_url('admin/products') ?>" class="sidebar-sublink <?= $isActive('admin/products', true) ? 'active' : '' ?>"><i class="bi bi-boxes"></i><span>Daftar Produk & Batch</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('stock_card', 'products')): ?>
                    <li><a href="<?= base_url('admin/products/stock-card') ?>" class="sidebar-sublink <?= $isActive('admin/products/stock-card') ? 'active' : '' ?>"><i class="bi bi-card-list"></i><span>Kartu Stok</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('suppliers')): ?>
                    <li><a href="<?= base_url('admin/suppliers') ?>" class="sidebar-sublink <?= $isActive('admin/suppliers') ? 'active' : '' ?>"><i class="bi bi-building"></i><span>Master Supplier</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('receiving')): ?>
                    <li><a href="<?= base_url('admin/products/receiving') ?>" class="sidebar-sublink <?= $isActive('admin/products/receiving') ? 'active' : '' ?>"><i class="bi bi-truck"></i><span>Penerimaan (Restock)</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('stock_opname')): ?>
                    <li><a href="<?= base_url('admin/products/stock-opname') ?>" class="sidebar-sublink <?= $isActive('admin/products/stock-opname') ? 'active' : '' ?>"><i class="bi bi-clipboard2-check"></i><span>Stok Opname</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('waste')): ?>
                    <li><a href="<?= base_url('admin/products/waste') ?>" class="sidebar-sublink <?= $isActive('admin/products/waste') ? 'active' : '' ?>"><i class="bi bi-trash3"></i><span>Produk Rusak / Waste</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('expenses')): ?>
                    <li><a href="<?= base_url('admin/products/expenses') ?>" class="sidebar-sublink <?= $isActive('admin/products/expenses') ? 'active' : '' ?>"><i class="bi bi-wallet2"></i><span>Pengeluaran Operasional</span></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </li>
        <?php endif; ?>

        <?php if ($can('vouchers')): ?>
        <li class="sidebar-item">
            <a href="<?= base_url('admin/vouchers') ?>" class="sidebar-link <?= $isActive('admin/vouchers') ? 'active' : '' ?>">
                <i class="bi bi-ticket-perforated-fill"></i>
                <span>Voucher & Promo</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($can('reports_transactions', 'reports_finance', 'reports_inventory', 'shifts')): ?>
        <li class="sidebar-category">Laporan & Keuangan</li>
        <li class="sidebar-item">
            <a class="sidebar-link sidebar-dropdown-toggle <?= $reportsOpen ? 'active' : '' ?>" data-bs-toggle="collapse" href="#submenuLaporan" role="button" aria-expanded="<?= $reportsOpen ? 'true' : 'false' ?>">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Laporan Bisnis</span>
            </a>
            <div class="collapse <?= $reportsOpen ? 'show' : '' ?>" id="submenuLaporan">
                <ul class="sidebar-submenu">
                    <?php if ($can('shifts', 'pos')): ?>
                    <li><a href="<?= base_url('admin/shifts') ?>" class="sidebar-sublink <?= $isActive('admin/shifts') ? 'active' : '' ?>"><i class="bi bi-safe2"></i><span>Riwayat Shift Kasir</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('reports_transactions', 'reports_finance')): ?>
                    <li><a href="<?= base_url('admin/reports/transactions') ?>" class="sidebar-sublink <?= $isActive('admin/reports/transactions') ? 'active' : '' ?>"><i class="bi bi-receipt"></i><span>Riwayat Transaksi</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('reports_finance')): ?>
                    <li><a href="<?= base_url('admin/reports/profit-loss') ?>" class="sidebar-sublink <?= $isActive('admin/reports/profit-loss') ? 'active' : '' ?>"><i class="bi bi-cash-stack"></i><span>Laba Rugi (P&L)</span></a></li>
                    <li><a href="<?= base_url('admin/reports/balance-sheet') ?>" class="sidebar-sublink <?= $isActive('admin/reports/balance-sheet') ? 'active' : '' ?>"><i class="bi bi-bank"></i><span>Neraca Keuangan</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('reports_inventory', 'reports_finance')): ?>
                    <li><a href="<?= base_url('admin/reports/expenses') ?>" class="sidebar-sublink <?= $isActive('admin/reports/expenses') ? 'active' : '' ?>"><i class="bi bi-file-earmark-minus"></i><span>Laporan Pengeluaran</span></a></li>
                    <li><a href="<?= base_url('admin/reports/stock-opname') ?>" class="sidebar-sublink <?= $isActive('admin/reports/stock-opname') ? 'active' : '' ?>"><i class="bi bi-file-earmark-check"></i><span>Laporan Stok Opname</span></a></li>
                    <li><a href="<?= base_url('admin/reports/waste') ?>" class="sidebar-sublink <?= $isActive('admin/reports/waste') ? 'active' : '' ?>"><i class="bi bi-file-earmark-x"></i><span>Laporan Waste</span></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </li>
        <?php endif; ?>

        <?php if ($can('users', 'settings') || $isSuperadmin): ?>
        <li class="sidebar-category">Sistem &amp; SaaS</li>
        <?php if ($isSuperadmin): ?>
        <li class="sidebar-item">
            <a href="<?= base_url('admin/tenants') ?>" class="sidebar-link <?= $isActive('admin/tenants') ? 'active' : '' ?>">
                <i class="bi bi-buildings-fill"></i>
                <span>Manajemen Tenant SaaS</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if ($can('users', 'settings')): ?>
        <li class="sidebar-item">
            <a class="sidebar-link sidebar-dropdown-toggle <?= $usersOpen ? 'active' : '' ?>" data-bs-toggle="collapse" href="#submenuPengguna" role="button" aria-expanded="<?= $usersOpen ? 'true' : 'false' ?>">
                <i class="bi bi-shield-lock-fill"></i>
                <span>Pengaturan & Akses</span>
            </a>
            <div class="collapse <?= $usersOpen ? 'show' : '' ?>" id="submenuPengguna">
                <ul class="sidebar-submenu">
                    <?php if ($can('users')): ?>
                    <li><a href="<?= base_url('admin/users') ?>" class="sidebar-sublink <?= $isActive('admin/users', true) ? 'active' : '' ?>"><i class="bi bi-people"></i><span>Daftar Pengguna</span></a></li>
                    <li><a href="<?= base_url('admin/users/roles') ?>" class="sidebar-sublink <?= $isActive('admin/users/roles') ? 'active' : '' ?>"><i class="bi bi-key"></i><span>Role & Hak Akses</span></a></li>
                    <li><a href="<?= base_url('admin/users/logs') ?>" class="sidebar-sublink <?= $isActive('admin/users/logs') ? 'active' : '' ?>"><i class="bi bi-clock-history"></i><span>Log Aktivitas (Audit)</span></a></li>
                    <?php endif; ?>
                    <?php if ($can('settings')): ?>
                    <li><a href="<?= base_url('admin/settings/shop') ?>" class="sidebar-sublink <?= $isActive('admin/settings/shop') ? 'active' : '' ?>"><i class="bi bi-shop"></i><span>Pengaturan Toko & Struk</span></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </li>
        <?php endif; ?>
        <?php endif; ?>
    </ul>
</aside>

<!-- MAIN WRAPPER -->
<div class="main-wrapper">
    <header class="navbar-top">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn-sidebar-toggle" id="btnToggleSidebar" aria-label="Buka Menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h1 class="page-header-title"><?= esc($pageTitle) ?></h1>
        </div>

        <div class="d-flex align-items-center gap-2">
            <?php if ($tenantName !== ''): ?>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-2 d-none d-lg-inline-flex align-items-center gap-1" title="Database Aktif: <?= esc($tenantDb) ?>">
                <i class="bi bi-database-fill text-success"></i> <?= esc($tenantName) ?>
            </span>
            <?php endif; ?>

            <?php if ($isImpersonating): ?>
            <form action="<?= base_url('admin/tenants/return-landlord') ?>" method="post" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-warning rounded-pill px-3 fw-bold">
                    <i class="bi bi-arrow-return-left me-1"></i> Kembali ke Pusat
                </button>
            </form>
            <?php endif; ?>

            <?php if ($can('pos')): ?>
            <?php if (! empty($layoutActiveShift)): ?>
            <a href="<?= base_url('admin/pos') ?>" class="btn btn-sm btn-success rounded-pill px-3 d-none d-sm-inline-flex align-items-center gap-1" title="Shift Aktif: <?= esc($layoutActiveShift['shift_code']) ?>">
                <i class="bi bi-broadcast"></i> Kasir Aktif
            </a>
            <?php else: ?>
            <a href="<?= base_url('admin/pos') ?>" class="btn btn-sm btn-dark-gold rounded-pill px-3 d-none d-sm-inline-flex align-items-center gap-1">
                <i class="bi bi-cart-plus"></i> Kasir Cepat
            </a>
            <?php endif; ?>
            <?php endif; ?>

            <div class="dropdown user-profile-dropdown">
                <a href="#" class="dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="user-avatar">
                        <?= esc(strtoupper(substr((string) ($session->get('name') ?? 'U'), 0, 1))) ?>
                    </div>
                    <div class="d-none d-md-block text-start lh-sm">
                        <div class="fw-bold" style="font-size: 0.85rem;"><?= esc($session->get('name') ?? 'User') ?></div>
                        <small class="text-muted" style="font-size: 0.72rem;"><?= esc($roleLabel) ?></small>
                    </div>
                    <i class="bi bi-chevron-down text-muted small d-none d-md-inline"></i>
                </a>

                <ul class="dropdown-menu dropdown-menu-end mt-2 p-2" aria-labelledby="userDropdown">
                    <li class="px-3 py-2 border-bottom mb-1">
                        <div class="fw-bold text-dark small"><?= esc($session->get('name') ?? 'User') ?></div>
                        <div class="text-muted" style="font-size: 0.75rem;">@<?= esc($session->get('username') ?? '-') ?> · <?= esc($roleLabel) ?></div>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item rounded-2 py-2 small" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="bi bi-person-gear me-2 text-secondary"></i> Ubah Profil
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item rounded-2 py-2 small" data-bs-toggle="modal" data-bs-target="#editPasswordModal">
                            <i class="bi bi-key me-2 text-secondary"></i> Ubah Kata Sandi
                        </button>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <?php if (! empty($layoutActiveShift)): ?>
                        <button type="button" class="dropdown-item rounded-2 py-2 small text-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#logoutShiftModal">
                            <i class="bi bi-box-arrow-right me-2"></i> Keluar (Tutup Kasir)
                        </button>
                        <?php else: ?>
                        <form action="<?= base_url('logout') ?>" method="post" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item rounded-2 py-2 small text-danger fw-semibold">
                                <i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)
                            </button>
                        </form>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <main class="content-body">
        <!-- Unified Global Flash Feedback (auto-dismiss in 4s) -->
        <?php if ($session->getFlashdata('success_profile') || $session->getFlashdata('success_password')): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3 no-print js-auto-dismiss" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= esc($session->getFlashdata('success_profile') ?: $session->getFlashdata('success_password')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <?php if ($session->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3 no-print js-auto-dismiss" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= esc($session->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <?php if ($session->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3 no-print js-auto-dismiss" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= esc($session->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>
</div>

<!-- MODAL UBAH PROFIL -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-gear text-warning me-2"></i>Ubah Profil</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/update-profile') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= esc($session->get('name') ?? '') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Username</label>
                        <input type="text" name="username" class="form-control" value="<?= esc($session->get('username') ?? '') ?>" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL UBAH PASSWORD -->
<div class="modal fade" id="editPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-key text-warning me-2"></i>Ubah Kata Sandi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/update-password') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                        <input type="password" name="old_password" class="form-control" required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kata Sandi Baru (min. 6 karakter)</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required autocomplete="new-password">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6" required autocomplete="new-password">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Perbarui Sandi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (! empty($layoutActiveShift)): ?>
<!-- MODAL KONFIRMASI TUTUP KASIR SAAT LOGOUT -->
<div class="modal fade" id="logoutShiftModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Shift Kasir Masih Aktif
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/shifts/close/' . (int) $layoutActiveShift['id']) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="and_logout" value="1">
                <div class="modal-body pt-3">
                    <div class="alert alert-warning border-0 small rounded-3 mb-3">
                        Shift <strong><?= esc($layoutActiveShift['shift_code']) ?></strong> masih terbuka sejak <?= esc(date('d/m/Y H:i', strtotime($layoutActiveShift['opened_at']))) ?> WIB.
                        Silakan masukkan jumlah uang fisik di laci untuk menutup kasir sekaligus logout.
                    </div>
                    <div class="p-3 rounded-3 bg-light border small mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Modal Awal Laci</span>
                            <strong>Rp <?= number_format((float) $layoutActiveShift['opening_cash'], 0, ',', '.') ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Penjualan Tunai Shift Ini</span>
                            <strong>Rp <?= number_format((float) $layoutShiftCash, 0, ',', '.') ?></strong>
                        </div>
                        <div class="d-flex justify-content-between pt-2 border-top">
                            <span class="fw-bold">Ekspektasi Kas di Laci</span>
                            <strong class="text-success">Rp <?= number_format((float) $layoutShiftExpected, 0, ',', '.') ?></strong>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jumlah Uang Tunai Fisik di Laci (Rp) *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold">Rp</span>
                            <input type="number" name="actual_cash" id="logoutActualCashInput" class="form-control fw-bold"
                                   min="0" step="500" value="<?= round((float) $layoutShiftExpected) ?>" required>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1 small">
                            <span class="text-muted">Selisih Kas:</span>
                            <span id="logoutCashDiffLabel" class="fw-bold text-success">Pas (Rp 0)</span>
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan Penutupan (Opsional)</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Contoh: Tutup kasir selesai shift">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <button type="button" class="btn btn-link btn-sm text-muted text-decoration-none p-0" id="btnLogoutWithoutClose">
                        Logout tanpa tutup shift
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm fw-semibold">
                            <i class="bi bi-lock-fill me-1"></i> Tutup Kasir &amp; Logout
                        </button>
                    </div>
                </div>
            </form>
            <form action="<?= base_url('logout') ?>" method="post" id="forceLogoutOnlyForm" class="d-none">
                <?= csrf_field() ?>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Global XSS-safe HTML escaper for dynamic JS rendering
    window.escapeHtml = function (str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    // Mobile Sidebar Drawer Controls
    (function () {
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const btnOpen = document.getElementById('btnToggleSidebar');
        const btnClose = document.getElementById('btnCloseSidebar');

        function toggleDrawer(show) {
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('open', show);
            backdrop.classList.toggle('show', show);
        }

        if (btnOpen) btnOpen.addEventListener('click', () => toggleDrawer(true));
        if (btnClose) btnClose.addEventListener('click', () => toggleDrawer(false));
        if (backdrop) backdrop.addEventListener('click', () => toggleDrawer(false));

        // Logout-with-open-shift reconciliation helper
        const logoutCashInp = document.getElementById('logoutActualCashInput');
        const logoutDiffLbl = document.getElementById('logoutCashDiffLabel');
        const btnLogoutOnly = document.getElementById('btnLogoutWithoutClose');
        const formLogoutOnly = document.getElementById('forceLogoutOnlyForm');
        if (logoutCashInp && logoutDiffLbl) {
            const expected = <?= json_encode((float) $layoutShiftExpected) ?>;
            const updateLogoutDiff = () => {
                const diff = Math.round(parseFloat(logoutCashInp.value || '0') - expected);
                if (diff === 0) {
                    logoutDiffLbl.textContent = 'Pas (Rp 0)';
                    logoutDiffLbl.className = 'fw-bold text-success';
                } else if (diff > 0) {
                    logoutDiffLbl.textContent = 'Lebih +Rp ' + diff.toLocaleString('id-ID');
                    logoutDiffLbl.className = 'fw-bold text-info';
                } else {
                    logoutDiffLbl.textContent = 'Kurang -Rp ' + Math.abs(diff).toLocaleString('id-ID');
                    logoutDiffLbl.className = 'fw-bold text-danger';
                }
            };
            logoutCashInp.addEventListener('input', updateLogoutDiff);
            updateLogoutDiff();
        }
        if (btnLogoutOnly && formLogoutOnly) {
            btnLogoutOnly.addEventListener('click', () => formLogoutOnly.submit());
        }

        // Auto-dismiss all flash / dismissible alert notifications after 4 seconds
        document.querySelectorAll('.js-auto-dismiss, .alert.alert-dismissible').forEach(alertEl => {
            setTimeout(() => {
                if (!document.body.contains(alertEl)) return;
                if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                    bootstrap.Alert.getOrCreateInstance(alertEl).close();
                } else {
                    alertEl.style.transition = 'opacity 0.35s ease';
                    alertEl.style.opacity = '0';
                    setTimeout(() => alertEl.remove(), 350);
                }
            }, 4000);
        });
    })();
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
