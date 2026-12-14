<?php
 
namespace App\Http\Controllers\Insight;
 
use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
 
class AnalyticsController extends Controller
{
    public function __invoke(Request $request)
    {
        // Periode sesuai tab Figma 9.4: Hari Ini, 7 Hari, Bulan Ini, Kustom.
        $period = in_array($request->period, ['today', '7', 'month', 'custom'], true) ? $request->period : 'month';
        [$from, $to, $prevFrom, $prevTo] = match ($period) {
            'today' => [today(), now()->endOfDay(), today()->subDay(), today()->subDay()->endOfDay()],
            '7' => [today()->subDays(6), now()->endOfDay(), today()->subDays(13), today()->subDays(7)->endOfDay()],
            'custom' => $this->custom($request),
            default => [today()->startOfMonth(), today()->endOfMonth(), today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        };
 
        $current = $this->totals($from, $to);
        $previous = $this->totals($prevFrom, $prevTo);
        $change = fn ($now, $before) => $before > 0 ? (int) round(($now - $before) / $before * 100) : null;
        $avg = fn ($t) => $t['count'] ? intdiv($t['revenue'], $t['count']) : 0;
        $stats = [
            'revenue' => [$current['revenue'], $change($current['revenue'], $previous['revenue'])],
            'count' => [$current['count'], $change($current['count'], $previous['count'])],
            'avg' => [$avg($current), $change($avg($current), $avg($previous))],
            'units' => [$current['units'], null],
        ];
 
        // Perbandingan per minggu (Mgg 1, Mgg 2, ...) antara periode ini dan periode pembanding.
        $weeks = max((int) ceil(($from->diffInDays($to) + 1) / 7), 1);
        $weekly = fn ($start, $end) => Sale::where('status', 'completed')->whereBetween('sold_at', [$start, $end])->get(['sold_at', 'total'])
            ->groupBy(fn ($s) => min(intdiv((int) $start->diffInDays($s->sold_at), 7), $weeks - 1))->map->sum('total');
        $now = $weekly($from, $to);
        $before = $weekly($prevFrom, $prevTo);
        $chart = collect(range(0, $weeks - 1))->map(fn ($i) => ['label' => 'Mgg '.($i + 1), 'now' => (int) ($now[$i] ?? 0), 'before' => (int) ($before[$i] ?? 0)]);
 
        $sold = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')->whereBetween('sales.sold_at', [$from, $to])
            ->groupBy('sale_items.medicine_id')
            ->selectRaw('sale_items.medicine_id, SUM(sale_items.quantity) as qty, SUM(sale_items.subtotal) as revenue')
            ->get()->keyBy('medicine_id');
 
        $ranking = Medicine::withStock()->where('status', 'active')->get()->map(function ($m) use ($sold) {
            $m->qty = (int) ($sold[$m->id]->qty ?? 0);
            $m->revenue = (int) ($sold[$m->id]->revenue ?? 0);
 
            return $m;
        });
 
        $methods = Sale::where('status', 'completed')->whereBetween('sold_at', [$from, $to])
            ->selectRaw('payment_method, SUM(total) as total')->groupBy('payment_method')->pluck('total', 'payment_method');
 
        return view('insight.analytics.sales', [
            'period' => $period, 'from' => $from, 'to' => $to, 'prevFrom' => $prevFrom, 'prevTo' => $prevTo,
            'stats' => $stats, 'chart' => $chart,
            'best' => $ranking->sortByDesc('qty')->take(5)->values(),
            'worst' => $ranking->where('stock_total', '>', 0)->sortBy('qty')->take(3)->values(),
            'methods' => $methods,
        ]);
    }
 
    /** Periode kustom: from dan to dari form; pembanding adalah rentang sama panjang tepat sebelumnya. */
    private function custom(Request $request): array
    {
        $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']], [], ['from' => 'Tanggal awal', 'to' => 'Tanggal akhir']);
        $from = Carbon::parse($request->from)->startOfDay();
        $to = Carbon::parse($request->to)->endOfDay();
        $len = $from->diffInDays($to) + 1;
 
        return [$from, $to, $from->copy()->subDays($len), $from->copy()->subSecond()];
    }
 
    /** @return array{revenue:int,count:int,units:int} */
    private function totals(CarbonInterface $from, CarbonInterface $to): array
    {
        $sales = Sale::where('status', 'completed')->whereBetween('sold_at', [$from, $to]);
 
        return [
            'revenue' => (int) (clone $sales)->sum('total'),
            'count' => (clone $sales)->count(),
            'units' => (int) SaleItem::whereIn('sale_id', (clone $sales)->select('id'))->sum('quantity'),
        ];
    }
}
