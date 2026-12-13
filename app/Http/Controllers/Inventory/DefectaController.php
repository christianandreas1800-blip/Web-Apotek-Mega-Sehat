<?php
 
namespace App\Http\Controllers\Inventory;
 
use App\Http\Controllers\Controller;
use App\Models\DefectaNote;
use App\Services\StockService;
use App\Support\Csv;
 
class DefectaController extends Controller
{
    public function index(StockService $stock)
    {
        return view('inventory.defecta.index', ['defecta' => $stock->defecta(), 'notes' => self::latestNotes()]);
    }
 
    public function csv(StockService $stock)
    {
        $rows = $stock->defecta()->map(fn ($m) => [
            $m->code, $m->name, $m->unit, $m->stock_now, $m->min_stock, $m->sold_7d, $m->suggested,
            $m->last_supplier ?? '', $m->defecta_status,
        ]);
 
        return Csv::download('buku-defecta-'.today()->toDateString().'.csv',
            ['Kode', 'Obat', 'Satuan', 'Stok sistem', 'Stok minimum', 'Terjual 7 hari', 'Saran pesan', 'Supplier terakhir', 'Status'], $rows);
    }
 
    /** Catatan terbaru per obat, dipakai untuk menandai kolom Dicatat. */
    public static function latestNotes()
    {
        return DefectaNote::whereNotNull('medicine_id')->latest('id')->get()->unique('medicine_id')->keyBy('medicine_id');
    }
}