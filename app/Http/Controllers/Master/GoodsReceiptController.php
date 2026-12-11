<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\GoodsReceiptRequest;
use App\Models\GoodsReceipt;
use App\Models\Medicine;
use App\Models\PurchaseOrder;
use App\Services\StockService;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GoodsReceiptController extends Controller
{
    public function index()
    {
        $waiting = PurchaseOrder::with('supplier')
            ->whereIn('status', ['ordered', 'shipping'])
            ->orderBy('eta_date')
            ->get();

        $done = PurchaseOrder::with(['supplier', 'receipt'])
            ->whereIn('status', ['received', 'partial'])
            ->latest('id')
            ->limit(10)
            ->get();

        return view('master.receipts.index', compact('waiting', 'done'));
    }

    public function create(PurchaseOrder $purchaseOrder)
    {
        if (! in_array($purchaseOrder->status, ['ordered', 'shipping'], true)) {
            return redirect()
                ->route('receipts.index')
                ->with('error', 'PO ini tidak menunggu penerimaan.');
        }

        return view('master.receipts.create', [
            'po' => $purchaseOrder->load(['supplier', 'items.medicine']),
            'draft' => session('receipt_draft.'.$purchaseOrder->id, []),
        ]);
    }

    /** Tombol Simpan Draft: isian pemeriksaan disimpan di sesi, stok belum berubah. */
    public function draft(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        session([
            'receipt_draft.'.$purchaseOrder->id => $request->only(['items', 'note'])
        ]);

        return redirect()
            ->route('receipts.create', $purchaseOrder)
            ->with('success', 'Draft pemeriksaan disimpan. Stok belum bertambah sampai hasil dikonfirmasi.');
    }

    public function store(
        GoodsReceiptRequest $request,
        PurchaseOrder $purchaseOrder,
        StockService $stock
    ): RedirectResponse {
        abort_unless(
            in_array($purchaseOrder->status, ['ordered', 'shipping'], true),
            422,
            'PO ini sudah diterima.'
        );

        DB::transaction(function () use ($request, $purchaseOrder, $stock) {
            $receipt = GoodsReceipt::create([
                'purchase_order_id' => $purchaseOrder->id,
                'received_by' => $request->user()->id,
                'received_at' => now(),
                'note' => $request->input('note'),
            ]);

            $ordered = $purchaseOrder->items->pluck('quantity', 'medicine_id');
            $complete = true;
            $damagedTotal = 0;

            foreach ($request->validated('items') as $row) {
                $good = $row['received_qty'] - $row['damaged_qty'];

                $receipt->items()->create([
                    ...$row,
                    'ordered_qty' => $ordered[$row['medicine_id']],
                    'good_qty' => $good,
                ]);

                // Hanya barang yang layak masuk stok.
                if ($good > 0) {
                    $stock->addBatch(
                        Medicine::findOrFail($row['medicine_id']),
                        $row['batch_number'],
                        $row['expiry_date'],
                        $good,
                        'Penerimaan '.$purchaseOrder->po_number,
                        $receipt->id,
                        'receipt',
                        $receipt->id,
                    );
                }

                $complete = $complete && $good >= $ordered[$row['medicine_id']];
                $damagedTotal += $row['damaged_qty'];
            }

            $status = $complete ? 'received' : 'partial';

            $purchaseOrder->update(['status' => $status]);
            $purchaseOrder->addLog($status, 'Barang diterima dan diverifikasi');

            Notifier::send(
                'procurement',
                $purchaseOrder->po_number.': '.PurchaseOrder::STATUS_LABEL[$status],
                $damagedTotal > 0
                    ? "Ada $damagedTotal barang rusak/ditolak."
                    : 'Seluruh barang sesuai pesanan.'
            );
        });

        session()->forget('receipt_draft.'.$purchaseOrder->id);

        return redirect()
            ->route('receipts.show', $purchaseOrder)
            ->with('success', 'Penerimaan barang tersimpan dan stok diperbarui.');
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $receipt = $purchaseOrder->receipt()
            ->with(['items.medicine', 'receiver'])
            ->firstOrFail();

        $summary = [
            'good' => $receipt->items->sum('good_qty'),
            'damaged' => $receipt->items->sum('damaged_qty'),
            'short' => $receipt->items->sum(
                fn ($i) => max($i->ordered_qty - $i->good_qty, 0)
            ),
            'over' => $receipt->items->sum(
                fn ($i) => max($i->good_qty - $i->ordered_qty, 0)
            ),
        ];

        return view('master.receipts.show', [
            'po' => $purchaseOrder->load('supplier'),
            'receipt' => $receipt,
            'summary' => $summary,
        ]);
    }
}