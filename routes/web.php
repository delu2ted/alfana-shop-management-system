<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PriceHistoryController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\CustomersController;



Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {

    Route::view('/dashboard', 'dashboard')
        ->name('dashboard');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->name('activity-logs.index');

    Route::resource('categories', CategoryController::class)
    ->except(['show']);

    Route::resource('products', ProductController::class)
    ->except(['show']);

    Route::get('/price-histories', [PriceHistoryController::class, 'index'])
        ->name('price-histories.index');

    Route::resource('suppliers', SupplierController::class)
    ->except(['show']);


    Route::get('/purchases', [PurchaseController::class, 'index'])
        ->name('purchases.index');

    Route::get('/purchases/create', [PurchaseController::class, 'create'])
        ->name('purchases.create');

    Route::post('/purchases', [PurchaseController::class, 'store'])
        ->name('purchases.store');

    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])
        ->name('purchases.show');

    Route::get(
        '/purchases/{purchase}/attachments/{attachment}',
        [PurchaseController::class, 'downloadAttachment']
        )->name('purchases.attachments.download');
    
    Route::get('/inventory', [InventoryController::class, 'index'])
        ->name('inventory.index');

    Route::get('/inventory/batches', [InventoryController::class, 'batches'])
        ->name('inventory.batches');

    Route::get('/inventory/batches/{batch}', [InventoryController::class, 'showBatch'])
        ->name('inventory.batches.show');

    Route::get('/sales', [SalesController::class, 'index'])
        ->name('sales.index');

    Route::get('/sales/create', [SalesController::class, 'create'])
        ->name('sales.create');

    Route::get('/sales/search-products', [SalesController::class, 'searchProducts'])
        ->name('sales.search-products');

    Route::post('/sales', [SalesController::class, 'store'])
        ->name('sales.store');

    Route::get('/sales/{sale}', [SalesController::class, 'show'])
        ->name('sales.show');

    // Customer Management
    Route::resource('customers', CustomersController::class)
        ->except(['destroy']);

    Route::post(
        '/customers/{customer}/deposits',
        [CustomersController::class, 'storeDeposit']
    )->name('customers.deposits.store');
});

