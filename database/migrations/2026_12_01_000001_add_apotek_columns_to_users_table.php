<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->enum('role', ['admin', 'apoteker', 'ttk'])->default('ttk');
            $table->enum('status', ['pending', 'active', 'inactive'])->default('pending');
            $table->timestamp('last_login_at')->nullable();

            // Data mitra apotek dari halaman Registrasi Mitra Apotek (Figma 1.6).
            $table->string('pharmacy_name', 150)->nullable();
            $table->string('sia_number', 60)->nullable();
            $table->string('city', 80)->nullable();
            $table->text('address')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'phone',
                'role',
                'status',
                'last_login_at',
                'pharmacy_name',
                'sia_number',
                'city',
                'address'
            ]);
        });
    }
};