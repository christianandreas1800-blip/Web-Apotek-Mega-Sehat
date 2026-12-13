<?php
 
namespace Tests\Feature;
 
use App\Models\Batch;
use App\Models\Category;
use App\Models\DefectaNote;
use App\Models\Medicine;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use App\Services\ShiftService;
use App\Services\StockService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;
 
class InventoryTest extends TestCase
{
    use RefreshDatabase;
 
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }
 
    private function user(string $role, string $name): User
    {
        return User::create([
            'name' => $name, 'username' => $name, 'email' => $name.'@uji.test',
            'password' => 'password123', 'role' => $role, 'status' => 'active',
        ]);
    }
 
    /** Obat dengan dua batch: A (12 strip, 30 hari) dan B (8 strip, 10 hari). Total 20. Dibuat sejam lalu. */
    private function medicine(): Medicine
    {
        $m = Medicine::create([
            'code' => 'OBT-001', 'name' => 'Obat Uji', 'category_id' => Category::create(['name' => 'Uji'])->id,
            'form' => 'Tablet', 'unit' => 'Strip', 'buy_price' => 1000, 'sell_price' => 1500, 'min_stock' => 5,
        ]);
        $this->travelTo(now()->subHour());
        $stock = app(StockService::class);
        $stock->addBatch($m, 'A', today()->addDays(30)->toDateString(), 12, 'uji');
        $stock->addBatch($m, 'B', today()->addDays(10)->toDateString(), 8, 'uji');
        $this->travelBack();
 
        return $m;
    }
 
    public function test_penjualan_memakai_fefo_dan_mengurangi_stok(): void
    {
        $m = $this->medicine();
 
        $sale = app(SaleService::class)->checkout($this->user('ttk', 'dedi'), [$m->id => 10], 'cash', 20000);
 
        $this->assertSame(15000, (int) $sale->total);
        $this->assertSame(5000, (int) $sale->change_amount);
        $this->assertSame(10, app(StockService::class)->total($m));
        $this->assertCount(2, $sale->items);
        $this->assertSame(0, Batch::where('batch_number', 'B')->value('stock'));
        $this->assertSame(10, Batch::where('batch_number', 'A')->value('stock'));
    }
 
    public function test_uang_tunai_yang_kurang_ditolak(): void
    {
        $m = $this->medicine();
 
        $this->expectException(RuntimeException::class);
        app(SaleService::class)->checkout($this->user('ttk', 'dedi'), [$m->id => 4], 'cash', 1000);
    }
 
    public function test_stok_tidak_cukup_membatalkan_seluruh_transaksi(): void
    {
        $m = $this->medicine();
 
        try {
            app(SaleService::class)->checkout($this->user('ttk', 'dedi'), [$m->id => 99], 'qris', 0);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            $this->assertSame(20, app(StockService::class)->total($m));
            $this->assertSame(0, Sale::count());
        }
    }
 
    public function test_kasir_dapat_menambah_keranjang_dan_membayar_lewat_halaman(): void
    {
        $m = $this->medicine();
        $ttk = $this->user('ttk', 'dedi');
 
        $this->actingAs($ttk)->post('/penjualan/keranjang', ['medicine_id' => $m->id, 'quantity' => 2])
            ->assertSessionHas('cart');
 
        $this->withSession(['cart' => [$m->id => 2]])->post('/penjualan', ['payment_method' => 'qris'])
            ->assertRedirect(route('sales.show', Sale::firstOrFail()));
 
        $this->assertSame(18, app(StockService::class)->total($m));
    }
 
    public function test_ttk_tidak_boleh_menyesuaikan_stok_tetapi_apoteker_boleh(): void
    {
        $m = $this->medicine();
        $batch = Batch::where('batch_number', 'A')->first();
        $payload = ['batch_id' => $batch->id, 'direction' => 'reduce', 'qty' => 3, 'reason' => 'Barang rusak'];
 
        $this->actingAs($this->user('ttk', 'dedi'))->post(route('stock.adjust.store', $m), $payload)->assertForbidden();
        $this->actingAs($this->user('apoteker', 'alexa'))->post(route('stock.adjust.store', $m), $payload)->assertRedirect();
 
        $this->assertSame(9, $batch->fresh()->stock);
        $this->assertDatabaseHas('stock_adjustments', ['batch_id' => $batch->id, 'qty' => 3]);
    }
 
    public function test_karantina_mengeluarkan_batch_dari_stok_dan_promo_membuat_rekomendasi(): void
    {
        $m = $this->medicine();
        $batch = Batch::where('batch_number', 'B')->first();
        $apoteker = $this->actingAs($this->user('apoteker', 'alexa'));
 
        $apoteker->post(route('expiry.act', $batch), ['action' => 'promo'])->assertRedirect();
        $this->assertDatabaseHas('promotions', ['medicine_id' => $m->id, 'status' => 'recommended', 'discount_percent' => 30]);
 
        $apoteker->post(route('expiry.act', $batch), ['action' => 'quarantine'])->assertRedirect();
        $this->assertSame('quarantine', $batch->fresh()->status);
        $this->assertSame(12, app(StockService::class)->total($m));
    }
 
    public function test_serah_terima_ttk1_ke_ttk2_menghitung_otomatis_dan_menyimpan_selisih(): void
    {
        $m = $this->medicine();
        $shifts = app(ShiftService::class);
        $dedi = $this->user('ttk', 'dedi');
        $sari = $this->user('ttk', 'sari');
 
        // TTK 1 login (shift terbuka), menjual 5 strip.
        $shift = $shifts->open($dedi);
        app(SaleService::class)->checkout($dedi, [$m->id => 5], 'qris', 0);
 
        $this->actingAs($dedi)->get('/serah-terima')->assertOk()->assertSee('Stok sistem');
 
        // Ada selisih fisik tanpa catatan: ditolak.
        $this->post('/serah-terima', ['physical' => [$m->id => 14]])->assertSessionHasErrors('note');
 
        // Dengan catatan: shift tertutup dan rekap tersimpan.
        $this->post('/serah-terima', ['physical' => [$m->id => 14], 'note' => 'Satu strip rusak'])
            ->assertRedirect(route('shifts.show', $shift));
 
        $row = $shift->fresh()->counts()->first();
        $this->assertSame('closed', $shift->fresh()->status);
        $this->assertSame([20, 0, 5, 15, 14, -1], [$row->opening_qty, $row->in_qty, $row->sold_qty, $row->system_qty, $row->physical_qty, $row->diff_qty]);
        $this->assertSame(1, $shift->fresh()->sales_count);
 
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
 
        // TTK 2 login: shift baru menunjuk shift TTK 1, stok awal sama dengan stok sistem terakhir.
        $next = $shifts->open($sari);
        $this->assertSame($shift->id, $next->previous_shift_id);
        $this->assertSame(15, $next->counts()->first()->opening_qty);
    }
 
    public function test_buku_defecta_menampilkan_obat_menipis_dan_dapat_diunduh(): void
    {
        $m = $this->medicine();
        $dedi = $this->user('ttk', 'dedi');
        app(SaleService::class)->checkout($dedi, [$m->id => 16], 'qris', 0);
 
        $this->actingAs($dedi)->get('/defecta')->assertOk()->assertSee('Obat Uji')->assertSee('Menipis');
 
        $this->get('/defecta/csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
 
    public function test_ttk_dapat_mengelola_catatan_defecta_secara_lengkap(): void
    {
        $this->actingAs($this->user('ttk', 'dedi'));
 
        $this->post(route('defecta-notes.store'), ['item_name' => 'Masker medis', 'qty' => 5, 'note' => 'Barang di luar daftar obat'])
            ->assertRedirect(route('defecta-notes.index'));
        $note = DefectaNote::firstOrFail();
        $this->assertSame('pending', $note->status);
        $this->assertNull($note->noted_at);
 
        $this->get(route('defecta-notes.index'))->assertOk()->assertSee('Masker medis');
 
        $this->put(route('defecta-notes.update', $note), ['item_name' => 'Masker medis', 'qty' => 8, 'status' => 'noted'])->assertRedirect();
        $this->assertSame(8, $note->fresh()->qty);
        $this->assertNotNull($note->fresh()->noted_at);
 
        $this->post(route('defecta-notes.store'), ['item_name' => '', 'qty' => 0])->assertSessionHasErrors(['item_name', 'qty']);
 
        $this->delete(route('defecta-notes.destroy', $note))->assertRedirect();
        $this->assertDatabaseMissing('defecta_notes', ['id' => $note->id]);
    }
 
    public function test_tombol_catat_membuat_catatan_dari_saran_dan_menandai_buku_defecta(): void
    {
        $m = $this->medicine();
        $dedi = $this->user('ttk', 'dedi');
        app(SaleService::class)->checkout($dedi, [$m->id => 16], 'qris', 0);
 
        $this->actingAs($dedi)->post(route('defecta-notes.quick', $m))->assertRedirect();
        $this->assertSame(1, DefectaNote::count());
        $this->assertSame(6, DefectaNote::first()->qty);
 
        $this->post(route('defecta-notes.quick', $m))->assertSessionHas('info');
        $this->assertSame(1, DefectaNote::count());
 
        $this->get('/defecta')->assertOk()->assertSee('Menunggu');
    }
 
    public function test_api_stok_defecta_dan_catatan_berbentuk_json(): void
    {
        $m = $this->medicine();
        $dedi = $this->user('ttk', 'dedi');
        app(SaleService::class)->checkout($dedi, [$m->id => 16], 'qris', 0);
        $note = DefectaNote::create(['medicine_id' => $m->id, 'item_name' => 'Obat Uji', 'qty' => 6, 'status' => 'pending', 'user_id' => $dedi->id]);
        $this->actingAs($dedi);
 
        $this->getJson('/api/stok')->assertOk()->assertJsonPath('data.0.stock', 4)->assertJsonPath('data.0.status', 'Menipis');
        $this->getJson('/api/stok/'.$m->id)->assertOk()->assertJsonPath('data.batches.0.batch_number', 'B');
        $this->getJson('/api/defecta')->assertOk()->assertJsonPath('data.0.suggested', 6);
        $this->getJson('/api/catatan-defecta')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/catatan-defecta/'.$note->id)->assertOk()->assertJsonPath('data.qty', 6);
        $this->getJson('/api/catatan-defecta/99999')->assertNotFound();
        $this->postJson('/api/stok', [])->assertStatus(405);
    }
}