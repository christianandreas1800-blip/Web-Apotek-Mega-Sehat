<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Medicine;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MedicineApiTest extends TestCase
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

    private function medicine(string $code, string $name): Medicine
    {
        return Medicine::create([
            'code' => $code,
            'name' => $name,
            'category_id' => Category::firstOrCreate(['name' => 'Uji'])->id,
            'form' => 'Tablet',
            'unit' => 'Strip',
            'buy_price' => 1000,
            'sell_price' => 1500,
            'min_stock' => 5,
        ]);
    }

    public function test_daftar_obat_tanpa_token_ditolak_401(): void
    {
        $this->getJson('/api/v1/medicines')->assertUnauthorized();
    }

    public function test_daftar_obat_dengan_token(): void
    {
        $this->medicine('OBT-001', 'Paracetamol');
        Sanctum::actingAs($this->user('admin'));

        $this->getJson('/api/v1/medicines')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'OBT-001')
            ->assertJsonPath('data.0.stock', 0);
    }

    public function test_pencarian_obat_dengan_q(): void
    {
        $this->medicine('OBT-001', 'Paracetamol');
        $this->medicine('OBT-002', 'Amoxicillin');
        Sanctum::actingAs($this->user('admin'));

        $this->getJson('/api/v1/medicines?q=Amox')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Amoxicillin');
    }

    public function test_detail_obat(): void
    {
        $medicine = $this->medicine('OBT-001', 'Paracetamol');
        Sanctum::actingAs($this->user('admin'));

        $this->getJson('/api/v1/medicines/'.$medicine->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Paracetamol');
    }

    public function test_detail_obat_tidak_ada_404(): void
    {
        Sanctum::actingAs($this->user('admin'));

        $this->getJson('/api/v1/medicines/999')->assertNotFound();
    }

    public function test_ttk_boleh_melihat_obat(): void
    {
        Sanctum::actingAs($this->user('ttk'));

        $this->getJson('/api/v1/medicines')->assertOk();
    }
}
