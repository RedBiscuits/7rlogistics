<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->decimal('start_odometer', 12, 2)->nullable()->after('to_location');
            $table->decimal('end_odometer', 12, 2)->nullable()->after('start_odometer');
            $table->decimal('total_km', 12, 2)->nullable()->after('end_odometer');
            $table->timestamp('trip_started_at')->nullable()->after('total_km');
            $table->timestamp('trip_ended_at')->nullable()->after('trip_started_at');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'start_odometer',
                'end_odometer',
                'total_km',
                'trip_started_at',
                'trip_ended_at',
            ]);
        });
    }
};
