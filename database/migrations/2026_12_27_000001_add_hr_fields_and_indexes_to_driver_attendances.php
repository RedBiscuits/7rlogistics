<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_attendances', function (Blueprint $table) {
            $table->string('source', 32)->default('mobile')->after('shift_number');
            $table->boolean('is_flagged_long_shift')->default(false)->after('source');
            $table->foreignId('recorded_by')
                ->nullable()
                ->after('is_flagged_long_shift')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('notes')->nullable()->after('recorded_by');

            $table->index(['driver_id', 'check_in_at'], 'idx_att_driver_checkin');
            $table->index('check_out_at', 'idx_att_checkout');
        });
    }

    public function down(): void
    {
        Schema::table('driver_attendances', function (Blueprint $table) {
            $table->dropIndex('idx_att_driver_checkin');
            $table->dropIndex('idx_att_checkout');
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropColumn(['source', 'is_flagged_long_shift', 'notes']);
        });
    }
};
