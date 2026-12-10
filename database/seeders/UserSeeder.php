<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['Christian Andreas', 'admin', 'admin@megasehat.co.id', 'admin', 'active'],
            ['Alexa Natasya', 'alexa', 'alexaa@megasehat.co.id', 'apoteker', 'active'],
            ['Dedi Hartono', 'dedi', 'dedi@megasehat.co.id', 'ttk', 'active'],
            ['Sari Wulandari', 'sari', 'sari@megasehat.co.id', 'ttk', 'active'],
            ['Rina Marlina', 'rina', 'rina@megasehat.co.id', 'ttk', 'pending'],
        ];

        foreach ($users as [$name, $username, $email, $role, $status]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'username' => $username,
                'password' => 'password123',
                'role' => $role,
                'status' => $status,
            ]);
        }
    }
}