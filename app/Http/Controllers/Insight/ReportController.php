<?php
 
namespace App\Http\Controllers\Insight;
 
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\ReportBuilder;
use App\Support\Csv;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
 
class ReportController extends Controller
{
    public function index(Request $request, ReportBuilder $builder)
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(ReportBuilder::TYPES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'category' => ['nullable', 'exists:categories,id'],
        ], [], ['type' => 'Jenis laporan', 'from' => 'Tanggal awal', 'to' => 'Tanggal akhir', 'category' => 'Kategori']);
 
        $type = $data['type'] ?? 'sales';
        $from = Carbon::parse($data['from'] ?? today()->startOfMonth());
        $to = Carbon::parse($data['to'] ?? today()->endOfMonth());
        $report = $builder->build($type, $from, $to, isset($data['category']) ? (int) $data['category'] : null);
 
        if ($request->query('export') === 'csv') {
            return Csv::download('laporan-'.$type.'-'.today()->toDateString().'.csv', $report['headers'], $report['rows']);
        }
 
        // Tabel dipecah 15 baris per halaman seperti desain; unduhan tetap berisi semua baris.
        $rows = collect($report['rows'])->values();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paged = new LengthAwarePaginator($rows->forPage($page, 15), $rows->count(), 15, $page, ['path' => $request->url(), 'query' => $request->query()]);
 
        return view('insight.reports.index', [
            'report' => $report, 'rows' => $paged, 'type' => $type, 'from' => $from, 'to' => $to,
            'summary' => $type === 'sales' ? $builder->salesSummary($from, $to) : null,
            'types' => ReportBuilder::TYPES, 'categories' => Category::orderBy('name')->get(),
        ]);
    }
}
