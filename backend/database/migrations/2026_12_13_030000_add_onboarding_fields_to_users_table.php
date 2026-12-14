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
        Schema::table('dp_users', function (Blueprint $table) {
            $table->string('timezone', 64)->nullable()->after('password');
            $table->timestamp('onboarding_completed_at')->nullable()->after('timezone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dp_users', function (Blueprint $table) {
            $table->dropColumn(['timezone', 'onboarding_completed_at']);
        });
    }
};
