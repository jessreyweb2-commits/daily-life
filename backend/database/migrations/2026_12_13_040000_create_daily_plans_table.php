<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dp_daily_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('dp_users')->cascadeOnDelete();
            $table->date('plan_date');
            $table->string('timezone', 64);
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['user_id', 'plan_date']);
        });

        Schema::create('dp_daily_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_plan_id')->constrained('dp_daily_plans')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category', 32);
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedTinyInteger('position');
            $table->timestamps();

            $table->index(['daily_plan_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dp_daily_plan_items');
        Schema::dropIfExists('dp_daily_plans');
    }
};
