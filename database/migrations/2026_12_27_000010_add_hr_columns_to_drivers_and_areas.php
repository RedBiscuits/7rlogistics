<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->decimal('salary', 12, 2)->default(0)->after('lang');
            $table->date('employment_start_date')->nullable()->after('salary');
            $table->date('employment_end_date')->nullable()->after('employment_start_date');
            $table->decimal('max_loan_limit', 12, 2)->default(0)->after('employment_end_date');
            $table->unsignedSmallInteger('annual_pto_allowance')->default(21)->after('max_loan_limit');
            $table->integer('comp_off_balance')->default(0)->after('annual_pto_allowance');
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->decimal('driver_allowance', 10, 2)->default(0)->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn([
                'salary',
                'employment_start_date',
                'employment_end_date',
                'max_loan_limit',
                'annual_pto_allowance',
                'comp_off_balance',
            ]);
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('driver_allowance');
        });
    }
};
