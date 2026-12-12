<?php
 
namespace App\Http\Controllers\Inventory;
 
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\ExpiryAction;
use App\Models\Promotion;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;
 
class ExpiryController extends Controller
{
    /** Label status sesuai Figma 8.0/8.1: Segera (<= 15 hari), Perhatian (16-90 hari). */
    public static function statusOf(Batch $batch): array
    {
        $d = $batch->daysLeft();
 
        return match (true) {
            $d < 0 => ['Kedaluwarsa', 'b-red'],
            $d <= 15 => ['Segera', 'b-red'],
            default => ['Perhatian', 'b-amber'],
        };
    }
 
    public function index(Request $request)
    {
        // Batch ber-stok yang sudah atau akan kedaluwarsa dalam 90 hari.
        $batches = Batch::with('medicine')->where('stock', '>', 0)->where('status', 'available')
            ->whereDate('expiry_date', '<=', today()->addDays(match ($request->range) {
                '30' => 30, '60' => 60, default => 90,
            }))
            ->when($request->q, fn ($q, $s) => $q->whereHas('medicine', fn ($m) => $m->where('name', 'like', "%$s%")))
            ->when($request->period, fn ($q, $p) => $q->whereYear('expiry_date', substr($p, 0, 4))->whereMonth('expiry_date', substr($p, 5, 2)))
            ->orderBy('expiry_date')->get();
 
        return view('inventory.expiry.index', compact('batches'));
    }
 
    public function show(Batch $batch)
    {
        $batch->load(['medicine', 'actions.user']);
        $others = Batch::with('medicine')->where('id', '!=', $batch->id)->where('stock', '>', 0)->where('status', 'available')
            ->whereDate('expiry_date', '<=', today()->addDays(30))->orderBy('expiry_date')->limit(5)->get();
        $entry = StockMovement::where('batch_id', $batch->id)->where('type', 'IN')->oldest('id')->first();
 
        return view('inventory.expiry.show', compact('batch', 'others', 'entry'));
    }
 
    public function act(Request $request, Batch $batch, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['warning', 'promo', 'return', 'dispose', 'quarantine'])],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $medicine = $batch->medicine;
        $days = $batch->daysLeft();
 
        if ($data['action'] === 'quarantine' && $batch->status === 'quarantine') {
            return back()->with('error', 'Batch ini sudah berada di karantina.');
        }
        if (in_array($data['action'], ['return', 'dispose', 'quarantine'], true) && $batch->stock < 1) {
            return back()->with('error', 'Batch ini sudah tidak memiliki stok.');
        }
 
        try {
            switch ($data['action']) {
                case 'warning':
                    Notifier::once('expiry', "Peringatan: batch {$batch->batch_number} ({$medicine->name})",
                        $days < 0 ? 'Sudah kedaluwarsa.' : "Kedaluwarsa dalam {$days} hari.");
                    $message = 'Peringatan dikirim ke notifikasi.';
                    break;
 
                case 'promo':
                    $exists = Promotion::where('medicine_id', $medicine->id)->whereIn('status', ['recommended', 'pending', 'active'])->exists();
                    if ($exists) {
                        return back()->with('error', 'Obat ini sudah memiliki promosi yang berjalan atau menunggu persetujuan.');
                    }
                    Promotion::create([
                        'medicine_id' => $medicine->id, 'name' => 'Diskon kedaluwarsa '.$medicine->name, 'type' => 'discount',
                        'discount_percent' => 30, 'reason' => "Batch {$batch->batch_number} kedaluwarsa dalam {$days} hari",
                        'estimated_impact' => '+25% penjualan', 'status' => 'recommended',
                    ]);
                    $message = 'Rekomendasi promosi dibuat. Persetujuannya ada di menu Promosi.';
                    break;
 
                case 'return':
                    $stock->adjust($batch, 'reduce', $batch->stock, 'Retur ke pemasok', $data['note'] ?? null);
                    $message = 'Stok batch dikeluarkan sebagai retur ke pemasok.';
                    break;
 
                case 'dispose':
                    $stock->adjust($batch, 'reduce', $batch->stock, 'Dikeluarkan dari stok tersedia', $data['note'] ?? null);
                    $message = 'Stok batch dikeluarkan dari stok tersedia.';
                    break;
                default:
                    $stock->quarantine($batch);
                    $message = 'Batch dipindahkan ke karantina dan tidak lagi dihitung sebagai stok tersedia.';
            }
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
 
        ExpiryAction::create(['batch_id' => $batch->id, 'user_id' => $request->user()->id, 'action' => $data['action'], 'note' => $data['note'] ?? null]);
 
        return redirect()->to(str_starts_with(url()->previous(), route('expiry.index').'?') || url()->previous() === route('expiry.index') ? route('expiry.index') : route('expiry.show', $batch))->with('success', $message);
    }
}