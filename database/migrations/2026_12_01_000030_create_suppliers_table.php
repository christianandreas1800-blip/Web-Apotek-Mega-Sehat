<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration {
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('company_name');
            $table->string('contact_name');
            $table->string('phone', 30);
            $table->string('email');
            $table->string('city', 80);
            $table->text('address')->nullable();
            $table->string('payment_term', 40)->nullable();
            $table->string('delivery_estimate', 40)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};