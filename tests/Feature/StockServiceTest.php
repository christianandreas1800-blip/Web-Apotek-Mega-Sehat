<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Medicine;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private function medicine(int $min = 10): Medicine
    {
        $category = Category::firstOrCreate(['name' => 'Uji']);

        return Medicine::create([
            'code' => 'OBT-'.uniqid(), 'name' => 'Obat Uji', 'category_id' => $category->id,
            'form' => 'Tablet', 'unit' => 'Strip', 'buy_price' => 1000, 'sell_price' => 1500, 'min_stock' => $min,
        ]);
    }

    public function test_fefo_memakai_batch_yang_paling_cepat_kedaluwarsa(): void
    {
        $stock = app(StockService::class);
        $m = $this->medicine();
        $lama = $stock->addBatch($m, 'A', today()->addDays(30)->toDateString(), 10, 'uji');
        $cepat = $stock->addBatch($m, 'B', today()->addDays(10)->toDateString(), 5, 'uji');

        $stock->deductFefo($m, 8, 'uji');

        $this->assertSame(0, $cepat->fresh()->stock);
        $this->assertSame(7, $lama->fresh()->stock);
        $this->assertSame(7, $stock->total($m));
        $this->assertDatabaseCount('stock_movements', 4);
    }

    public function test_batch_kedaluwarsa_tidak_ikut_dijual(): void
    {
        $stock = app(StockService::class);
        $m = $this->medicine();
        $stock->addBatch($m, 'LAMA', today()->subDays(5)->toDateString(), 10, 'uji');
        $stock->addBatch($m, 'BARU', today()->addDays(30)->toDateString(), 5, 'uji');

        $this->expectException(RuntimeException::class);
        $stock->deductFefo($m, 6, 'uji');
    }

    public function test_defecta_memuat_obat_di_bawah_stok_minimum(): void
    {
        $stock = app(StockService::class);
        $menipis = $this->medicine(10);
        $aman = $this->medicine(10);
        $stock->addBatch($menipis, 'X', today()->addYear()->toDateString(), 4, 'uji');
        $stock->addBatch($aman, 'Y', today()->addYear()->toDateString(), 50, 'uji');

        $defecta = $stock->defecta();

        $this->assertCount(1, $defecta);
        $this->assertSame('Menipis', $defecta->first()->defecta_status);
        $this->assertSame(16, $defecta->first()->suggested);
    }
}
