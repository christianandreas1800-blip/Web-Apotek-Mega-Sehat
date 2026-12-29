<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function user(string $role = 'admin', string $status = 'active'): User
    {
        return User::create([
            'name' => 'Uji '.$role,
            'username' => 'uji_'.$role.'_'.$status,
            'email' => $role.$status.'@uji.test',
            'password' => 'password123',
            'role' => $role,
            'status' => $status,
        ]);
    }

    public function test_login_berhasil_mengembalikan_token(): void
    {
        $user = $this->user();

        $this->postJson('/api/v1/auth/login', [
            'login' => $user->username,
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.username', $user->username)
            ->assertJsonStructure(['access_token']);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_bisa_memakai_email(): void
    {
        $user = $this->user();

        $this->postJson('/api/v1/auth/login', [
            'login' => $user->email,
            'password' => 'password123',
        ])->assertOk();
    }

    public function test_login_password_salah_ditolak_422(): void
    {
        $user = $this->user();

        $this->postJson('/api/v1/auth/login', [
            'login' => $user->username,
            'password' => 'salahsalah',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('login');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_field_kosong_ditolak_422(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['login', 'password']);
    }

    public function test_akun_nonaktif_tidak_dapat_token_403(): void
    {
        $user = $this->user('ttk', 'inactive');

        $this->postJson('/api/v1/auth/login', [
            'login' => $user->username,
            'password' => 'password123',
        ])->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_me_tanpa_token_ditolak_401(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_me_dengan_token_mengembalikan_user(): void
    {
        $user = $this->user();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.username', $user->username);
    }

    public function test_logout_menghapus_token(): void
    {
        $user = $this->user();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
