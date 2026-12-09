<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CreditController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LowStockController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/pos', PosController::class)->name('pos.index');

    // Sales: both roles sell, browse sales and print receipts. Voiding is admin-only (below).
    Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->whereNumber('sale')->name('sales.show');
    Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->whereNumber('sale')->name('sales.receipt');

    // Products: everyone can look up products and stock.
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product')->name('products.show');

    // Low stock: everyone at the counter can see what is running out.
    Route::get('/stock/low', [LowStockController::class, '__invoke'])->name('stock.low');

    // Customers: both roles keep farmer records; deleting is admin-only (below).
    Route::resource('customers', CustomerController::class)->except('destroy')->whereNumber('customer');

    // Utang (store credit): balances, payments and statements. Both roles collect utang.
    Route::get('/utang', [CreditController::class, 'index'])->name('utang.index');
    Route::post('/customers/{customer}/payments', [CreditController::class, 'storePayment'])->whereNumber('customer')->name('customers.payments.store');
    Route::get('/customers/{customer}/statement', [CreditController::class, 'statement'])->whereNumber('customer')->name('customers.statement');

    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        // Reports: printable through @media print.
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
        Route::get('/reports/stock-card', [ReportController::class, 'stockCard'])->name('reports.stock-card');
        Route::get('/reports/utang', [ReportController::class, 'utang'])->name('reports.utang');

        Route::resource('products', ProductController::class)->only(['create', 'store', 'edit', 'update'])->whereNumber('product');
        Route::patch('/products/{product}/deactivate', [ProductController::class, 'deactivate'])->whereNumber('product')->name('products.deactivate');
        Route::patch('/products/{product}/activate', [ProductController::class, 'activate'])->whereNumber('product')->name('products.activate');

        // Stock in. Deliveries are immutable: no edit, update or destroy.
        Route::resource('deliveries', DeliveryController::class)->only(['index', 'create', 'store', 'show'])->whereNumber('delivery');
        Route::get('/products/{product}/adjustments/create', [StockAdjustmentController::class, 'create'])->whereNumber('product')->name('products.adjustments.create');
        Route::post('/products/{product}/adjustments', [StockAdjustmentController::class, 'store'])->whereNumber('product')->name('products.adjustments.store');

        Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->whereNumber('sale')->name('sales.void');

        Route::resource('suppliers', SupplierController::class)->whereNumber('supplier');

        // User accounts. Accounts are deactivated, never deleted.
        Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update'])->whereNumber('user');
        Route::patch('/users/{user}/deactivate', [UserController::class, 'deactivate'])->whereNumber('user')->name('users.deactivate');
        Route::patch('/users/{user}/activate', [UserController::class, 'activate'])->whereNumber('user')->name('users.activate');

        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->whereNumber('customer')->name('customers.destroy');
    });
});
