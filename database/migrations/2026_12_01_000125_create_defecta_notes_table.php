<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration {
    public function up(): void
    {
        Schema::create('defecta_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 150);
            $table->unsignedInteger('qty');
            $table->string('note')->nullable();
            $table->enum('status', ['pending', 'noted'])->default('pending');
            $table->timestamp('noted_at')->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('defecta_notes');
    }
};