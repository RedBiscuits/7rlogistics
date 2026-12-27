<?php

namespace App\Models\Concerns;

use App\Enums\HrLeaveType;
use App\Models\HrAdjustment;
use App\Models\HrInstallment;
use App\Models\HrLeave;
use App\Models\HrLoan;
use App\Models\HrPayroll;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

trait HasHrRecords
{
    public function hrAdjustments(): MorphMany
    {
        return $this->morphMany(HrAdjustment::class, 'employable');
    }

    public function hrLeaves(): MorphMany
    {
        return $this->morphMany(HrLeave::class, 'employable');
    }

    public function hrLoans(): MorphMany
    {
        return $this->morphMany(HrLoan::class, 'employable');
    }

    public function hrInstallments(): MorphMany
    {
        return $this->morphMany(HrInstallment::class, 'employable');
    }

    public function hrPayrolls(): MorphMany
    {
        return $this->morphMany(HrPayroll::class, 'employable');
    }

    public function getTenureLabelAttribute(): string
    {
        $start = $this->getEmploymentStartDate();
        if (! $start) {
            return 'Not set';
        }

        $end = $this->getEmploymentEndDate() ?? now();
        if ($end->lessThan($start)) {
            return '0 days';
        }

        $diff = $start->diff($end);
        $parts = [];
        if ($diff->y > 0) {
            $parts[] = $diff->y . 'y';
        }
        if ($diff->m > 0) {
            $parts[] = $diff->m . 'm';
        }
        if ($diff->d > 0 || empty($parts)) {
            $parts[] = $diff->d . 'd';
        }

        return implode(' ', $parts);
    }

    public function getActiveLoansTakenAttribute(): float
    {
        return round((float) $this->hrLoans()->where('status', 'active')->sum('amount'), 2);
    }

    public function getActiveLoansRemainingAttribute(): float
    {
        return round((float) $this->hrLoans()->where('status', 'active')->sum('remaining_amount'), 2);
    }

    public function getRemainingLoanCapacityAttribute(): float
    {
        return max(0.0, round($this->getMaxLoanLimit() - $this->active_loans_remaining, 2));
    }

    public function getUsedLeaveDays(?int $year = null): int
    {
        $year ??= now()->year;

        return (int) $this->hrLeaves()
            ->where('status', 'approved')
            ->whereIn('type', [HrLeaveType::PTO->value, HrLeaveType::ANNUAL->value])
            ->whereYear('start_date', $year)
            ->sum('days_count');
    }

    public function getRemainingLeaveDays(?int $year = null): int
    {
        return max(0, $this->getAnnualLeaveAllowance() - $this->getUsedLeaveDays($year));
    }

    public function isCurrentlyEmployed(): bool
    {
        $end = $this->getEmploymentEndDate();

        return $end === null || $end->isFuture() || $end->isToday();
    }
}
