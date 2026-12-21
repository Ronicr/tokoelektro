<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\OrderWorkflowController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RestockController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active', 'activity'])->group(function () {
    Route::redirect('/', '/dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::get('/admin/activity-logs', [ActivityLogController::class, 'index'])->name('admin.activity-logs');
        Route::post('/products/{product}/approve', [ProductController::class, 'approve'])->name('products.approve');
        Route::post('/products/{product}/reject', [ProductController::class, 'reject'])->name('products.reject');
        Route::post('/restocks/{restock}/admin-approve', [RestockController::class, 'adminApprove'])->name('restocks.admin-approve');
        Route::post('/restocks/{restock}/admin-reject', [RestockController::class, 'adminReject'])->name('restocks.admin-reject');
        Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
    });

    Route::middleware('role:admin,keuangan')->group(function () {
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/sales/export', [ReportController::class, 'exportSales'])->name('reports.sales.export');
        Route::get('/finance/report', [FinanceController::class, 'report'])->name('finance.report');
        Route::get('/finance/report/export', [FinanceController::class, 'exportReport'])->name('finance.report.export');
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    });

    Route::middleware('role:admin,gudang,keuangan')->group(function () {
        Route::get('/reports/purchases', [ReportController::class, 'purchases'])->name('reports.purchases');
        Route::get('/reports/purchases/export', [ReportController::class, 'exportPurchases'])->name('reports.purchases.export');
        Route::get('/restocks', [RestockController::class, 'index'])->name('restocks.index');
        // Rute statis ditempatkan sebelum parameter agar "create" tidak dibaca sebagai ID.
        Route::middleware('role:gudang')->get('/restocks/create', [RestockController::class, 'create'])->name('restocks.create');
        Route::get('/restocks/{restock}', [RestockController::class, 'show'])->name('restocks.show');
        Route::get('/restocks/{restock}/payment-proof', [RestockController::class, 'paymentProof'])->name('restocks.payment-proof');
    });

    // Admin dan Gudang dapat membaca produk; hanya Gudang mengajukan perubahan.
    Route::middleware('role:admin,gudang')->group(function () {
        Route::get('/reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
        Route::get('/reports/stock/export', [ReportController::class, 'exportStock'])->name('reports.stock.export');
        Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('/stock/movements', [StockController::class, 'movements'])->name('stock.movements');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::middleware('role:gudang')->get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
    });

    Route::middleware('role:gudang')->group(function () {
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::post('/restocks', [RestockController::class, 'store'])->name('restocks.store');
        Route::post('/restocks/{restock}/receive', [RestockController::class, 'receive'])->name('restocks.receive');
        Route::get('/warehouse/shipments', [OrderWorkflowController::class, 'shipmentQueue'])->name('warehouse.shipments');
        Route::post('/warehouse/shipments/{sale}/pack', [OrderWorkflowController::class, 'pack'])->name('warehouse.shipments.pack');
        Route::post('/warehouse/shipments/{sale}/ship', [OrderWorkflowController::class, 'ship'])->name('warehouse.shipments.ship');
        Route::post('/warehouse/shipments/{sale}/complete', [OrderWorkflowController::class, 'complete'])->name('warehouse.shipments.complete');

        Route::get('/stock/adjust', [StockController::class, 'create'])->name('stock.adjust');
        Route::post('/stock/adjust', [StockController::class, 'store'])->name('stock.adjust.store');

        // Pembelian lama hanya dapat dibaca untuk riwayat; pencatatan baru wajib melalui restock.
        Route::get('/purchases/create', fn () => redirect()->route('restocks.create'))->name('purchases.create');
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');

        // Kategori dan supplier hanya dikelola petugas Gudang.
        Route::resource('categories', CategoryController::class);
        Route::resource('suppliers', SupplierController::class);
    });

    Route::middleware('role:keuangan')->group(function () {
        Route::resource('expenses', ExpenseController::class)->except(['index', 'show']);
        Route::get('/finance/payments', [OrderWorkflowController::class, 'paymentQueue'])->name('finance.payments');
        Route::get('/finance/payments/{sale}/proof', [OrderWorkflowController::class, 'paymentProof'])->name('finance.payments.proof');
        Route::post('/finance/payments/{sale}/verify', [OrderWorkflowController::class, 'verifyPayment'])->name('finance.payments.verify');
        Route::post('/restocks/{restock}/finance-approve', [RestockController::class, 'financeApprove'])->name('restocks.finance-approve');
        Route::post('/restocks/{restock}/finance-reject', [RestockController::class, 'financeReject'])->name('restocks.finance-reject');
    });

    // Hanya Kasir yang membuat transaksi; Admin hanya membaca dan memantau.
    Route::middleware('role:kasir')->group(function () {
        Route::resource('customers', CustomerController::class)->except(['index', 'show']);
        Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
    });

    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::get('/sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
    });
});
