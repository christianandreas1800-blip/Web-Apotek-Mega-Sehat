<?php

namespace Tests\Feature;

use Database\Seeders\PermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentTest extends TestCase
{
    use RefreshDatabase;

    // 1. Alamat /up dipakai untuk cek apakah aplikasi hidup
    public function test_health_check_up_berjalan(): void
    {
        $this->get('/up')->assertOk();
    }

    // 2. Halaman login bisa dibuka
    public function test_halaman_login_tampil(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke Dashboard');
    }

    // 3. Pengunjung yang belum login diarahkan ke halaman login
    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    // 4. Akun admin dari seeder bisa login
    public function test_admin_dari_seeder_bisa_login(): void
    {
        $this->seed([UserSeeder::class, PermissionSeeder::class]);

        $this->post('/login', [
            'login' => 'admin',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
    }

    // 5. Di belakang proxy HTTPS (Vercel), link CSS harus https
    public function test_css_memakai_https_di_belakang_proxy(): void
    {
        $this->get('/login', ['X-Forwarded-Proto' => 'https'])
            ->assertSee('css/app-apotek.css', false)
            ->assertDontSee('href="http://', false);
    }
}