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
        Schema::table('sync_cases', function (Blueprint $table) {
            $table->foreignId('proposed_car_id')->nullable()->after('conflicting_booking_id')->constrained('cars')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sync_cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proposed_car_id');
        });
    }
};
