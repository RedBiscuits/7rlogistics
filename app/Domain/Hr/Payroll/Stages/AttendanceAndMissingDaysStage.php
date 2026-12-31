<?php

namespace App\Domain\Hr\Payroll\Stages;

use App\Domain\Hr\DTOs\PayrollContext;
use App\Enums\HrEffect;
use App\Enums\HrLeaveType;
use App\Enums\PeriodType;
use App\Models\DriverAttendance;
use Closure;
use Illuminate\Support\Carbon;

class AttendanceAndMissingDaysStage
{
    public function handle(PayrollContext $context, Closure $next): PayrollContext
    {
        $tz = DriverAttendance::OPERATIONAL_TIMEZONE;

        // Distinct worked dates anchored to check-in date (handles overnight shifts cleanly)
        $workedDates = $context->attendances
            ->map(fn ($a) => $a->date?->toDateString())
            ->filter()
            ->unique()
            ->values();

        $context->workingDays = $workedDates->count();
        $context->totalHours = round((float) $context->attendances->sum(fn ($a) => (float) ($a->hours_worked ?? 0)), 2);

        // Approved PTO / Annual / Comp-Off dates inside the period
        $leaveDates = collect();
        foreach ($context->leaves as $leave) {
            if ($leave->status !== 'approved' || ! $leave->start_date || ! $leave->end_date) {
                continue;
            }
            $cursor = $leave->start_date->copy();
            $end = $leave->end_date->copy();
            if ($context->period->start && $cursor->lessThan($context->period->start)) {
                $cursor = $context->period->start->copy()->startOfDay();
            }
            if ($context->period->end && $end->greaterThan($context->period->end)) {
                $end = $context->period->end->copy()->startOfDay();
            }
            while ($cursor->lte($end)) {
                if (! $cursor->isFriday()) {
                    $leaveDates->push($cursor->toDateString());
                }
                $cursor->addDay();
            }
        }
        $leaveDates = $leaveDates->unique()->values();
        $context->ptoDays = $leaveDates->count();

        // Consumed comp-off days in this period (moved days off from prior/same-month worked Fridays)
        $compOffConsumed = $context->compOffEntries
            ->where('delta', -1)
            ->count();

        // Compute missing working days for bounded periods
        if ($context->period->type === PeriodType::MONTH && $context->period->start && $context->period->end) {
            $today = Carbon::now($tz)->endOfDay();
            $effectiveEnd = $context->period->end->greaterThan($today) ? $today : $context->period->end;

            // Count non-Friday days up to effectiveEnd, capped at the 26-day monthly basis
            $expectedDays = 0;
            $cursor = $context->period->start->copy()->startOfDay();
            while ($cursor->lte($effectiveEnd)) {
                if (! $cursor->isFriday()) {
                    $expectedDays++;
                }
                $cursor->addDay();
            }
            $expectedDays = min($context->employee->getWorkingDaysBasis(), $expectedDays);

            $coveredDays = min($expectedDays, $workedDates->merge($leaveDates)->unique()->count() + $compOffConsumed);
            $context->missingDays = max(0, $expectedDays - $coveredDays);

            if ($context->missingDays > 0 && $context->dailyRate > 0) {
                $context->missingDayDeductions = round($context->missingDays * $context->dailyRate, 2);
                $context->addLineItem(
                    code: 'missing_days',
                    label: "Missing Working Days ({$context->missingDays} days)",
                    effect: HrEffect::NEGATIVE,
                    amount: $context->missingDayDeductions,
                    meta: ['missing_days' => $context->missingDays, 'daily_rate' => round($context->dailyRate, 2)],
                );
            }
        }

        return $next($context);
    }
}
