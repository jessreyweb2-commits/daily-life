<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->date('scheduled_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 16)->default('scheduled');
            $table->timestamps();

            $table->index(['user_id', 'scheduled_date', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_events');
    }
};
