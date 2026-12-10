<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Medicine;
use App\Models\User;
use App\Services\ShiftService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftServiceTest extends TestCase
{
    use RefreshDatabase;

    private function ttk(string $name): User
    {
        return User::create(['name' => $name, 'username' => $name, 'email' => $name.'@uji.test', 'password' => 'password123', 'role' => 'ttk', 'status' => 'active']);
    }

    private function medicineWithStock(int $qty): Medicine
    {
        $m = Medicine::create([
            'code' => 'OBT-777', 'name' => 'Obat Uji', 'category_id' => Category::create(['name' => 'Uji'])->id,
            'form' => 'Tablet', 'unit' => 'Strip', 'buy_price' => 1000, 'sell_price' => 1500, 'min_stock' => 5,
        ]);
        // Stok awal dibuat satu jam lalu agar tidak masuk hitungan shift.
        $this->travelTo(now()->subHour());
        app(StockService::class)->addBatch($m, 'B1', today()->addYear()->toDateString(), $qty, 'uji');
        $this->travelBack();

        return $m;
    }

    public function test_rekap_menghitung_awal_masuk_terjual_dan_stok_sistem(): void
    {
        $m = $this->medicineWithStock(20);
        $shifts = app(ShiftService::class);
        $stock = app(StockService::class);

        $shift = $shifts->open($this->ttk('dedi'));
        $stock->addBatch($m, 'B1', today()->addYear()->toDateString(), 10, 'Penerimaan uji', null, 'receipt');
        $stock->deductFefo($m, 7, 'Penjualan uji', 'sale');

        $row = $shifts->rows($shift)->first();

        $this->assertSame(20, $row->opening_qty);
        $this->assertSame(10, $row->in_qty);
        $this->assertSame(7, $row->sold_qty);
        $this->assertSame(23, $row->system_qty);
    }

    public function test_tutup_shift_menyimpan_selisih_stok_fisik(): void
    {
        $m = $this->medicineWithStock(20);
        $shifts = app(ShiftService::class);
        $shift = $shifts->open($this->ttk('dedi'));

        $shifts->close($shift, [$m->id => 18], 'Dua strip rusak');

        $row = $shift->counts()->first();
        $this->assertSame('closed', $shift->fresh()->status);
        $this->assertSame(18, $row->physical_qty);
        $this->assertSame(-2, $row->diff_qty);
    }

    public function test_shift_berikutnya_menunjuk_shift_sebelumnya(): void
    {
        $this->medicineWithStock(20);
        $shifts = app(ShiftService::class);

        $pertama = $shifts->open($this->ttk('dedi'));
        $shifts->close($pertama, []);
        $kedua = $shifts->open($this->ttk('sari'));

        $this->assertSame($pertama->id, $kedua->previous_shift_id);
        $this->assertSame(20, $kedua->counts()->first()->opening_qty);
    }
}
