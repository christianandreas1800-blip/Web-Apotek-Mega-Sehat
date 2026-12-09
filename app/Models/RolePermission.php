<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    /**
     * Daftar modul yang hak aksesnya dapat diatur.
     * Kunci dipakai pada middleware module:xxx
     */
    public const MODULES = [
        'medicines' => 'Data Obat',
        'suppliers' => 'Data Supplier',
        'purchase_orders' => 'Purchase Order',
        'receipts' => 'Penerimaan Barang',
        'stock' => 'Manajemen Stok',
        'expiry' => 'Kedaluwarsa',
        'sales' => 'Transaksi Penjualan',
        'shifts' => 'Serah Terima Shift & Defecta',
        'promotions' => 'Promosi',
        'reports' => 'Laporan',
        'users' => 'Pengguna & Sistem',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'can_view' => 'boolean',
            'can_manage' => 'boolean',
        ];
    }
}