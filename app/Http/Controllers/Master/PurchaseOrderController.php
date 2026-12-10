<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\PurchaseOrderRequest;
use App\Models\Medicine;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\StockService;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = PurchaseOrder::with('supplier')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where('po_number', 'like', "%$s%"))
            ->when($request->date, fn ($q, $d) => $q->whereDate('ordered_at', $d))
            ->latest('id')->paginate(10)->withQueryString();

        $stats = [
            'month' => PurchaseOrder::whereYear('ordered_at', now()->year)
                ->whereMonth('ordered_at', now()->month)->count(),
            'ordered' => PurchaseOrder::where('status', 'ordered')->count(),
            'shipping' => PurchaseOrder::where('status', 'shipping')->count(),
            'done' => PurchaseOrder::where('status', 'received')->count(),
        ];

        return view('master.purchase-orders.index', compact('orders', 'stats'));
    }

    public function create(Request $request, StockService $stock)
    {
        $draft = $request->query('ulang')
            ? PurchaseOrder::with('items')->where('status', 'draft')->find($request->query('ulang'))
            : null;

        $rows = old('items', match (true) {
            $draft !== null => $draft->items->map(
                fn ($i) => $i->only(['medicine_id', 'quantity', 'unit_price'])
            )->all(),

            $request->query('dari') === 'defecta' => $stock->defecta()->map(fn ($m) => [
                'medicine_id' => $m->id,
                'quantity' => max($m->suggested, 1),
                'unit_price' => $m->buy_price,
            ])->all(),

            default => [],
        });

        return view('master.purchase-orders.create', [
            'suppliers' => Supplier::where('status', 'active')->orderBy('company_name')->get(),
            'medicines' => Medicine::where('status', 'active')->orderBy('name')->get(),
            'rows' => array_values($rows),
            'draft' => $draft,
        ]);
    }

    public function store(PurchaseOrderRequest $request): RedirectResponse
    {
        $po = DB::transaction(function () use ($request) {
            if ($request->filled('replace_id')) {
                PurchaseOrder::where('id', $request->integer('replace_id'))
                    ->where('status', 'draft')->delete();
            }

            $po = PurchaseOrder::create([
                ...$request->safe()->only([
                    'supplier_id', 'ordered_at', 'eta_date', 'payment_term', 'note'
                ]),
                'po_number' => 'TMP-' . Str::random(12),
                'created_by' => $request->user()->id,
                'status' => 'draft',
            ]);

            $total = 0;

            foreach ($request->validated('items') as $item) {
                $subtotal = $item['quantity'] * $item['unit_price'];

                $po->items()->create([
                    ...$item,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;
            }

            $po->update([
                'po_number' => 'PO-' . str_pad($po->id, 5, '0', STR_PAD_LEFT),
                'total' => $total,
            ]);

            $po->addLog('draft', 'PO dibuat');

            return $po;
        });

        if ($request->boolean('save_draft')) {
            return redirect()->route('purchase-orders.show', $po)
                ->with('success', "Draft {$po->po_number} disimpan.");
        }

        return redirect()->route('purchase-orders.review', $po);
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load([
            'supplier',
            'creator',
            'items.medicine',
            'logs.user',
            'receipt'
        ]);

        return view('master.purchase-orders.show', ['po' => $purchaseOrder]);
    }

    public function review(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'items.medicine']);

        return view('master.purchase-orders.review', ['po' => $purchaseOrder]);
    }

    public function send(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        return $this->moveTo(
            $purchaseOrder,
            'draft',
            'ordered',
            'PO dikirim ke pemasok.'
        );
    }

    public function ship(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        return $this->moveTo(
            $purchaseOrder,
            'ordered',
            'shipping',
            'Pemasok mengirim barang.'
        );
    }

    public function cancel(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        abort_unless(
            in_array($purchaseOrder->status, ['draft', 'ordered'], true),
            422,
            'PO ini tidak dapat dibatalkan.'
        );

        $purchaseOrder->update(['status' => 'cancelled']);
        $purchaseOrder->addLog('cancelled', 'PO dibatalkan');

        return redirect()->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'PO dibatalkan.');
    }

    private function moveTo(
        PurchaseOrder $po,
        string $from,
        string $to,
        string $note
    ): RedirectResponse {
        if ($po->status !== $from) {
            return back()->with('error', 'Status PO tidak sesuai untuk aksi ini.');
        }

        $po->update(['status' => $to]);
        $po->addLog($to, $note);

        Notifier::send(
            'procurement',
            $po->po_number . ': ' . PurchaseOrder::STATUS_LABEL[$to],
            $po->supplier->company_name
        );

        return redirect()->route('purchase-orders.show', $po)
            ->with(
                'success',
                'Status PO menjadi ' . PurchaseOrder::STATUS_LABEL[$to] . '.'
            );
    }
}