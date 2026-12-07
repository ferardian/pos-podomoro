<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CanvasserController;
use App\Http\Controllers\CashboxController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SalesTargetController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseInventoryController;
use Illuminate\Support\Facades\Route;

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        $user = auth()->user();
        if ($user->role === 'sales') {
            return redirect()->route('sales.index');
        }
        if ($user->role === 'sales_canvasser') {
            return redirect()->route('canvasser.index');
        }
        if ($user->role === 'driver') {
            return redirect()->route('driver.deliveries');
        }
        if ($user->role === 'gudang') {
            return redirect()->route('warehouse.inventory');
        }
        return redirect()->route('dashboard');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dasbor Eksekutif & Ringkasan Bisnis
    Route::middleware('role:kasir')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });

    // Buku Kas & Manajemen Cashbox (Admin & Kasir)
    Route::middleware('role:kasir')->group(function () {
        Route::get('/cashboxes', [CashboxController::class, 'index'])->name('cashboxes.index');
        Route::post('/cashboxes', [CashboxController::class, 'store'])->name('cashboxes.store');
        Route::post('/cashboxes/transaction', [CashboxController::class, 'storeTransaction'])->name('cashboxes.transaction');
        Route::post('/cashboxes/transfer', [CashboxController::class, 'transferBalance'])->name('cashboxes.transfer');
    });

    // POS Kasir Toko (Hanya Admin & Kasir)
    Route::middleware('role:kasir')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/checkout', [PosController::class, 'store'])->name('pos.checkout');
    });

    // Antrean Pesanan & Fulfillment Gudang (Admin, Kasir, Gudang)
    Route::middleware('role:gudang,kasir')->group(function () {
        Route::get('/sales-orders', [SalesOrderController::class, 'index'])->name('orders.index');
        Route::post('/sales-orders/{id}/confirm', [SalesOrderController::class, 'confirm'])->name('orders.confirm');
        Route::put('/sales-orders/{id}', [SalesOrderController::class, 'update'])->name('orders.update');
        Route::delete('/sales-orders/{id}', [SalesOrderController::class, 'destroy'])->name('orders.destroy');
        Route::post('/sales-orders/{id}/status', [SalesOrderController::class, 'updateStatus'])->name('orders.updateStatus');
        Route::post('/sales-orders/{id}/assign-driver', [SalesOrderController::class, 'assignDriver'])->name('orders.assignDriver');
        Route::post('/sales-orders/{orderId}/items/{itemId}/toggle-status', [SalesOrderController::class, 'toggleItemStatus'])->name('orders.toggleItemStatus');
        Route::delete('/sales-orders/{orderId}/items/{itemId}', [SalesOrderController::class, 'removeItem'])->name('orders.removeItem');
    });

    // Penerimaan Barang Masuk dari Supplier / Gudang (Admin, Kasir, Gudang)
    Route::middleware('role:gudang,kasir')->group(function () {
        Route::get('/goods-receipts', [GoodsReceiptController::class, 'index'])->name('goods-receipts.index');
        Route::post('/goods-receipts', [GoodsReceiptController::class, 'store'])->name('goods-receipts.store');
        Route::post('/suppliers', [GoodsReceiptController::class, 'storeSupplier'])->name('suppliers.store');
    });

    // Mutasi & Transfer Stok Antar Lokasi Gudang / Toko (Admin, Kasir, Gudang)
    Route::middleware('role:gudang,kasir')->group(function () {
        Route::get('/stock-transfers', [StockTransferController::class, 'index'])->name('transfers.index');
        Route::post('/stock-transfers', [StockTransferController::class, 'store'])->name('transfers.store');
        Route::post('/locations', [StockTransferController::class, 'storeLocation'])->name('locations.store');
        Route::put('/locations/{id}', [StockTransferController::class, 'updateLocation'])->name('locations.update');
    });

    // Manajemen Retur Barang (Toko Kasir, Sales Proyek, Supplier) (Admin, Kasir, Gudang)
    Route::middleware('role:gudang,kasir')->group(function () {
        Route::get('/returns', [ReturnController::class, 'index'])->name('returns.index');
        Route::post('/returns', [ReturnController::class, 'store'])->name('returns.store');
    });

    // Mobile Sales TO Lapangan PWA (Admin & Sales TO)
    Route::middleware('role:sales')->group(function () {
        Route::get('/mobile-sales', [SalesOrderController::class, 'mobileSales'])->name('sales.index');
        Route::post('/mobile-sales/orders', [SalesOrderController::class, 'store'])->name('sales.store');
        Route::put('/mobile-sales/orders/{id}', [SalesOrderController::class, 'update'])->name('sales.update');
        Route::delete('/mobile-sales/orders/{id}', [SalesOrderController::class, 'destroy'])->name('sales.destroy');
    });

    // Sales Canvasser POS Lapangan (Admin & Sales Canvasser)
    Route::middleware('role:sales_canvasser')->group(function () {
        Route::get('/canvasser', [CanvasserController::class, 'index'])->name('canvasser.index');
        Route::post('/canvasser/sell', [CanvasserController::class, 'store'])->name('canvasser.store');
    });

    // Pengiriman Driver & Konfirmasi Terima + Pembayaran (Admin, Driver, Sales)
    Route::middleware('role:driver,sales')->group(function () {
        Route::get('/driver/deliveries', [SalesOrderController::class, 'driverDeliveries'])->name('driver.deliveries');
        Route::post('/sales-orders/{id}/confirm-delivery', [SalesOrderController::class, 'confirmDeliveryAndPayment'])->name('orders.confirmDelivery');
    });

    // Master Produk, Kategori, Merk & Stok (Khusus Admin & Kasir)
    Route::middleware('role:kasir')->group(function () {
        Route::get('/products/export-excel', [ProductController::class, 'exportExcel'])->name('products.exportExcel');
        Route::post('/products/generate-all-barcodes', [ProductController::class, 'generateAllBarcodes'])->name('products.generateAllBarcodes');
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::post('/products/{id}/adjust-stock', [ProductController::class, 'adjustStock'])->name('products.adjustStock');
        Route::post('/brands', [ProductController::class, 'storeBrand'])->name('brands.store');
        Route::put('/brands/{id}', [ProductController::class, 'updateBrand'])->name('brands.update');
        Route::delete('/brands/{id}', [ProductController::class, 'destroyBrand'])->name('brands.destroy');
        Route::post('/categories', [ProductController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{id}', [ProductController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{id}', [ProductController::class, 'destroyCategory'])->name('categories.destroy');
        Route::post('/units', [ProductController::class, 'storeUnit'])->name('units.store');
        Route::put('/units/{id}', [ProductController::class, 'updateUnit'])->name('units.update');
        Route::delete('/units/{id}', [ProductController::class, 'destroyUnit'])->name('units.destroy');
    });

    // Stok Gudang & Opname (Khusus Admin & Gudang - Murni Fisik, Tanpa Akses Harga)
    Route::middleware('role:gudang')->group(function () {
        Route::get('/warehouse-inventory', [WarehouseInventoryController::class, 'index'])->name('warehouse.inventory');
        Route::post('/warehouse-inventory/{id}/adjust-stock', [WarehouseInventoryController::class, 'adjustStock'])->name('warehouse.adjustStock');
        Route::get('/warehouse-inventory/export-excel', [WarehouseInventoryController::class, 'exportExcel'])->name('warehouse.exportExcel');
    });

    // Pelanggan & Buku Piutang (Admin, Kasir, Sales TO, Sales Canvasser)
    Route::middleware('role:kasir,sales,sales_canvasser')->group(function () {
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/customers/{id}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        Route::post('/customers/{id}/adjust-debt', [CustomerController::class, 'adjustDebt'])->name('customers.adjustDebt');
    });

    Route::middleware('role:kasir')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/debts/{id}/pay', [CustomerController::class, 'payDebt'])->name('debts.pay');
    });

    // Laporan Omset & Analitik, Pengaturan, dan Kelola Pengguna (Hanya Admin / Owner)
    Route::middleware('role:admin')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.exportExcel');
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/menu-permissions', [SettingController::class, 'updateMenuPermissions'])->name('settings.menuPermissions.update');
        Route::post('/settings/menu-permissions/reset', [SettingController::class, 'resetMenuPermissions'])->name('settings.menuPermissions.reset');
        Route::post('/settings/price-tiers', [SettingController::class, 'storePriceTier'])->name('settings.priceTiers.store');
        Route::put('/settings/price-tiers/{id}', [SettingController::class, 'updatePriceTier'])->name('settings.priceTiers.update');
        Route::delete('/settings/price-tiers/{id}', [SettingController::class, 'destroyPriceTier'])->name('settings.priceTiers.destroy');

        // User & Staff Management
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggleStatus');
        Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword'])->name('users.resetPassword');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

        // Target & Performa Sales
        Route::get('/sales-targets', [SalesTargetController::class, 'index'])->name('sales-targets.index');
        Route::post('/sales-targets', [SalesTargetController::class, 'store'])->name('sales-targets.store');
        Route::post('/sales-targets/copy-previous', [SalesTargetController::class, 'copyPrevious'])->name('sales-targets.copyPrevious');
        Route::delete('/sales-targets/{id}', [SalesTargetController::class, 'destroy'])->name('sales-targets.destroy');

        // Penggajian Karyawan (Payroll)
        Route::get('/payrolls', [PayrollController::class, 'index'])->name('payrolls.index');
        Route::post('/payrolls/config', [PayrollController::class, 'saveConfig'])->name('payrolls.saveConfig');
        Route::post('/payrolls/generate', [PayrollController::class, 'generate'])->name('payrolls.generate');
        Route::put('/payrolls/{id}', [PayrollController::class, 'update'])->name('payrolls.update');
        Route::post('/payrolls/{id}/pay', [PayrollController::class, 'pay'])->name('payrolls.pay');
        Route::delete('/payrolls/{id}', [PayrollController::class, 'destroy'])->name('payrolls.destroy');
    });
});
