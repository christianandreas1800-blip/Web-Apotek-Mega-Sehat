<?php

namespace Tests\Feature;

use App\Models\RolePermission;
use App\Models\User;
use App\Services\ShiftService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserManagementTest extends TestCase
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

    public function test_admin_menambah_mengubah_dan_menghapus_pengguna(): void
    {
        $this->actingAs($this->user('admin', 'admin'));

        $this->post('/pengguna', [
            'name' => 'Staf Baru', 'username' => 'stafbaru', 'email' => 'staf@uji.test',
            'role' => 'apoteker', 'status' => 'active', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('users.index'));
        $staf = User::where('username', 'stafbaru')->firstOrFail();
        $this->assertSame('apoteker', $staf->role);

        $this->put(route('users.update', $staf), [
            'name' => 'Staf Diubah', 'username' => 'stafbaru', 'email' => 'staf@uji.test', 'role' => 'ttk', 'status' => 'active',
        ])->assertRedirect(route('users.index'));
        $this->assertSame('Staf Diubah', $staf->fresh()->name);
        $this->assertSame('ttk', $staf->fresh()->role);

        $this->get('/pengguna')->assertOk()->assertSee('Staf Diubah');

        $this->delete(route('users.destroy', $staf))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $staf->id]);
    }

    public function test_validasi_pengguna_menolak_data_salah(): void
    {
        $this->user('ttk', 'dedi');

        $this->actingAs($this->user('admin', 'admin'))->post('/pengguna', [
            'name' => '', 'username' => 'dedi', 'email' => 'bukan-email', 'role' => 'superuser', 'status' => 'active', 'password' => '123',
        ])->assertSessionHasErrors(['name', 'username', 'email', 'role', 'password']);
    }

    public function test_ttk_tidak_boleh_membuka_manajemen_pengguna(): void
    {
        $this->actingAs($this->user('ttk', 'dedi'))->get('/pengguna')->assertForbidden();
        $this->post('/pengguna', [])->assertForbidden();
    }

    public function test_pengguna_yang_punya_riwayat_dinonaktifkan_bukan_dihapus(): void
    {
        $dedi = $this->user('ttk', 'dedi');
        app(ShiftService::class)->open($dedi);

        $this->actingAs($this->user('admin', 'admin'))->delete(route('users.destroy', $dedi))->assertSessionHas('info');

        $this->assertDatabaseHas('users', ['id' => $dedi->id, 'status' => 'inactive']);
    }

    public function test_admin_tidak_dapat_menghapus_menonaktifkan_atau_mengubah_peran_sendiri(): void
    {
        $admin = $this->user('admin', 'admin');
        $this->actingAs($admin);

        $this->delete(route('users.destroy', $admin))->assertSessionHas('error');
        $this->post(route('users.toggle', $admin))->assertSessionHas('error');
        $this->put(route('users.update', $admin), [
            'name' => 'admin', 'username' => 'admin', 'email' => 'admin@uji.test', 'role' => 'apoteker', 'status' => 'active',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin', 'status' => 'active']);
    }

    public function test_admin_menyetujui_akun_pending_dan_akun_itu_dapat_login(): void
    {
        $pending = $this->user('ttk', 'rina', 'pending');

        $this->post('/login', ['login' => 'rina', 'password' => 'password123'])->assertSessionHasErrors('login');

        $this->actingAs($this->user('admin', 'admin'))->post(route('users.approve', $pending))->assertRedirect();
        $this->assertSame('active', $pending->fresh()->status);

        auth()->logout();
        $this->post('/login', ['login' => 'rina', 'password' => 'password123'])->assertRedirect(route('dashboard'));
    }

    public function test_perubahan_hak_akses_berlaku_untuk_seluruh_peran(): void
    {
        $ttk = $this->user('ttk', 'dedi');
        Route::middleware(['web', 'auth', 'module:suppliers'])->get('/__uji-suppliers', fn () => 'ok');

        $this->actingAs($ttk)->get('/__uji-suppliers')->assertForbidden();

        $this->actingAs($this->user('admin', 'admin'))->put(route('users.permissions.update', $ttk), [
            'perm' => ['suppliers' => ['view' => 1]],
        ])->assertRedirect();

        $this->assertTrue(RolePermission::where(['role' => 'ttk', 'module' => 'suppliers'])->value('can_view'));
        // fresh(): pada aplikasi nyata setiap permintaan memuat pengguna baru, jadi cache hak akses lama tidak terbawa.
        $this->actingAs($ttk->fresh())->get('/__uji-suppliers')->assertOk();
    }

    public function test_api_pengguna_hanya_get_berbentuk_json_dan_tanpa_password(): void
    {
        $admin = $this->user('admin', 'admin');
        $this->user('ttk', 'dedi');
        $this->actingAs($admin);

        $this->getJson('/api/pengguna')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'username', 'email', 'role', 'role_label', 'status']]]);
        $this->getJson('/api/pengguna?role=ttk')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/pengguna/'.$admin->id)->assertOk()->assertJsonPath('data.username', 'admin')->assertJsonMissingPath('data.password');
        $this->postJson('/api/pengguna', [])->assertStatus(405);
    }

    public function test_api_pengguna_menolak_tamu_dan_non_admin_dan_data_tidak_ada(): void
    {
        $this->getJson('/api/pengguna')->assertUnauthorized();

        $this->actingAs($this->user('ttk', 'dedi'))->getJson('/api/pengguna')->assertForbidden();

        $this->actingAs($this->user('admin', 'admin'))->getJson('/api/pengguna/99999')->assertNotFound();
    }
}
