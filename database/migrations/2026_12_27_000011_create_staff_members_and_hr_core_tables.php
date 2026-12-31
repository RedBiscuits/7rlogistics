<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('code')->nullable()->unique();
            $table->string('department')->nullable();
            $table->string('job_title')->nullable();
            $table->string('contract_type', 64)->default('Full-Time');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->decimal('salary', 12, 2)->default(0);
            $table->date('employment_start_date')->nullable();
            $table->date('employment_end_date')->nullable();
            $table->decimal('max_loan_limit', 12, 2)->default(0);
            $table->unsignedSmallInteger('annual_leave_allowance')->default(21);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'department'], 'idx_staff_active_dept');
        });

        Schema::create('hr_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('value');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('hr_settings')->insert([
            ['key' => 'overtime_multiplier', 'value' => '1.00', 'description' => 'Multiplier applied to hourly rate (Salary / 234) for overtime hours', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'second_shipment_bonus', 'value' => '100', 'description' => 'Trip bonus for 2nd shipment within a shift or 24h window', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'additional_shipment_bonus', 'value' => '50', 'description' => 'Trip bonus for 3rd+ shipments within a shift or 24h window', 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::create('hr_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('effect', 16)->default('positive');
            $table->string('category', 24)->default('bonus');
            $table->decimal('default_value', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hr_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('employable_type');
            $table->unsignedBigInteger('employable_id');
            $table->foreignId('hr_reason_id')->nullable()->constrained('hr_reasons')->nullOnDelete();
            $table->string('effect', 16);
            $table->string('category', 24)->default('bonus');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('days_count', 5, 2)->nullable();
            $table->date('effective_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employable_type', 'employable_id', 'effective_date'], 'idx_hr_adj_emp_date');
        });

        Schema::create('hr_leaves', function (Blueprint $table) {
            $table->id();
            $table->string('employable_type');
            $table->unsignedBigInteger('employable_id');
            $table->string('type', 24)->default('pto');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days_count')->default(1);
            $table->text('cause')->nullable();
            $table->string('status', 24)->default('approved');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employable_type', 'employable_id', 'start_date'], 'idx_hr_leave_emp_start');
        });

        Schema::create('hr_comp_off_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->tinyInteger('delta')->comment('+1 earned working Friday, -1 consumed day off');
            $table->date('worked_date')->nullable();
            $table->date('consumed_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['driver_id', 'worked_date'], 'idx_hr_comp_driver_worked');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_comp_off_entries');
        Schema::dropIfExists('hr_leaves');
        Schema::dropIfExists('hr_adjustments');
        Schema::dropIfExists('hr_reasons');
        Schema::dropIfExists('hr_settings');
        Schema::dropIfExists('staff_members');
    }
};
