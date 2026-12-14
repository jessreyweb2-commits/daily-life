<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dp_pomodoro_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('dp_users')->cascadeOnDelete();
            $table->string('label');
            $table->string('mode', 16)->default('focus');
            $table->unsignedSmallInteger('focus_minutes')->default(25);
            $table->unsignedSmallInteger('break_minutes')->default(5);
            $table->string('status', 16)->default('running');
            $table->unsignedInteger('remaining_seconds');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dp_pomodoro_sessions');
    }
};
