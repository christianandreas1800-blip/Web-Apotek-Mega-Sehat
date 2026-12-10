<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\GoodsReceipt;
use App\Models\Medicine;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        foreach (['Analgesik', 'Suplemen', 'Antibiotik', 'Lambung', 'Batuk & Flu'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }

        // kode, nama, kategori, golongan, sediaan, satuan, harga beli, harga jual, stok minimum
        $medicines = [
            ['OBT-001', 'Paracetamol 500 mg', 'Analgesik', 'Bebas', 'Tablet', 'Strip', 1500, 2000, 50],
            ['OBT-002', 'Vitamin C 500 mg', 'Suplemen', 'Bebas', 'Tablet', 'Botol', 2000, 3500, 30],
            ['OBT-003', 'Amoxicillin 500 mg', 'Antibiotik', 'Keras', 'Kapsul', 'Strip', 5000, 7500, 40],
            ['OBT-004', 'Ibuprofen 400 mg', 'Analgesik', 'Keras', 'Tablet', 'Strip', 3000, 4500, 40],
            ['OBT-005', 'Antasida DOEN', 'Lambung', 'Bebas', 'Tablet kunyah', 'Strip', 1200, 2000, 60],
            ['OBT-006', 'Sirup Batuk Anak', 'Batuk & Flu', 'Bebas Terbatas', 'Sirup', 'Botol', 9000, 13000, 20],
        ];

        foreach ($medicines as [$code, $name, $cat, $class, $form, $unit, $buy, $sell, $min]) {
            Medicine::updateOrCreate(['code' => $code], [
                'name' => $name,
                'category_id' => Category::where('name', $cat)->value('id'),
                'class' => $class,
                'form' => $form,
                'unit' => $unit,
                'buy_price' => $buy,
                'sell_price' => $sell,
                'min_stock' => $min,
            ]);
        }

        $suppliers = [
            ['SUP-001', 'PT. Kimia Farma', 'Budi Santoso', '0281-555-0101', 'sales@kimiafarma.co.id', 'Purwokerto'],
            ['SUP-002', 'PT. Kalbe Farma', 'Rina Marlina', '021-555-0202', 'order@kalbe.co.id', 'Jakarta'],
            ['SUP-003', 'PT. Sanbe Farma', 'Dedi Hartono', '022-555-0303', 'cs@sanbe.co.id', 'Bandung'],
            ['SUP-004', 'PT. Dexa Medica', 'Sari Wulandari', '0711-555-0404', 'info@dexa.co.id', 'Palembang'],
            ['SUP-005', 'PT. Enseval Putera', 'Agus Prasetyo', '021-555-0505', 'sales@enseval.co.id', 'Jakarta'],
        ];

        foreach ($suppliers as [$code, $company, $contact, $phone, $email, $city]) {
            Supplier::updateOrCreate(['code' => $code], [
                'company_name' => $company,
                'contact_name' => $contact,
                'phone' => $phone,
                'email' => $email,
                'city' => $city,
                'payment_term' => '30 hari',
                'delivery_estimate' => '3 hari kerja',
            ]);
        }

        // PO-00123: sudah diterima, menjadi asal batch P001, V001, dan A001.
        $po1 = $this->makePo(
            $admin,
            'PO-00123',
            'SUP-001',
            'received',
            -60,
            [['OBT-001', 15], ['OBT-002', 58], ['OBT-003', 27]]
        );

        $receipt = GoodsReceipt::create([
            'purchase_order_id' => $po1->id,
            'received_by' => $admin->id,
            'received_at' => now()->subDays(55),
        ]);

        // Tanggal kedaluwarsa dibuat relatif terhadap hari ini supaya halaman Kedaluwarsa selalu ada contohnya.
        $batches = [
            ['OBT-001', 'P001', 10, 15, $receipt->id],
            ['OBT-001', 'P002', 700, 170, null],
            ['OBT-002', 'V001', 15, 58, $receipt->id],
            ['OBT-003', 'A001', 14, 27, $receipt->id],
            ['OBT-004', 'I002', 600, 44, null],
            ['OBT-005', 'T001', 400, 50, null],
            ['OBT-006', 'S-OLD', -67, 12, null],
        ];

        foreach ($batches as [$code, $batchNo, $days, $qty, $receiptId]) {
            $stock->addBatch(
                Medicine::where('code', $code)->first(),
                $batchNo,
                today()->addDays($days)->toDateString(),
                $qty,
                'Stok awal',
                $receiptId,
                'opening'
            );
        }

        // PO-00125: sedang dikirim. Dipakai untuk latihan Penerimaan Barang pada F2.
        $this->makePo(
            $admin,
            'PO-00125',
            'SUP-003',
            'shipping',
            -5,
            [['OBT-001', 100], ['OBT-002', 50], ['OBT-003', 30]],
            3
        );
    }

    private function makePo(
        User $admin,
        string $number,
        string $supplierCode,
        string $status,
        int $orderedDays,
        array $items,
        int $etaDays = -50
    ): PurchaseOrder {
        $po = PurchaseOrder::firstOrCreate(['po_number' => $number], [
            'supplier_id' => Supplier::where('code', $supplierCode)->value('id'),
            'created_by' => $admin->id,
            'ordered_at' => today()->addDays($orderedDays),
            'eta_date' => today()->addDays($etaDays),
            'status' => $status,
        ]);

        if ($po->wasRecentlyCreated) {
            $total = 0;

            foreach ($items as [$code, $qty]) {
                $medicine = Medicine::where('code', $code)->first();
                $subtotal = $qty * $medicine->buy_price;

                $po->items()->create([
                    'medicine_id' => $medicine->id,
                    'quantity' => $qty,
                    'unit_price' => $medicine->buy_price,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;
            }

            $po->update(['total' => $total]);

            foreach (['draft', 'ordered', $status] as $s) {
                $po->logs()->create([
                    'status' => $s,
                    'user_id' => $admin->id,
                ]);
            }
        }

        return $po;
    }
}