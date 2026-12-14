<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dp_mood_reflections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('dp_users')->cascadeOnDelete();
            $table->string('mood', 24);
            $table->string('time_of_day', 16);
            $table->text('question');
            $table->text('answer')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'mood', 'time_of_day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dp_mood_reflections');
    }
};
