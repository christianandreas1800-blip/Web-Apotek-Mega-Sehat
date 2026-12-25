<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Promotion;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\User;
use App\Services\ShiftService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Satu alur lengkap memakai data seeder asli:
 * penerimaan barang -> promosi -> penjualan -> serah terima TTK 1
 * -> TTK 2 -> defecta -> penyesuaian -> dashboard.
 */
class EndToEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_lengkap_dari_penerimaan_barang_sampai_serah_terima_ttk(): void
    {
        $this->seed();

        $admin = User::where('username', 'admin')->firstOrFail();
        $alexa = User::where('username', 'alexa')->firstOrFail();
        $dedi = User::where('username', 'dedi')->firstOrFail();
        $sari = User::where('username', 'sari')->firstOrFail();

        $paracetamol = Medicine::where('code', 'OBT-001')->firstOrFail();

        $stock = app(StockService::class);
        $shifts = app(ShiftService::class);

        $this->assertSame(185, $stock->total($paracetamol));

        // 1. TTK 1 (Dedi) login: shift otomatis terbuka.
        $this->post('/login', [
            'login' => 'dedi',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $shift = $shifts->current($dedi);

        $this->assertNotNull($shift);
        $this->assertSame(
            $shift->counts()->count(),
            Medicine::where('status', 'active')->count()
        );

        // 2. Admin menerima PO-00125: Vitamin C 45 diterima, 5 rusak.
        $po = PurchaseOrder::where('po_number', 'PO-00125')->firstOrFail();

        $items = $po->items->map(function ($i) {
            $damaged = $i->medicine->code === 'OBT-002' ? 5 : 0;

            return [
                'medicine_id' => $i->medicine_id,
                'received_qty' => $i->medicine->code === 'OBT-002'
                    ? 45
                    : $i->quantity,
                'damaged_qty' => $damaged,
                'batch_number' => 'N-'.$i->medicine->code,
                'expiry_date' => today()->addDays(800)->toDateString(),
                'diff_reason' => $damaged ? 'Kemasan rusak' : null,
            ];
        })->all();

        $this->actingAs($admin)
            ->post(route('receipts.store', $po), ['items' => $items])
            ->assertRedirect(route('receipts.show', $po));

        $this->assertSame('partial', $po->fresh()->status);
        $this->assertSame(285, $stock->total($paracetamol));
        $this->assertSame(
            98,
            $stock->total(Medicine::where('code', 'OBT-002')->first())
        );

        // 3. Apoteker membuat rekomendasi, mengajukan, dan menyetujui promosi.
        $this->actingAs($alexa)
            ->post(route('promotions.generate'))
            ->assertRedirect();

        $promo = Promotion::where('medicine_id', $paracetamol->id)
            ->where('status', 'recommended')
            ->firstOrFail();

        $this->post(route('promotions.submit', $promo))->assertRedirect();

        $this->post(route('promotions.approve', $promo), [
            'discount_percent' => 20,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
        ])->assertRedirect();

        $this->assertSame(1600, $paracetamol->fresh()->currentPrice());

        // 4. Dedi menjual 20 Paracetamol dengan harga promo dan FEFO.
        $this->actingAs($dedi)
            ->withSession(['cart' => [$paracetamol->id => 20]])
            ->post('/penjualan', [
                'payment_method' => 'cash',
                'paid_amount' => 50000,
            ])->assertRedirect();

        $sale = Sale::latest('id')->firstOrFail();

        $this->assertSame(32000, (int) $sale->total);
        $this->assertSame(18000, (int) $sale->change_amount);
        $this->assertSame(
            ['P001', 'P002'],
            $sale->items->pluck('batch_number')->all()
        );
        $this->assertSame(265, $stock->total($paracetamol));

        // 5. Dedi logout dan melakukan serah terima shift.
        $this->post('/logout')->assertRedirect(route('shift.handover'));

        $row = $shifts->rows($shift)
            ->firstWhere('medicine_id', $paracetamol->id);

        $this->assertSame(
            [185, 100, 20, 265],
            [
                $row->opening_qty,
                $row->in_qty,
                $row->sold_qty,
                $row->system_qty,
            ]
        );

        $this->get(route('shift.handover'))
            ->assertOk()
            ->assertSee('Stok sistem');

        // 6. Menutup shift dengan selisih satu strip dan catatan.
        $this->post('/serah-terima', [
            'physical' => [$paracetamol->id => 264],
            'note' => 'Satu strip hilang',
        ])->assertRedirect(route('shifts.show', $shift));

        $closed = $shift->fresh();

        $this->assertSame('closed', $closed->status);
        $this->assertSame(1, $closed->sales_count);
        $this->assertSame(32000, (int) $closed->sales_total);
        $this->assertSame(
            1,
            $closed->counts()->where('diff_qty', '!=', 0)->count()
        );

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // 7. TTK 2 (Sari) login dan mendapat shift sebelumnya.
        $this->post('/login', [
            'login' => 'sari',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $next = $shifts->current($sari);

        $this->assertSame($shift->id, $next->previous_shift_id);
        $this->assertSame(
            265,
            $next->counts()
                ->where('medicine_id', $paracetamol->id)
                ->value('opening_qty')
        );

        // 8. Buku defecta memuat obat menipis.
        $this->actingAs($sari)
            ->get('/defecta')
            ->assertOk()
            ->assertSee('Antasida DOEN')
            ->assertSee('Sirup Batuk Anak')
            ->assertDontSee('Amoxicillin 500 mg');

        // 9. Apoteker menyesuaikan stok sesuai selisih fisik.
        $p002 = Batch::where('batch_number', 'P002')->firstOrFail();

        $this->actingAs($alexa)
            ->post(route('stock.adjust.store', $paracetamol), [
                'batch_id' => $p002->id,
                'direction' => 'reduce',
                'qty' => 1,
                'reason' => 'Selisih stok opname',
            ])->assertRedirect();

        $this->assertSame(264, $stock->total($paracetamol));

        // 10. Dashboard dan laporan shift.
        $this->actingAs($sari)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Serah terima terakhir')
            ->assertSee('1 obat berselisih');

        $this->actingAs($admin)
            ->get('/laporan?type=shifts&export=csv')
            ->assertOk();

        $this->get('/penjualan/analisis')->assertOk();

        // 11. Pemeriksaan REST API.
        $this->getJson('/api/obat')
            ->assertOk()
            ->assertJsonCount(6, 'data');

        $this->getJson('/api/stok/'.$paracetamol->id)
            ->assertOk()
            ->assertJsonPath('data.stock', 264);

        $this->getJson('/api/promosi?status=active')->assertOk();

        $this->getJson('/api/pengguna')
            ->assertOk()
            ->assertJsonCount(5, 'data');

        $this->assertTrue(
            AppNotification::where('category', 'procurement')->exists()
        );

        $this->assertTrue(
            AppNotification::where('category', 'promotion')->exists()
        );
    }
}