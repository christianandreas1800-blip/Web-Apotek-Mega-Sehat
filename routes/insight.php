File: routes/insight.php
<?php
 
use App\Http\Controllers\Api\PromotionApiController;
use App\Http\Controllers\Insight\AnalyticsController;
use App\Http\Controllers\Insight\DashboardController;
use App\Http\Controllers\Insight\NotificationController;
use App\Http\Controllers\Insight\PromotionController;
use App\Http\Controllers\Insight\ReportController;
use Illuminate\Support\Facades\Route;
 
// Route milik Anggota 4. Semua route di file ini sudah berada di dalam middleware auth.
 
Route::get('/dashboard', DashboardController::class)->name('dashboard');
 
Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
 
Route::middleware('module:reports')->group(function () {
    Route::get('/penjualan/analisis', AnalyticsController::class)->name('sales.analytics');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
});
 
Route::middleware('module:promotions')->group(function () {
    Route::get('/promosi', [PromotionController::class, 'index'])->name('promotions.index');
    Route::get('/promosi/riwayat', [PromotionController::class, 'history'])->name('promotions.history');
    Route::post('/promosi/rekomendasi', [PromotionController::class, 'generate'])->name('promotions.generate');
    Route::get('/promosi/tambah', [PromotionController::class, 'create'])->name('promotions.create');
    Route::post('/promosi', [PromotionController::class, 'store'])->name('promotions.store');
    Route::get('/promosi/{promotion}', [PromotionController::class, 'show'])->name('promotions.show');
    Route::get('/promosi/{promotion}/edit', [PromotionController::class, 'edit'])->name('promotions.edit');
    Route::put('/promosi/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
    Route::delete('/promosi/{promotion}', [PromotionController::class, 'destroy'])->name('promotions.destroy');
    Route::post('/promosi/{promotion}/ajukan', [PromotionController::class, 'submit'])->name('promotions.submit');
    Route::post('/promosi/{promotion}/setujui', [PromotionController::class, 'approve'])->name('promotions.approve');
    Route::post('/promosi/{promotion}/tolak', [PromotionController::class, 'reject'])->name('promotions.reject');
});
 
// REST API (hanya GET) milik Anggota 4. Memakai sesi login yang sama; respons selalu JSON.
Route::prefix('api')->name('api.')->middleware('module:promotions')->group(function () {
    Route::get('/promosi', [PromotionApiController::class, 'index'])->name('promotions.index');
    Route::get('/promosi/{promotion}', [PromotionApiController::class, 'show'])->name('promotions.show');
});
