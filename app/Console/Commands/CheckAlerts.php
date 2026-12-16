<?php
 
namespace App\Console\Commands;
 
use App\Models\Batch;
use App\Services\PromotionService;
use App\Services\StockService;
use App\Support\Notifier;
use Illuminate\Console\Command;
 
class CheckAlerts extends Command
{
    protected $signature = 'apotek:check-alerts';
 
    protected $description = 'Membuat notifikasi stok menipis dan batch kedaluwarsa, serta menyelaraskan status promosi';
 
    public function handle(StockService $stock, PromotionService $promotions): int
    {
        foreach ($stock->defecta() as $m) {
            Notifier::once('stock', "Stok {$m->name} ".strtolower($m->defecta_status),
                "Sisa {$m->stock_now} {$m->unit}, minimum {$m->min_stock}. Saran pesan {$m->suggested}.");
        }
 
        $batches = Batch::with('medicine')->where('status', 'available')->where('stock', '>', 0)
            ->whereDate('expiry_date', '<=', today()->addDays(30))->get();
 
        foreach ($batches as $b) {
            $days = $b->daysLeft();
            Notifier::once('expiry', "Batch {$b->batch_number} ({$b->medicine->name})",
                $days < 0 ? 'Sudah kedaluwarsa dan perlu ditindak.' : "Kedaluwarsa dalam {$days} hari.");
        }
 
        $promotions->syncStatuses();
        $this->info('Pemeriksaan selesai: '.$batches->count().' batch dan '.$stock->defecta()->count().' obat diperiksa.');
 
        return self::SUCCESS;
    }
}
