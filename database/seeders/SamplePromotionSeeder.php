<?php
 
namespace Database\Seeders;
 
use App\Models\Medicine;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Database\Seeder;
 
class SamplePromotionSeeder extends Seeder
{
    public function run(): void
    {
        if (Promotion::exists()) {
            return;
        }
 
        $apoteker = User::where('role', 'apoteker')->first();
        $admin = User::where('role', 'admin')->first();
 
        // [kode obat, persen, status, mulai (hari relatif), selesai, alasan, penyetuju, catatan]
        $rows = [
            ['OBT-004', 10, 'active', -3, 11, 'Promo rutin akhir bulan', $apoteker, null],
            ['OBT-005', 10, 'finished', -40, -26, 'Stok berlebih pada bulan lalu', $admin, null],
            ['OBT-006', 30, 'rejected', null, null, 'Batch kedaluwarsa dalam 0 hari', $admin, 'Batch sudah kedaluwarsa, tidak boleh dijual'],
        ];
 
        foreach ($rows as [$code, $percent, $status, $start, $end, $reason, $approver, $note]) {
            $medicine = Medicine::where('code', $code)->firstOrFail();
            Promotion::create([
                'medicine_id' => $medicine->id, 'name' => "Diskon {$percent}% {$medicine->name}", 'type' => 'discount',
                'discount_percent' => $percent, 'reason' => $reason, 'estimated_impact' => '+25% penjualan', 'status' => $status,
                'start_date' => $start === null ? null : today()->addDays($start),
                'end_date' => $end === null ? null : today()->addDays($end),
                'submitted_by' => $apoteker?->id, 'submitted_at' => now()->subDays(abs((int) $start) + 1),
                'approved_by' => $approver?->id, 'approved_at' => $approver ? now()->subDays(abs((int) $start)) : null, 'note' => $note,
            ]);
        }
    }
}
