<?php
 
namespace App\Http\Controllers\Insight;
 
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Batch;
use App\Models\PoStatusLog;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\StockAdjustment;
use App\Services\StockService;
use Illuminate\Http\Request;
 
class DashboardController extends Controller
{
    public function __invoke(Request $request, StockService $stock)
    {
        $user = $request->user();
        $period = in_array($request->period, ['day', 'week', 'month'], true) ? $request->period : 'day';
        $from = match ($period) {
            'week' => today()->subDays(6),
            'month' => today()->startOfMonth(),
            default => today(),
        };
 
        $periodSales = Sale::where('status', 'completed')->where('sold_at', '>=', $from);
        $summary = ['count' => (clone $periodSales)->count(), 'total' => (int) (clone $periodSales)->sum('total')];
 
        $cards = [
            'stock' => (int) Batch::where('status', 'available')->sum('stock'),
            'low' => $stock->defecta()->count(),
            'expiring' => Batch::where('status', 'available')->where('stock', '>', 0)->whereDate('expiry_date', '<=', today()->addDays(30))->count(),
            'po' => PurchaseOrder::whereIn('status', ['ordered', 'shipping'])->count(),
        ];
 
        $orders = $user->canAccess('purchase_orders')
            ? PurchaseOrder::with('supplier')->latest('id')->limit(5)->get()
            : collect();
 
        $activities = collect()
            ->merge(Sale::with('user')->latest('sold_at')->limit(5)->get()->map(fn ($s) => [
                'type' => 'sale', 'time' => $s->sold_at, 'text' => "{$s->trx_number} senilai Rp ".number_format($s->total, 0, ',', '.')." oleh {$s->user->name}",
            ]))
            ->merge(PoStatusLog::with('purchaseOrder')->latest('id')->limit(5)->get()->map(fn ($l) => [
                'type' => 'po', 'time' => $l->created_at, 'text' => "{$l->purchaseOrder->po_number}: ".PurchaseOrder::STATUS_LABEL[$l->status],
            ]))
            ->merge(StockAdjustment::with(['medicine', 'user'])->latest('id')->limit(5)->get()->map(fn ($a) => [
                'type' => 'adjust', 'time' => $a->created_at, 'text' => "Penyesuaian stok {$a->medicine->name} ({$a->reason}) oleh {$a->user->name}",
            ]))
            ->sortByDesc('time')->take(8)->values();
 
        // Kartu serah terima: rekap shift terakhir yang sudah ditutup.
        $lastShift = $user->canAccess('shifts')
            ? Shift::with('user')->where('status', 'closed')
                ->withCount(['counts as diff_count' => fn ($q) => $q->where('diff_qty', '!=', 0)])
                ->latest('ended_at')->first()
            : null;
 
        $notifications = AppNotification::where('is_read', false)->latest('id')->limit(3)->get();
 
        return view('insight.dashboard.index', compact('period', 'summary', 'cards', 'orders', 'activities', 'lastShift', 'notifications'));
    }
}
