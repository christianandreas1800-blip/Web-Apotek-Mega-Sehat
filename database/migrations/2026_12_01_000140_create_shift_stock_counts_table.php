<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shift_stock_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $table->integer('opening_qty');
            $table->integer('in_qty')->default(0);
            $table->integer('sold_qty')->default(0);
            $table->integer('other_out_qty')->default(0);
            $table->integer('system_qty')->default(0);
            $table->integer('physical_qty')->nullable();
            $table->integer('diff_qty')->default(0);
            $table->timestamps();

            $table->unique(['shift_id', 'medicine_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_stock_counts');
    }
};