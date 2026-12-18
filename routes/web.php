<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

/*
|--------------------------------------------------------------------------
| Area pengguna yang sudah login dan aktif
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::redirect('/', '/dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::view('/dashboard', 'dashboard')->name('dashboard');

    // Data barang dan pemasok hanya dapat dikelola Admin dan Petugas Gudang.
    Route::middleware('role:admin,gudang')->group(function () {
        Route::resource('categories', CategoryController::class);
        Route::resource('suppliers', SupplierController::class);
        Route::resource('products', ProductController::class);
    });

    // Data pelanggan dapat dikelola Admin dan Kasir.
    Route::middleware('role:admin,kasir')->group(function () {
        Route::resource('customers', CustomerController::class);

        // Transaksi penjualan/POS dan riwayat transaksi.
        Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('/sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
    });

    // Pembatalan transaksi hanya boleh dilakukan Administrator.
    Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])
        ->middleware('role:admin')
        ->name('sales.cancel');

    // Pembelian, penerimaan barang, dan pengelolaan stok hanya untuk Admin/Gudang.
    Route::middleware('role:admin,gudang')->group(function () {
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('/stock/adjust', [StockController::class, 'create'])->name('stock.adjust');
        Route::post('/stock/adjust', [StockController::class, 'store'])->name('stock.adjust.store');
        Route::get('/stock/movements', [StockController::class, 'movements'])->name('stock.movements');
    });
});
