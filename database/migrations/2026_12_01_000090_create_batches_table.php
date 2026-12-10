<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->string('batch_number', 40);
            $table->date('received_at');
            $table->date('expiry_date');
            $table->unsignedInteger('stock')->default(0);
            $table->enum('status', ['available', 'quarantine'])->default('available');
            $table->foreignId('goods_receipt_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['medicine_id', 'batch_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};