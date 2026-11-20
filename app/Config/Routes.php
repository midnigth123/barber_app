<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Rute Autentikasi
$routes->get('/', 'Auth::login');
$routes->get('login', 'Auth::login');
$routes->post('login/process', 'Auth::process');
$routes->post('logout', 'Auth::logout');

// Rute Panel Admin, Kasir & Barber (dilindungi Auth & RBAC)
$routes->group('admin', ['namespace' => 'App\Controllers\Admin', 'filter' => 'roleCheck'], function ($routes) {

    // Dashboard
    $routes->get('dashboard', 'Transaksi\DashboardController::index');

    // Antrean & Booking Layanan
    $routes->get('queues', 'Transaksi\QueueController::index');
    $routes->post('queues/store', 'Transaksi\QueueController::store');
    $routes->post('queues/status/(:num)', 'Transaksi\QueueController::updateStatus/$1');
    $routes->post('queues/delete/(:num)', 'Transaksi\QueueController::delete/$1');

    // Manajemen POS & Struk
    $routes->get('pos', 'Transaksi\PosController::index');
    $routes->post('pos/store', 'Transaksi\PosController::store');
    $routes->get('pos/receipt/(:num)', 'Transaksi\PosController::receipt/$1');

    // Shift Kasir & Tutup Kasir (Cash Drawer)
    $routes->get('shifts', 'Transaksi\ShiftController::index');
    $routes->post('shifts/open', 'Transaksi\ShiftController::open');
    $routes->post('shifts/close/(:num)', 'Transaksi\ShiftController::close/$1');

    // Pelanggan / Member & Poin Loyalitas (CRM)
    $routes->get('customers', 'Master\CustomerController::index');
    $routes->post('customers/store', 'Master\CustomerController::store');
    $routes->post('customers/update/(:num)', 'Master\CustomerController::update/$1');
    $routes->post('customers/redeem/(:num)', 'Master\CustomerController::redeem/$1');
    $routes->post('customers/delete/(:num)', 'Master\CustomerController::delete/$1');

    // Performa & Komisi Kapster
    $routes->get('barbers/commissions', 'Transaksi\BarberCommissionController::index');
    $routes->post('barbers/commissions/payout', 'Transaksi\BarberCommissionController::payout');
    $routes->get('barbers/commissions/export', 'Transaksi\BarberCommissionController::exportCsv');

    // Manajemen Pegawai (HR: Data Pegawai, Absensi Scan Wajah, Lembur, Penggajian & Laporan)
    $routes->get('employees', 'HR\EmployeeController::index');
    $routes->post('employees/store', 'HR\EmployeeController::store');
    $routes->post('employees/update/(:num)', 'HR\EmployeeController::update/$1');
    $routes->post('employees/delete/(:num)', 'HR\EmployeeController::delete/$1');
    $routes->post('employees/face/enroll/(:num)', 'HR\EmployeeController::enrollFace/$1');
    $routes->post('employees/face/reset/(:num)', 'HR\EmployeeController::resetFace/$1');

    $routes->get('employees/attendance', 'HR\AttendanceController::index');
    $routes->post('employees/attendance/face-scan', 'HR\AttendanceController::faceScan');
    $routes->get('employees/reports/attendance', 'HR\AttendanceController::report');
    $routes->get('employees/reports/attendance/export', 'HR\AttendanceController::exportCsv');

    $routes->get('employees/overtime', 'HR\OvertimeController::index');
    $routes->post('employees/overtime/store', 'HR\OvertimeController::store');
    $routes->post('employees/overtime/status/(:num)', 'HR\OvertimeController::updateStatus/$1');
    $routes->post('employees/overtime/delete/(:num)', 'HR\OvertimeController::delete/$1');

    $routes->get('employees/payroll', 'HR\PayrollController::index');
    $routes->post('employees/payroll/generate', 'HR\PayrollController::generate');
    $routes->post('employees/payroll/pay/(:num)', 'HR\PayrollController::pay/$1');
    $routes->post('employees/payroll/delete/(:num)', 'HR\PayrollController::delete/$1');
    $routes->get('employees/payroll/slip/(:num)', 'HR\PayrollController::slip/$1');
    $routes->get('employees/payroll/export', 'HR\PayrollController::exportCsv');

    // Voucher & Promo Diskon
    $routes->get('vouchers', 'Master\VoucherController::index');
    $routes->post('vouchers/store', 'Master\VoucherController::store');
    $routes->post('vouchers/update/(:num)', 'Master\VoucherController::update/$1');
    $routes->post('vouchers/delete/(:num)', 'Master\VoucherController::delete/$1');
    $routes->post('vouchers/validate', 'Master\VoucherController::validateCode');

    // Master Supplier
    $routes->get('suppliers', 'Master\SupplierController::index');
    $routes->post('suppliers/store', 'Master\SupplierController::store');
    $routes->post('suppliers/update/(:num)', 'Master\SupplierController::update/$1');
    $routes->post('suppliers/delete/(:num)', 'Master\SupplierController::delete/$1');

    // Manajemen Layanan
    $routes->get('services', 'Master\ServiceController::index');
    $routes->post('services/create', 'Master\ServiceController::create');
    $routes->post('services/update/(:num)', 'Master\ServiceController::update/$1');
    $routes->post('services/delete/(:num)', 'Master\ServiceController::delete/$1');

    $routes->get('services/categories', 'Master\ServiceCategoryController::index');
    $routes->post('services/categories/create', 'Master\ServiceCategoryController::create');
    $routes->post('services/categories/update/(:num)', 'Master\ServiceCategoryController::update/$1');
    $routes->post('services/categories/delete/(:num)', 'Master\ServiceCategoryController::delete/$1');

    $routes->get('services/commissions', 'Master\ServiceCommissionController::index');
    $routes->post('services/commissions/update/(:num)', 'Master\ServiceCommissionController::update/$1');

    // Manajemen Produk & Inventori
    $routes->get('products', 'Master\ProductController::index');
    $routes->post('products/create', 'Master\ProductController::create');
    $routes->post('products/update/(:num)', 'Master\ProductController::update/$1');
    $routes->post('products/delete/(:num)', 'Master\ProductController::delete/$1');
    $routes->get('products/get-batches/(:num)', 'Master\ProductController::getBatches/$1');
    $routes->get('products/import-template', 'Master\ProductController::downloadTemplate');
    $routes->post('products/import-csv', 'Master\ProductController::importCsv');
    $routes->get('products/stock-card', 'Master\ProductController::stockCard');
    $routes->get('products/stock-card/export', 'Master\ProductController::exportStockCardCsv');

    // Penerimaan Produk (Restock)
    $routes->get('products/receiving', 'Master\ProductPurchaseController::index');
    $routes->post('products/receiving/store', 'Master\ProductPurchaseController::store');
    $routes->post('products/receiving/confirm/(:num)', 'Master\ProductPurchaseController::confirm/$1');

    // Stok Opname
    $routes->get('products/stock-opname', 'Master\StockOpname::index');
    $routes->post('products/stock-opname/start', 'Master\StockOpname::start');
    $routes->get('products/stock-opname/process/(:num)', 'Master\StockOpname::process/$1');
    $routes->post('products/stock-opname/store/(:num)', 'Master\StockOpname::store/$1');
    $routes->get('products/stock-opname/detail/(:num)', 'Master\StockOpname::detail/$1');

    // Pengeluaran Operasional
    $routes->get('products/expenses', 'Master\Expenses::index');
    $routes->post('products/expenses/store', 'Master\Expenses::store');
    $routes->post('products/expenses/update/(:num)', 'Master\Expenses::update/$1');
    $routes->post('products/expenses/delete/(:num)', 'Master\Expenses::delete/$1');

    // Waste / Produk Rusak & Kedaluwarsa
    $routes->get('products/waste', 'Master\Waste::index');
    $routes->post('products/waste/store', 'Master\Waste::store');
    $routes->post('products/waste/update/(:num)', 'Master\Waste::update/$1');
    $routes->post('products/waste/delete/(:num)', 'Master\Waste::delete/$1');

    // Profil & Password Sendiri
    $routes->post('update-profile', 'Auth\ProfileController::updateProfile');
    $routes->post('update-password', 'Auth\ProfileController::updatePassword');

    // Laporan Transaksi & Pembatalan
    $routes->get('reports/transactions', 'Transaksi\ReportController::index');
    $routes->get('reports/transactions/export', 'Transaksi\ReportController::exportCsv');
    $routes->get('reports/transaction-detail/(:num)', 'Transaksi\ReportController::getDetail/$1');
    $routes->post('reports/cancel-transaction/(:num)', 'Transaksi\ReportController::cancel/$1');

    // Laporan Keuangan & Inventori + Ekspor CSV
    $routes->get('reports/waste', 'Reports\Waste::index');
    $routes->get('reports/waste/export', 'Reports\Waste::exportCsv');

    $routes->get('reports/expenses', 'Reports\Expenses::index');
    $routes->get('reports/expenses/export', 'Reports\Expenses::exportCsv');

    $routes->get('reports/stock-opname', 'Reports\StockOpname::index');
    $routes->get('reports/stock-opname/export', 'Reports\StockOpname::exportCsv');

    $routes->get('reports/profit-loss', 'Reports\ProfitLoss::index');
    $routes->get('reports/profit-loss/export', 'Reports\ProfitLoss::exportCsv');

    $routes->get('reports/balance-sheet', 'Reports\BalanceSheet::index');

<<<<<<< HEAD
    // Manajemen Pengguna, Role & Audit Log
=======
    //Master Pegawai
    $routes->get('employees', 'Employee\MasterController::index');
    $routes->post('employees/store', 'Employee\MasterController::store');
    $routes->post('employees/update/(:num)', 'Employee\MasterController::update/$1');
    $routes->get('employees/delete/(:num)', 'Employee\MasterController::delete/$1');
    
    // 2. Absensi Pegawai
    $routes->get('employee/attendance', 'Employee\AttendanceController::index');
    
    // 3. Gaji Pegawai
    $routes->get('employee/salary', 'Employee\SalaryController::index');
    
    // 4. Lembur & Insentif
    $routes->get('employee/overtime', 'Employee\OvertimeController::index');
    
    // 5. Laporan Keterlambatan & Gaji Pegawai
    $routes->get('employee/reports/lateness', 'Employee\ReportController::lateness');
    $routes->get('employee/reports/salary', 'Employee\ReportController::salaryReport');

    // Manajemen Pengguna & Logs
>>>>>>> 446ab6162070efaa5b945140b50e3d963df513ce
    $routes->get('users', 'User\UserController::index');
    $routes->post('users/store', 'User\UserController::store');
    $routes->post('users/update/(:num)', 'User\UserController::update/$1');
    $routes->post('users/delete/(:num)', 'User\UserController::delete/$1');

    $routes->get('users/logs', 'User\LogController::index');
    $routes->get('users/roles', 'User\RoleController::index');
    $routes->post('users/roles/update/(:segment)', 'User\RoleController::updatePermission/$1');
    $routes->get('users/settings', 'User\SettingsController::shop');
    $routes->post('users/settings/update', 'User\SettingsController::update');

    // Pengaturan Toko & Struk
    $routes->get('settings/shop', 'User\SettingsController::shop');
    $routes->post('settings/shop/update', 'User\SettingsController::updateShop');
<<<<<<< HEAD

    // SaaS Multi-Tenant & Multi-Database Control Plane (Superadmin Only)
    $routes->get('tenants', 'Saas\TenantController::index');
    $routes->post('tenants/store', 'Saas\TenantController::store');
    $routes->post('tenants/update/(:num)', 'Saas\TenantController::update/$1');
    $routes->post('tenants/delete/(:num)', 'Saas\TenantController::delete/$1');
    $routes->post('tenants/switch/(:num)', 'Saas\TenantController::switchWorkspace/$1');
    $routes->post('tenants/return-landlord', 'Saas\TenantController::returnLandlord');
    $routes->post('tenants/migrate/(:num)', 'Saas\TenantController::migrateOne/$1');
    $routes->post('tenants/migrate-all', 'Saas\TenantController::migrateAll');
});
=======
});
>>>>>>> 446ab6162070efaa5b945140b50e3d963df513ce
