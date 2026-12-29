<?php

namespace Tests\Feature\Api;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SupplierApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => $role,
            'username' => $role,
            'email' => $role.'@uji.test',
            'password' => 'password123',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function payload(array $ubah = []): array
    {
        return array_merge([
            'code' => 'SUP-901',
            'company_name' => 'PT Sehat Sentosa',
            'contact_name' => 'Budi',
            'phone' => '081234567890',
            'email' => 'budi@sehat.test',
            'city' => 'Purwokerto',
            'status' => 'active',
        ], $ubah);
    }

    private function supplier(string $code = 'SUP-001'): Supplier
    {
        return Supplier::create([
            'code' => $code,
            'company_name' => 'PT Uji '.$code,
            'contact_name' => 'Andi',
            'phone' => '0',
            'email' => strtolower($code).'@uji.test',
            'city' => 'Purwokerto',
        ]);
    }

    public function test_admin_bisa_melihat_daftar_supplier(): void
    {
        $this->supplier();
        Sanctum::actingAs($this->user('admin'));

        $this->getJson('/api/v1/suppliers')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'SUP-001');
    }

    public function test_admin_bisa_menambah_supplier_201(): void
    {
        Sanctum::actingAs($this->user('admin'));

        $this->postJson('/api/v1/suppliers', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.code', 'SUP-901');

        $this->assertDatabaseHas('suppliers', [
            'code' => 'SUP-901',
            'city' => 'Purwokerto',
        ]);
    }

    public function test_tambah_supplier_data_kosong_422(): void
    {
        Sanctum::actingAs($this->user('admin'));

        $this->postJson('/api/v1/suppliers', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'code',
                'company_name',
                'contact_name',
                'phone',
                'email',
                'city',
                'status',
            ]);
    }

    public function test_tambah_supplier_kode_kembar_422(): void
    {
        $this->supplier('SUP-901');
        Sanctum::actingAs($this->user('admin'));

        $this->postJson('/api/v1/suppliers', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_admin_bisa_mengubah_supplier(): void
    {
        $supplier = $this->supplier();
        Sanctum::actingAs($this->user('admin'));

        $this->putJson('/api/v1/suppliers/'.$supplier->id, $this->payload([
            'code' => 'SUP-001',
            'city' => 'Cilacap',
        ]))
            ->assertOk()
            ->assertJsonPath('data.city', 'Cilacap');

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'city' => 'Cilacap',
        ]);
    }

    public function test_hapus_supplier_tanpa_po(): void
    {
        $supplier = $this->supplier();
        Sanctum::actingAs($this->user('admin'));

        $this->deleteJson('/api/v1/suppliers/'.$supplier->id)->assertOk();

        $this->assertDatabaseMissing('suppliers', [
            'id' => $supplier->id,
        ]);
    }

    public function test_hapus_supplier_yang_punya_po_hanya_dinonaktifkan(): void
    {
        $admin = $this->user('admin');
        $supplier = $this->supplier();

        PurchaseOrder::create([
            'po_number' => 'PO-UJI',
            'supplier_id' => $supplier->id,
            'created_by' => $admin->id,
            'ordered_at' => today(),
            'status' => 'shipping',
            'total' => 1000,
        ]);

        Sanctum::actingAs($admin);

        $this->deleteJson('/api/v1/suppliers/'.$supplier->id)->assertOk();

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'status' => 'inactive',
        ]);
    }

    public function test_apoteker_tidak_punya_akses_supplier_403(): void
    {
        Sanctum::actingAs($this->user('apoteker'));

        $this->getJson('/api/v1/suppliers')->assertForbidden();

        $this->postJson('/api/v1/suppliers', $this->payload())->assertForbidden();
    }
}
