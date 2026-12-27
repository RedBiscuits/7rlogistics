<?php

namespace App\Actions\Hr;

use App\Contracts\Employable;
use App\Domain\Hr\DTOs\PeriodScope;
use App\Domain\Hr\Payroll\PayrollCalculator;
use App\Enums\HrPayrollStatus;
use App\Models\HrInstallment;
use App\Models\HrLoan;
use App\Models\HrPayroll;
use Illuminate\Support\Facades\DB;

class FinalizePayrollMonthAction
{
    public function __construct(
        private readonly PayrollCalculator $calculator,
    ) {}

    /**
     * Generate (or refresh) a Draft payroll snapshot for an employee/month.
     */
    public function generateDraft(Employable $employee, int $year, int $month): HrPayroll
    {
        $period = PeriodScope::forMonth($year, $month);
        $breakdown = $this->calculator->calculate($employee, $period);

        return DB::transaction(function () use ($employee, $year, $month, $breakdown): HrPayroll {
            $existing = HrPayroll::query()
                ->where('employable_type', $employee->getMorphClass())
                ->where('employable_id', $employee->getKey())
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status !== HrPayrollStatus::DRAFT) {
                return $existing;
            }

            $payload = [
                'working_days' => $breakdown->workingDays,
                'missing_days' => $breakdown->missingDays,
                'pto_days' => $breakdown->ptoDays,
                'double_pay_days' => $breakdown->doublePayDays,
                'total_hours' => $breakdown->totalHours,
                'overtime_hours' => $breakdown->overtimeHours,
                'base_salary' => $breakdown->baseSalary,
                'overtime_pay' => $breakdown->overtimePay,
                'double_pay_amount' => $breakdown->doublePayAmount,
                'allowances_total' => $breakdown->allowancesTotal,
                'trip_bonuses_total' => $breakdown->tripBonusesTotal,
                'positive_adjustments' => $breakdown->positiveAdjustments,
                'negative_adjustments' => $breakdown->negativeAdjustments,
                'missing_day_deductions' => $breakdown->missingDayDeductions,
                'loan_deduction' => $breakdown->loanDeduction,
                'installment_deduction' => $breakdown->installmentDeduction,
                'previous_carryover' => $breakdown->previousCarryover,
                'net_pay' => $breakdown->netPay,
                'next_carryover' => $breakdown->nextCarryover,
                'first_payout_70' => $breakdown->firstPayout70,
                'second_payout_30' => $breakdown->secondPayout30,
                'status' => HrPayrollStatus::DRAFT,
            ];

            $payroll = $existing
                ? tap($existing)->update($payload)
                : HrPayroll::create(array_merge([
                    'employable_type' => $employee->getMorphClass(),
                    'employable_id' => $employee->getKey(),
                    'year' => $year,
                    'month' => $month,
                ], $payload));

            $payroll->items()->delete();
            foreach ($breakdown->items as $item) {
                $payroll->items()->create([
                    'code' => $item->code,
                    'label' => $item->label,
                    'effect' => $item->effect,
                    'amount' => $item->amount,
                    'meta' => $item->meta,
                ]);
            }

            return $payroll->fresh('items');
        });
    }

    /**
     * Lock a draft payroll, atomically applying loan and installment deductions.
     */
    public function lock(HrPayroll $payroll, ?int $lockedBy = null): HrPayroll
    {
        return DB::transaction(function () use ($payroll, $lockedBy): HrPayroll {
            /** @var HrPayroll $locked */
            $locked = HrPayroll::whereKey($payroll->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== HrPayrollStatus::DRAFT) {
                return $locked;
            }

            // Deduct active loans atomically
            $loans = HrLoan::query()
                ->where('employable_type', $locked->employable_type)
                ->where('employable_id', $locked->employable_id)
                ->where('status', 'active')
                ->where('remaining_amount', '>', 0)
                ->lockForUpdate()
                ->get();

            foreach ($loans as $loan) {
                $remaining = (float) $loan->remaining_amount;
                $deduct = $loan->monthly_deduction !== null && (float) $loan->monthly_deduction > 0
                    ? min($remaining, (float) $loan->monthly_deduction)
                    : $remaining;

                $newRemaining = round(max(0.0, $remaining - $deduct), 2);
                $loan->update([
                    'remaining_amount' => $newRemaining,
                    'status' => $newRemaining <= 0 ? 'paid' : 'active',
                ]);
            }

            // Decrement active installments atomically
            $periodEnd = now()->setDate($locked->year, $locked->month, 1)->endOfMonth();
            $installments = HrInstallment::query()
                ->where('employable_type', $locked->employable_type)
                ->where('employable_id', $locked->employable_id)
                ->where('status', 'active')
                ->where('remaining_months', '>', 0)
                ->whereDate('start_month', '<=', $periodEnd->toDateString())
                ->lockForUpdate()
                ->get();

            foreach ($installments as $inst) {
                $newMonths = max(0, (int) $inst->remaining_months - 1);
                $inst->update([
                    'remaining_months' => $newMonths,
                    'status' => $newMonths <= 0 ? 'completed' : 'active',
                ]);
            }

            $locked->update([
                'status' => HrPayrollStatus::LOCKED,
                'locked_by' => $lockedBy,
                'locked_at' => now(),
            ]);

            return $locked->fresh('items');
        });
    }
}
