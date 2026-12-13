<?php

use App\Http\Controllers\Api\DefectaApiController;
use App\Http\Controllers\Api\StockApiController;
use App\Http\Controllers\Inventory\DefectaController;
use App\Http\Controllers\Inventory\DefectaNoteController;
use App\Http\Controllers\Inventory\ExpiryController;
use App\Http\Controllers\Inventory\SaleController;
use App\Http\Controllers\Inventory\ShiftController;
use App\Http\Controllers\Inventory\StockController;
use Illuminate\Support\Facades\Route;

// Route milik Anggota 3. Semua route di file ini sudah berada di dalam middleware auth.

Route::middleware('module:stock')->group(function () {
    Route::get('/stok', [StockController::class, 'index'])->name('stock.index');
    Route::get('/stok/pergerakan', [StockController::class, 'movements'])->name('stock.movements');
    Route::get('/stok/{medicine}', [StockController::class, 'show'])->name('stock.show');
    Route::get('/stok/{medicine}/penyesuaian', [StockController::class, 'adjustForm'])->name('stock.adjust');
    Route::post('/stok/{medicine}/penyesuaian', [StockController::class, 'adjust'])->name('stock.adjust.store');
});

Route::middleware('module:expiry')->group(function () {
    Route::get('/kedaluwarsa', [ExpiryController::class, 'index'])->name('expiry.index');
    Route::get('/kedaluwarsa/{batch}', [ExpiryController::class, 'show'])->name('expiry.show');
    Route::post('/kedaluwarsa/{batch}', [ExpiryController::class, 'act'])->name('expiry.act');
});

Route::middleware('module:sales')->group(function () {
    Route::get('/penjualan/baru', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/penjualan/keranjang', [SaleController::class, 'addToCart'])->name('sales.cart.add');
    Route::delete('/penjualan/keranjang', [SaleController::class, 'clearCart'])->name('sales.cart.clear');
    Route::delete('/penjualan/keranjang/{medicine}', [SaleController::class, 'removeFromCart'])->name('sales.cart.remove');
    Route::post('/penjualan', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/penjualan/riwayat', [SaleController::class, 'index'])->name('sales.index');
    // whereNumber agar /penjualan/analisis (milik Anggota 4) tidak dianggap sebagai id transaksi.
    Route::get('/penjualan/{sale}', [SaleController::class, 'show'])->whereNumber('sale')->name('sales.show');
});

Route::middleware('module:shifts')->group(function () {
    Route::get('/serah-terima', [ShiftController::class, 'handover'])->name('shift.handover');
    Route::post('/serah-terima', [ShiftController::class, 'close'])->name('shift.close');
    Route::get('/shift', [ShiftController::class, 'index'])->name('shifts.index');
    Route::get('/shift/{shift}', [ShiftController::class, 'show'])->name('shifts.show');
    Route::get('/shift/{shift}/csv', [ShiftController::class, 'csv'])->name('shifts.csv');
    Route::get('/defecta', [DefectaController::class, 'index'])->name('defecta.index');
    Route::get('/defecta/csv', [DefectaController::class, 'csv'])->name('defecta.csv');

    // CRUD catatan defecta.
    Route::get('/catatan-defecta', [DefectaNoteController::class, 'index'])->name('defecta-notes.index');
    Route::get('/catatan-defecta/tambah', [DefectaNoteController::class, 'create'])->name('defecta-notes.create');
    Route::post('/catatan-defecta', [DefectaNoteController::class, 'store'])->name('defecta-notes.store');
    Route::get('/catatan-defecta/{defectaNote}/edit', [DefectaNoteController::class, 'edit'])->name('defecta-notes.edit');
    Route::put('/catatan-defecta/{defectaNote}', [DefectaNoteController::class, 'update'])->name('defecta-notes.update');
    Route::delete('/catatan-defecta/{defectaNote}', [DefectaNoteController::class, 'destroy'])->name('defecta-notes.destroy');
    Route::post('/defecta/catat/{medicine}', [DefectaNoteController::class, 'quick'])->name('defecta-notes.quick');
});

// REST API (hanya GET) milik Anggota 3. Memakai sesi login yang sama; respons selalu JSON.
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/stok', [StockApiController::class, 'index'])->middleware('module:stock')->name('stock.index');
    Route::get('/stok/{medicine}', [StockApiController::class, 'show'])->middleware('module:stock')->name('stock.show');
    Route::get('/defecta', [DefectaApiController::class, 'index'])->middleware('module:shifts')->name('defecta.index');
    Route::get('/catatan-defecta', [DefectaApiController::class, 'notes'])->middleware('module:shifts')->name('defecta-notes.index');
    Route::get('/catatan-defecta/{defectaNote}', [DefectaApiController::class, 'note'])->middleware('module:shifts')->name('defecta-notes.show');
});