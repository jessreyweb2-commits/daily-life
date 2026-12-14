<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dp_daily_affirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('dp_users')->cascadeOnDelete();
            $table->date('affirmation_date');
            $table->string('timezone', 64);
            $table->string('text', 500);
            $table->string('theme', 32);
            $table->timestamp('acknowledged_at')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'affirmation_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dp_daily_affirmations');
    }
};
