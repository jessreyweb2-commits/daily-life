<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dp_income_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('dp_users')->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 32)->default('salary');
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('frequency', 24)->default('monthly');
            $table->boolean('is_active')->default(true);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('payer_name')->nullable();
            $table->string('payment_method', 64)->nullable();
            $table->unsignedTinyInteger('pay_day')->nullable();
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dp_income_sources');
    }
};
