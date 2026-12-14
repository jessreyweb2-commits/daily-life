<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dp_dynamic_affirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('dp_users')->cascadeOnDelete();
            $table->string('context', 32);
            $table->string('time_of_day', 16);
            $table->string('text', 500);
            $table->string('custom_cue', 120)->nullable();
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'context']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dp_dynamic_affirmations');
    }
};
