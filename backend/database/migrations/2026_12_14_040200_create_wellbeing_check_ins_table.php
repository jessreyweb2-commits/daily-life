<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dp_wellbeing_check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('dp_users')->cascadeOnDelete();
            $table->string('title');
            $table->string('check_in_time', 5);
            $table->json('days_of_week')->nullable();
            $table->text('prompt_note')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamp('last_checked_in_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'enabled', 'check_in_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dp_wellbeing_check_ins');
    }
};
