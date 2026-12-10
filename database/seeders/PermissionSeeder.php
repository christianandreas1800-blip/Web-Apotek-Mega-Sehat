<?php

namespace Database\Seeders;

use App\Models\RolePermission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /** v = hanya lihat, m = lihat dan kelola. Admin selalu penuh. */
    private const MATRIX = [
        'admin' => [],
        'apoteker' => [
            'medicines' => 'v',
            'stock' => 'm',
            'expiry' => 'm',
            'sales' => 'm',
            'shifts' => 'm',
            'promotions' => 'm',
            'reports' => 'v',
        ],
        'ttk' => [
            'medicines' => 'v',
            'stock' => 'v',
            'expiry' => 'v',
            'sales' => 'm',
            'shifts' => 'm',
        ],
    ];

    public function run(): void
    {
        foreach (self::MATRIX as $role => $rules) {
            foreach (array_keys(RolePermission::MODULES) as $module) {
                $level = $role === 'admin' ? 'm' : ($rules[$module] ?? null);

                RolePermission::updateOrCreate(
                    ['role' => $role, 'module' => $module],
                    [
                        'can_view' => $level !== null,
                        'can_manage' => $level === 'm',
                    ],
                );
            }
        }
    }
}