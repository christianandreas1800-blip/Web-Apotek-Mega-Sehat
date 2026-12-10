<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Medicine;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'ttk', string $status = 'active'): User
    {
        return User::create([
            'name' => 'Uji '.$role, 'username' => 'uji_'.$role.'_'.$status, 'email' => $role.$status.'@uji.test',
            'password' => 'password123', 'role' => $role, 'status' => $status,
        ]);
    }

    public function test_halaman_login_tampil(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke Dashboard');
    }

    public function test_login_gagal_jika_password_salah(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['login' => $user->username, 'password' => 'salahsalah'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_password_kurang_dari_8_karakter_ditolak(): void
    {
        $this->post('/login', ['login' => 'siapa', 'password' => '123'])->assertSessionHasErrors('password');
    }

    public function test_akun_pending_tidak_bisa_login(): void
    {
        $user = $this->makeUser('ttk', 'pending');

        $this->post('/login', ['login' => $user->email, 'password' => 'password123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_ttk_aktif_bisa_login_dan_shift_terbuka(): void
    {
        $category = Category::create(['name' => 'Uji']);
        Medicine::create([
            'code' => 'OBT-900', 'name' => 'Obat Uji', 'category_id' => $category->id, 'form' => 'Tablet',
            'unit' => 'Strip', 'buy_price' => 1000, 'sell_price' => 1500, 'min_stock' => 5,
        ]);
        $user = $this->makeUser();

        $this->post('/login', ['login' => $user->email, 'password' => 'password123'])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('shifts', ['user_id' => $user->id, 'status' => 'open']);
        $this->assertDatabaseCount('shift_stock_counts', 1);
    }

    public function test_admin_tidak_membuka_shift(): void
    {
        $admin = $this->makeUser('admin');

        $this->post('/login', ['login' => $admin->email, 'password' => 'password123']);

        $this->assertDatabaseCount('shifts', 0);
    }

    public function test_registrasi_membuat_akun_berstatus_pending(): void
    {
        $this->post('/daftar', [
            'pharmacy_name' => 'Apotek Sehat Sentosa', 'sia_number' => 'SIA-123/2026', 'name' => 'Calon Mitra',
            'phone' => '081234567890', 'email' => 'calon@uji.test', 'city' => 'Purwokerto', 'address' => 'Jl. Sudirman 12',
            'password' => 'password123', 'password_confirmation' => 'password123', 'agree' => 1,
        ])->assertRedirect(route('register.done'));

        $this->assertDatabaseHas('users', ['username' => 'calon', 'pharmacy_name' => 'Apotek Sehat Sentosa', 'status' => 'pending', 'role' => 'ttk']);
        $this->get(route('register.done'))->assertSee('Apotek Sehat Sentosa');
    }

    public function test_ttk_tidak_bisa_membuka_modul_pengguna_tetapi_admin_bisa(): void
    {
        $this->seed(PermissionSeeder::class);
        Route::middleware(['web', 'auth', 'module:users'])->get('/__uji-users', fn () => 'ok');

        $this->actingAs($this->makeUser('ttk'))->get('/__uji-users')->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->get('/__uji-users')->assertOk();
    }
}
