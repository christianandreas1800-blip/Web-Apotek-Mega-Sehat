<?php
 
namespace Tests\Feature;
 
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Medicine;
use App\Models\Promotion;
use App\Models\User;
use App\Services\PromotionService;
use App\Services\SaleService;
use App\Services\ShiftService;
use App\Services\StockService;
use App\Support\Notifier;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
 
class InsightTest extends TestCase
{
    use RefreshDatabase;
 
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }
 
    private function user(string $role, string $name, string $status = 'active'): User
    {
        return User::create([
            'name' => $name, 'username' => $name, 'email' => $name.'@uji.test',
            'password' => 'password123', 'role' => $role, 'status' => $status,
        ]);
    }
 
    private function medicine(int $qty = 20, int $expiryDays = 10): Medicine
    {
        $m = Medicine::create([
            'code' => 'OBT-'.uniqid(), 'name' => 'Obat Uji', 'category_id' => Category::firstOrCreate(['name' => 'Uji'])->id,
            'form' => 'Tablet', 'unit' => 'Strip', 'buy_price' => 1000, 'sell_price' => 1500, 'min_stock' => 5,
        ]);
        app(StockService::class)->addBatch($m, 'B1', today()->addDays($expiryDays)->toDateString(), $qty, 'uji');
 
        return $m;
    }
 
    private function promotion(Medicine $m): Promotion
    {
        return Promotion::create([
            'medicine_id' => $m->id, 'name' => 'Diskon uji', 'discount_percent' => 15, 'reason' => 'uji', 'status' => 'recommended',
        ]);
    }
 
    public function test_rekomendasi_dibuat_untuk_batch_yang_segera_kedaluwarsa(): void
    {
        $m = $this->medicine(20, 10);
        $service = app(PromotionService::class);
 
        $this->assertSame(1, $service->generate());
        $this->assertDatabaseHas('promotions', ['medicine_id' => $m->id, 'status' => 'recommended', 'discount_percent' => 30]);
        $this->assertDatabaseHas('app_notifications', ['category' => 'promotion']);
        $this->assertSame(0, $service->generate());
    }
 
    public function test_apoteker_menyetujui_promosi_dan_harga_jual_turun(): void
    {
        $m = $this->medicine();
        $promo = $this->promotion($m);
 
        $apoteker = $this->actingAs($this->user('apoteker', 'alexa'));
        // Alur Figma 10 dan 10.1: rekomendasi diajukan, lalu disetujui dan dipublikasikan.
        $apoteker->post(route('promotions.submit', $promo))->assertRedirect(route('promotions.show', $promo));
        $this->assertSame('pending', $promo->fresh()->status);
 
        $apoteker->post(route('promotions.approve', $promo), [
            'discount_percent' => 20, 'start_date' => today()->toDateString(), 'end_date' => today()->addDays(7)->toDateString(),
        ])->assertRedirect();
        $this->assertSame('active', $promo->fresh()->status);
        $this->assertSame(1200, $m->fresh()->currentPrice());
    }
 
    public function test_promosi_yang_dijadwalkan_baru_berlaku_setelah_tanggal_mulai(): void
    {
        $m = $this->medicine();
        $promo = $this->promotion($m);
 
        $this->actingAs($this->user('apoteker', 'alexa'))->post(route('promotions.approve', $promo), [
            'discount_percent' => 20, 'start_date' => today()->addDay()->toDateString(), 'end_date' => today()->addDays(7)->toDateString(),
        ]);
        $this->assertSame('active', $promo->fresh()->status);
        $this->assertSame(1500, $m->fresh()->currentPrice());
 
        $this->travel(2)->days();
        app(PromotionService::class)->syncStatuses();
 
        $this->assertSame('active', $promo->fresh()->status);
        $this->assertSame(1200, $m->fresh()->currentPrice());
    }
 
    public function test_ttk_tidak_boleh_membuka_promosi(): void
    {
        $this->actingAs($this->user('ttk', 'dedi'))->get('/promosi')->assertForbidden();
    }
 
    public function test_dashboard_menampilkan_rekap_serah_terima_terakhir(): void
    {
        $ttk = $this->user('ttk', 'dedi');
        $shifts = app(ShiftService::class);
        $shifts->close($shifts->open($ttk), []);
 
        $this->actingAs($ttk)->get('/dashboard')->assertOk()->assertSee('Serah terima terakhir');
    }
 
    public function test_analisis_penjualan_tidak_dianggap_id_transaksi(): void
    {
        $m = $this->medicine(20, 300);
        app(SaleService::class)->checkout($this->user('ttk', 'dedi'), [$m->id => 4], 'qris', 0);
 
        $this->actingAs($this->user('apoteker', 'alexa'))->get('/penjualan/analisis')->assertOk()->assertSee('Pendapatan');
    }
 
    public function test_laporan_tampil_dapat_diunduh_dan_menolak_jenis_tidak_dikenal(): void
    {
        $this->actingAs($this->user('apoteker', 'alexa'));
 
        $this->get('/laporan?type=stock')->assertOk();
        $this->get('/laporan?type=sales&export=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get('/laporan?type=ngawur')->assertSessionHasErrors('type');
    }
 
    public function test_notifikasi_dapat_ditandai_dibaca(): void
    {
        $ttk = $this->user('ttk', 'dedi');
        $a = Notifier::send('stock', 'Uji A');
        Notifier::send('stock', 'Uji B');
 
        $this->actingAs($ttk)->post(route('notifications.read', $a))->assertRedirect();
        $this->assertTrue($a->fresh()->is_read);
 
        $this->post(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, AppNotification::where('is_read', false)->count());
    }
 
    public function test_perintah_pemeriksaan_membuat_notifikasi_kedaluwarsa_dan_stok(): void
    {
        $this->medicine(3, 5);
 
        $this->artisan('apotek:check-alerts')->assertSuccessful();
 
        $this->assertDatabaseHas('app_notifications', ['category' => 'expiry']);
        $this->assertDatabaseHas('app_notifications', ['category' => 'stock']);
    }
 
    public function test_promosi_manual_dibuat_diubah_dan_dihapus(): void
    {
        $m = $this->medicine();
        $other = $this->medicine();
        $apoteker = $this->actingAs($this->user('apoteker', 'alexa'));
 
        $apoteker->post(route('promotions.store'), [
            'medicine_id' => $m->id, 'discount_percent' => 10,
            'start_date' => today()->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
        ])->assertRedirect();
        $promo = Promotion::where('medicine_id', $m->id)->firstOrFail();
        $this->assertSame('active', $promo->status);
        $this->assertSame(1350, $m->fresh()->currentPrice());
 
        $apoteker->put(route('promotions.update', $promo), [
            'medicine_id' => $m->id, 'discount_percent' => 20,
            'start_date' => today()->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
        ])->assertRedirect();
        $this->assertSame(1200, $m->fresh()->currentPrice());
 
        // Promosi aktif tidak boleh dihapus.
        $apoteker->delete(route('promotions.destroy', $promo))->assertSessionHas('error');
        $this->assertDatabaseHas('promotions', ['id' => $promo->id]);
 
        // Promosi yang belum mulai berlaku boleh dihapus.
        $apoteker->post(route('promotions.store'), [
            'medicine_id' => $other->id, 'discount_percent' => 10,
            'start_date' => today()->addDays(3)->toDateString(), 'end_date' => today()->addDays(9)->toDateString(),
        ]);
        $scheduled = Promotion::where('medicine_id', $other->id)->firstOrFail();
        $this->assertSame('active', $scheduled->status);
        $apoteker->delete(route('promotions.destroy', $scheduled))->assertRedirect();
        $this->assertDatabaseMissing('promotions', ['id' => $scheduled->id]);
    }
 
    public function test_promosi_manual_ditolak_jika_obat_sudah_berpromosi(): void
    {
        $m = $this->medicine();
        $this->promotion($m);
 
        $this->actingAs($this->user('apoteker', 'alexa'))->post(route('promotions.store'), [
            'medicine_id' => $m->id, 'discount_percent' => 10,
            'start_date' => today()->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
        ])->assertSessionHasErrors('medicine_id');
    }
 
    public function test_api_promosi_hanya_get_dan_berbentuk_json(): void
    {
        $promo = $this->promotion($this->medicine());
        $apoteker = $this->actingAs($this->user('apoteker', 'alexa'));
 
        $apoteker->getJson('/api/promosi')->assertOk()->assertJsonStructure(['data' => [['id', 'name', 'discount_percent', 'status', 'medicine' => ['id', 'name']]]]);
        $apoteker->getJson('/api/promosi/'.$promo->id)->assertOk()->assertJsonPath('data.status', 'recommended');
        $apoteker->getJson('/api/promosi?status=active')->assertOk()->assertJsonCount(0, 'data');
        $apoteker->postJson('/api/promosi', [])->assertStatus(405);
        $this->actingAs($this->user('ttk', 'dedi'))->getJson('/api/promosi')->assertForbidden();
    }
}
