<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasIndex('shipments', 'idx_shipments_company_pickup_status')) {
                $table->index(['company_id', 'pickup_date', 'status'], 'idx_shipments_company_pickup_status');
            }
            if (! Schema::hasIndex('shipments', 'idx_shipments_driver_pickup')) {
                $table->index(['driver_id', 'pickup_date'], 'idx_shipments_driver_pickup');
            }
            if (! Schema::hasIndex('shipments', 'idx_shipments_truck_pickup')) {
                $table->index(['truck_id', 'pickup_date'], 'idx_shipments_truck_pickup');
            }
            if (! Schema::hasIndex('shipments', 'idx_shipments_areas')) {
                $table->index(['from_area', 'to_area'], 'idx_shipments_areas');
            }
            if (! Schema::hasIndex('shipments', 'idx_shipments_awb')) {
                $table->index('awb', 'idx_shipments_awb');
            }
            // Drop redundant single-column company_id index now covered by leftmost prefix of idx_shipments_company_pickup_status
            if (Schema::hasIndex('shipments', 'idx_shipments_company_id')) {
                $table->dropIndex('idx_shipments_company_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasIndex('shipments', 'idx_shipments_company_id')) {
                $table->index('company_id', 'idx_shipments_company_id');
            }
            foreach ([
                'idx_shipments_company_pickup_status',
                'idx_shipments_driver_pickup',
                'idx_shipments_truck_pickup',
                'idx_shipments_areas',
                'idx_shipments_awb',
            ] as $idx) {
                if (Schema::hasIndex('shipments', $idx)) {
                    $table->dropIndex($idx);
                }
            }
        });
    }
};
