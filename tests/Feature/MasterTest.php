<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Medicine;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function user(string $role, ?string $username = null): User
    {
        $username ??= $role;

        return User::create([
            'name' => $username,
            'username' => $username,
            'email' => $username.'@uji.test',
            'password' => 'password123',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function medicine(string $code = 'OBT-001'): Medicine
    {
        return Medicine::create([
            'code' => $code,
            'name' => 'Obat '.$code,
            'category_id' => Category::firstOrCreate([
                'name' => 'Uji',
            ])->id,
            'form' => 'Tablet',
            'unit' => 'Strip',
            'buy_price' => 1000,
            'sell_price' => 1500,
            'min_stock' => 5,
        ]);
    }

    private function shippingPo(
        User $admin,
        Medicine $medicine,
        int $qty = 100
    ): PurchaseOrder {
        $supplier = Supplier::create([
            'code' => 'SUP-1',
            'company_name' => 'PT Uji',
            'contact_name' => 'Budi',
            'phone' => '0',
            'email' => 'uji@uji.test',
            'city' => 'Purwokerto',
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-UJI',
            'supplier_id' => $supplier->id,
            'created_by' => $admin->id,
            'ordered_at' => today(),
            'status' => 'shipping',
            'total' => $qty * 1000,
        ]);

        $po->items()->create([
            'medicine_id' => $medicine->id,
            'quantity' => $qty,
            'unit_price' => 1000,
            'subtotal' => $qty * 1000,
        ]);

        return $po;
    }

    private function receiptPayload(
        Medicine $medicine,
        int $received,
        int $damaged,
        ?string $reason = null
    ): array {
        return [
            'items' => [[
                'medicine_id' => $medicine->id,
                'received_qty' => $received,
                'damaged_qty' => $damaged,
                'batch_number' => 'T1',
                'expiry_date' => today()->addYear()->toDateString(),
                'diff_reason' => $reason,
            ]],
        ];
    }

    public function test_admin_dapat_menambah_obat(): void
    {
        $category = Category::create(['name' => 'Uji']);

        $this->actingAs($this->user('admin'))->post('/obat', [
            'code' => 'OBT-050',
            'name' => 'Obat Baru',
            'category_id' => $category->id,
            'class' => 'Bebas',
            'form' => 'Tablet',
            'unit' => 'Strip',
            'buy_price' => 1000,
            'sell_price' => 1500,
            'min_stock' => 10,
            'status' => 'active',
        ])->assertRedirect(route('medicines.index'));

        $this->assertDatabaseHas('medicines', [
            'code' => 'OBT-050',
            'exit_method' => 'FEFO',
        ]);
    }

    public function test_harga_jual_tidak_boleh_lebih_rendah_dari_harga_beli(): void
    {
        $category = Category::create(['name' => 'Uji']);

        $this->actingAs($this->user('admin'))->post('/obat', [
            'code' => 'OBT-051',
            'name' => 'Obat Rugi',
            'category_id' => $category->id,
            'class' => 'Bebas',
            'form' => 'Tablet',
            'unit' => 'Strip',
            'buy_price' => 2000,
            'sell_price' => 1000,
            'min_stock' => 10,
            'status' => 'active',
        ])->assertSessionHasErrors('sell_price');
    }

    public function test_ttk_boleh_melihat_tetapi_tidak_boleh_mengubah_obat(): void
    {
        $this->actingAs($this->user('ttk'))
            ->get('/obat')
            ->assertOk();

        $this->post('/obat', [])
            ->assertForbidden();
    }

    public function test_obat_yang_punya_riwayat_dinonaktifkan_bukan_dihapus(): void
    {
        $medicine = $this->medicine();

        app(StockService::class)->addBatch(
            $medicine,
            'B1',
            today()->addYear()->toDateString(),
            10,
            'uji'
        );

        $this->actingAs($this->user('admin'))
            ->delete('/obat/'.$medicine->id);

        $this->assertDatabaseHas('medicines', [
            'id' => $medicine->id,
            'status' => 'inactive',
        ]);
    }

    public function test_po_dibuat_sebagai_draft_dengan_total_benar_lalu_dikirim(): void
    {
        $admin = $this->user('admin');
        $a = $this->medicine('OBT-001');
        $b = $this->medicine('OBT-002');

        $supplier = Supplier::create([
            'code' => 'SUP-1',
            'company_name' => 'PT Uji',
            'contact_name' => 'Budi',
            'phone' => '0',
            'email' => 'u@uji.test',
            'city' => 'X',
        ]);

        $this->actingAs($admin)->post('/purchase-order', [
            'supplier_id' => $supplier->id,
            'ordered_at' => today()->toDateString(),
            'items' => [
                [
                    'medicine_id' => $a->id,
                    'quantity' => 10,
                    'unit_price' => 1000,
                ],
                [
                    'medicine_id' => $b->id,
                    'quantity' => 5,
                    'unit_price' => 2000,
                ],
            ],
        ]);

        $po = PurchaseOrder::firstOrFail();

        $this->assertSame('draft', $po->status);
        $this->assertSame(20000, (int) $po->total);
        $this->assertMatchesRegularExpression('/^PO-\d{5}$/', $po->po_number);

        $this->post(route('purchase-orders.send', $po))
            ->assertRedirect();

        $this->assertSame('ordered', $po->fresh()->status);

        $this->assertDatabaseHas('po_status_logs', [
            'purchase_order_id' => $po->id,
            'status' => 'ordered',
        ]);
    }

    public function test_penerimaan_hanya_memasukkan_barang_layak_dan_status_menjadi_partial(): void
    {
        $admin = $this->user('admin');
        $medicine = $this->medicine();
        $po = $this->shippingPo($admin, $medicine);

        $this->actingAs($admin)
            ->post(
                route('receipts.store', $po),
                $this->receiptPayload($medicine, 100, 10, 'Kemasan rusak')
            )
            ->assertRedirect(route('receipts.show', $po));

        $this->assertSame(
            90,
            app(StockService::class)->total($medicine)
        );

        $this->assertSame('partial', $po->fresh()->status);

        $this->assertDatabaseHas('app_notifications', [
            'category' => 'procurement',
        ]);
    }

    public function test_penerimaan_sesuai_membuat_status_received(): void
    {
        $admin = $this->user('admin');
        $medicine = $this->medicine();
        $po = $this->shippingPo($admin, $medicine);

        $this->actingAs($admin)->post(
            route('receipts.store', $po),
            $this->receiptPayload($medicine, 100, 0)
        );

        $this->assertSame(
            100,
            app(StockService::class)->total($medicine)
        );

        $this->assertSame('received', $po->fresh()->status);
    }

    public function test_selisih_penerimaan_wajib_disertai_alasan(): void
    {
        $admin = $this->user('admin');
        $medicine = $this->medicine();
        $po = $this->shippingPo($admin, $medicine);

        $this->actingAs($admin)->post(
            route('receipts.store', $po),
            $this->receiptPayload($medicine, 90, 0)
        )->assertSessionHasErrors('items.0.diff_reason');

        $this->assertSame(
            0,
            app(StockService::class)->total($medicine)
        );
    }

    public function test_api_obat_mengembalikan_semua_data_dan_data_spesifik(): void
    {
        $m = $this->medicine('OBT-001');
        $this->medicine('OBT-002');

        app(StockService::class)->addBatch(
            $m,
            'B1',
            today()->addYear()->toDateString(),
            12,
            'uji'
        );

        $apoteker = $this->actingAs(
            $this->user('apoteker', 'alexa')
        );

        $apoteker->getJson('/api/obat')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'code',
                    'name',
                    'category',
                    'sell_price',
                    'stock',
                    'status',
                ]],
            ])
            ->assertJsonPath('data.0.stock', 12);

        $apoteker->getJson('/api/obat?q=OBT-002')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $apoteker->getJson('/api/obat/'.$m->id)
            ->assertOk()
            ->assertJsonPath('data.code', 'OBT-001')
            ->assertJsonPath('data.stock', 12);

        $apoteker->getJson('/api/obat/99999')
            ->assertNotFound();
    }

    public function test_api_supplier_hanya_untuk_yang_berhak_dan_tanpa_metode_tulis(): void
    {
        $admin = $this->user('admin', 'admin');

        $supplier = Supplier::create([
            'code' => 'SUP-1',
            'company_name' => 'PT Uji',
            'contact_name' => 'Budi',
            'phone' => '0',
            'email' => 'u@uji.test',
            'city' => 'X',
        ]);

        $this->actingAs($this->user('ttk', 'dedi'))
            ->getJson('/api/supplier')
            ->assertForbidden();

        $this->actingAs($admin)
            ->getJson('/api/supplier')
            ->assertOk()
            ->assertJsonPath('data.0.company_name', 'PT Uji');

        $this->getJson('/api/supplier/'.$supplier->id)
            ->assertOk()
            ->assertJsonPath('data.city', 'X');

        $this->postJson('/api/supplier', [])
            ->assertStatus(405);
    }

    public function test_api_menolak_tamu_dengan_json_401(): void
    {
        $this->getJson('/api/obat')
            ->assertUnauthorized();
    }
}