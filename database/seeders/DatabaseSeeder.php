<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            PermissionSeeder::class,
            DemoDataSeeder::class
        ]);

        // Seeder milik anggota lain. Dipanggil hanya jika file-nya sudah ada setelah merge.
        foreach (['SampleSalesSeeder', 'SamplePromotionSeeder'] as $name) {
            if (class_exists('Database\\Seeders\\'.$name)) {
                $this->call('Database\\Seeders\\'.$name);
            }
        }
    }
}