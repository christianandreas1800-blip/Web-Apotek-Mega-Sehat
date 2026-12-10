<?php

use App\Http\Controllers\Api\MedicineApiController;
use App\Http\Controllers\Api\SupplierApiController;
use App\Http\Controllers\Master\GoodsReceiptController;
use App\Http\Controllers\Master\MedicineController;
use App\Http\Controllers\Master\PurchaseOrderController;
use App\Http\Controllers\Master\SupplierController;
use Illuminate\Support\Facades\Route;

// Route milik Anggota 2. Semua route di file ini sudah berada di dalam middleware auth.

Route::middleware('module:medicines')->group(function () {
    Route::get('/obat', [MedicineController::class, 'index'])->name('medicines.index');
    Route::get('/obat/tambah', [MedicineController::class, 'create'])->name('medicines.create');
    Route::post('/obat', [MedicineController::class, 'store'])->name('medicines.store');
    Route::get('/obat/{medicine}/edit', [MedicineController::class, 'edit'])->name('medicines.edit');
    Route::put('/obat/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');
    Route::delete('/obat/{medicine}', [MedicineController::class, 'destroy'])->name('medicines.destroy');
});

Route::middleware('module:suppliers')->group(function () {
    Route::get('/supplier', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::get('/supplier/tambah', [SupplierController::class, 'create'])->name('suppliers.create');
    Route::post('/supplier', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/supplier/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
    Route::get('/supplier/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
    Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
});

Route::middleware('module:purchase_orders')->group(function () {
    Route::get('/purchase-order', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('/purchase-order/baru', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
    Route::post('/purchase-order', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
    Route::get('/purchase-order/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
    Route::get('/purchase-order/{purchaseOrder}/review', [PurchaseOrderController::class, 'review'])->name('purchase-orders.review');
    Route::post('/purchase-order/{purchaseOrder}/kirim', [PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
    Route::post('/purchase-order/{purchaseOrder}/berangkat', [PurchaseOrderController::class, 'ship'])->name('purchase-orders.ship');
    Route::post('/purchase-order/{purchaseOrder}/batal', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
});

Route::middleware('module:receipts')->group(function () {
    Route::get('/penerimaan', [GoodsReceiptController::class, 'index'])->name('receipts.index');
    Route::get('/penerimaan/{purchaseOrder}', [GoodsReceiptController::class, 'create'])->name('receipts.create');
    Route::post('/penerimaan/{purchaseOrder}', [GoodsReceiptController::class, 'store'])->name('receipts.store');
    Route::post('/penerimaan/{purchaseOrder}/draft', [GoodsReceiptController::class, 'draft'])->name('receipts.draft');
    Route::get('/penerimaan/{purchaseOrder}/hasil', [GoodsReceiptController::class, 'show'])->name('receipts.show');
});

// REST API (hanya GET) milik Anggota 2. Memakai sesi login yang sama; respons selalu JSON.
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/obat', [MedicineApiController::class, 'index'])->middleware('module:medicines')->name('medicines.index');
    Route::get('/obat/{medicine}', [MedicineApiController::class, 'show'])->middleware('module:medicines')->name('medicines.show');
    Route::get('/supplier', [SupplierApiController::class, 'index'])->middleware('module:suppliers')->name('suppliers.index');
    Route::get('/supplier/{supplier}', [SupplierApiController::class, 'show'])->middleware('module:suppliers')->name('suppliers.show');
});