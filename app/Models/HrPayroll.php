<?php

namespace App\Models;

use App\Enums\HrPayrollStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class HrPayroll extends Model
{
    protected $fillable = [
        'employable_type',
        'employable_id',
        'year',
        'month',
        'working_days',
        'missing_days',
        'pto_days',
        'double_pay_days',
        'total_hours',
        'overtime_hours',
        'base_salary',
        'overtime_pay',
        'double_pay_amount',
        'allowances_total',
        'trip_bonuses_total',
        'positive_adjustments',
        'negative_adjustments',
        'missing_day_deductions',
        'loan_deduction',
        'installment_deduction',
        'previous_carryover',
        'net_pay',
        'next_carryover',
        'first_payout_70',
        'second_payout_30',
        'first_payout_paid_at',
        'second_payout_paid_at',
        'status',
        'locked_by',
        'locked_at',
        'notes',
    ];

    protected $casts = [
        'status' => HrPayrollStatus::class,
        'year' => 'integer',
        'month' => 'integer',
        'working_days' => 'integer',
        'missing_days' => 'integer',
        'pto_days' => 'integer',
        'double_pay_days' => 'decimal:2',
        'total_hours' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
        'base_salary' => 'decimal:2',
        'overtime_pay' => 'decimal:2',
        'double_pay_amount' => 'decimal:2',
        'allowances_total' => 'decimal:2',
        'trip_bonuses_total' => 'decimal:2',
        'positive_adjustments' => 'decimal:2',
        'negative_adjustments' => 'decimal:2',
        'missing_day_deductions' => 'decimal:2',
        'loan_deduction' => 'decimal:2',
        'installment_deduction' => 'decimal:2',
        'previous_carryover' => 'decimal:2',
        'net_pay' => 'decimal:2',
        'next_carryover' => 'decimal:2',
        'first_payout_70' => 'decimal:2',
        'second_payout_30' => 'decimal:2',
        'first_payout_paid_at' => 'datetime',
        'second_payout_paid_at' => 'datetime',
        'locked_at' => 'datetime',
    ];

    public function employable(): MorphTo
    {
        return $this->morphTo();
    }

    public function items(): HasMany
    {
        return $this->hasMany(HrPayrollItem::class, 'hr_payroll_id');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function getPeriodLabelAttribute(): string
    {
        return sprintf('%04d-%02d', $this->year, $this->month);
    }
}
