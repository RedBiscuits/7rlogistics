<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_loans', function (Blueprint $table) {
            $table->id();
            $table->string('employable_type');
            $table->unsignedBigInteger('employable_id');
            $table->decimal('amount', 12, 2);
            $table->decimal('remaining_amount', 12, 2);
            $table->decimal('monthly_deduction', 12, 2)->nullable()->comment('Null means deduct full remaining in next payroll');
            $table->date('issued_date');
            $table->string('status', 24)->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employable_type', 'employable_id', 'status'], 'idx_hr_loan_emp_status');
        });

        Schema::create('hr_installments', function (Blueprint $table) {
            $table->id();
            $table->string('employable_type');
            $table->unsignedBigInteger('employable_id');
            $table->string('title');
            $table->decimal('total_amount', 12, 2);
            $table->unsignedSmallInteger('total_months');
            $table->decimal('per_month_deduction', 12, 2);
            $table->unsignedSmallInteger('remaining_months');
            $table->date('start_month');
            $table->string('status', 24)->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employable_type', 'employable_id', 'status'], 'idx_hr_inst_emp_status');
        });

        Schema::create('hr_payrolls', function (Blueprint $table) {
            $table->id();
            $table->string('employable_type');
            $table->unsignedBigInteger('employable_id');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedTinyInteger('working_days')->default(0);
            $table->unsignedTinyInteger('missing_days')->default(0);
            $table->unsignedTinyInteger('pto_days')->default(0);
            $table->decimal('double_pay_days', 5, 2)->default(0);
            $table->decimal('total_hours', 8, 2)->default(0);
            $table->decimal('overtime_hours', 8, 2)->default(0);
            $table->decimal('base_salary', 12, 2)->default(0);
            $table->decimal('overtime_pay', 12, 2)->default(0);
            $table->decimal('double_pay_amount', 12, 2)->default(0);
            $table->decimal('allowances_total', 12, 2)->default(0);
            $table->decimal('trip_bonuses_total', 12, 2)->default(0);
            $table->decimal('positive_adjustments', 12, 2)->default(0);
            $table->decimal('negative_adjustments', 12, 2)->default(0);
            $table->decimal('missing_day_deductions', 12, 2)->default(0);
            $table->decimal('loan_deduction', 12, 2)->default(0);
            $table->decimal('installment_deduction', 12, 2)->default(0);
            $table->decimal('previous_carryover', 12, 2)->default(0);
            $table->decimal('net_pay', 12, 2)->default(0);
            $table->decimal('next_carryover', 12, 2)->default(0);
            $table->decimal('first_payout_70', 12, 2)->default(0);
            $table->decimal('second_payout_30', 12, 2)->default(0);
            $table->timestamp('first_payout_paid_at')->nullable();
            $table->timestamp('second_payout_paid_at')->nullable();
            $table->string('status', 24)->default('draft');
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['employable_type', 'employable_id', 'year', 'month'], 'uq_hr_payroll_emp_ym');
            $table->index(['year', 'month', 'status'], 'idx_hr_payroll_ym_status');
        });

        Schema::create('hr_payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_payroll_id')->constrained('hr_payrolls')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('label');
            $table->string('effect', 16)->default('positive');
            $table->decimal('amount', 12, 2)->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_payroll_items');
        Schema::dropIfExists('hr_payrolls');
        Schema::dropIfExists('hr_installments');
        Schema::dropIfExists('hr_loans');
    }
};
