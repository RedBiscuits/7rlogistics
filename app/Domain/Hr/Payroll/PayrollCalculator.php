<?php

namespace App\Domain\Hr\Payroll;

use App\Contracts\Employable;
use App\Domain\Hr\DTOs\PayrollBreakdownDTO;
use App\Domain\Hr\DTOs\PayrollContext;
use App\Domain\Hr\DTOs\PeriodScope;
use App\Domain\Hr\Payroll\Strategies\DriverPayrollStrategy;
use App\Domain\Hr\Payroll\Strategies\PayrollStrategyInterface;
use App\Domain\Hr\Payroll\Strategies\StaffPayrollStrategy;
use App\Enums\PeriodType;
use App\Enums\ShipmentStatus;
use App\Models\Driver;
use App\Models\DriverAttendance;
use App\Models\HrAdjustment;
use App\Models\HrCompOffEntry;
use App\Models\HrInstallment;
use App\Models\HrLeave;
use App\Models\HrLoan;
use App\Models\HrPayroll;
use App\Models\HrSetting;
use App\Models\Shipment;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Carbon;

class PayrollCalculator
{
    public function calculate(Employable $employee, PeriodScope $period): PayrollBreakdownDTO
    {
        $isDriver = $employee instanceof Driver;
        $strategy = $this->resolveStrategy($employee);

        $attendances = $isDriver
            ? DriverAttendance::query()
                ->where('driver_id', $employee->getKey())
                ->when($period->start, fn ($q) => $q->whereDate('date', '>=', $period->start->toDateString()))
                ->when($period->end, fn ($q) => $q->whereDate('date', '<=', $period->end->toDateString()))
                ->orderBy('check_in_at')
                ->get()
            : collect();

        $shipments = $isDriver
            ? Shipment::query()
                ->with('toArea')
                ->where('driver_id', $employee->getKey())
                ->where('status', ShipmentStatus::DELIVERED)
                ->when($period->start, fn ($q) => $q->where('pickup_date', '>=', $period->start->toDateTimeString()))
                ->when($period->end, fn ($q) => $q->where('pickup_date', '<=', $period->end->toDateTimeString()))
                ->orderBy('pickup_date')
                ->get()
            : collect();

        $adjustments = HrAdjustment::query()
            ->with('reason')
            ->where('employable_type', $employee->getMorphClass())
            ->where('employable_id', $employee->getKey())
            ->when($period->start, fn ($q) => $q->whereDate('effective_date', '>=', $period->start->toDateString()))
            ->when($period->end, fn ($q) => $q->whereDate('effective_date', '<=', $period->end->toDateString()))
            ->get();

        $leaves = HrLeave::query()
            ->where('employable_type', $employee->getMorphClass())
            ->where('employable_id', $employee->getKey())
            ->where('status', 'approved')
            ->when($period->start && $period->end, function ($q) use ($period) {
                $q->whereDate('start_date', '<=', $period->end->toDateString())
                    ->whereDate('end_date', '>=', $period->start->toDateString());
            })
            ->get();

        $compOffEntries = $isDriver
            ? HrCompOffEntry::query()
                ->where('driver_id', $employee->getKey())
                ->when($period->start && $period->end, function ($q) use ($period) {
                    $q->where(function ($sub) use ($period) {
                        $sub->whereBetween('consumed_date', [$period->start->toDateString(), $period->end->toDateString()])
                            ->orWhereBetween('worked_date', [$period->start->toDateString(), $period->end->toDateString()]);
                    });
                })
                ->get()
            : collect();

        $activeLoans = HrLoan::query()
            ->where('employable_type', $employee->getMorphClass())
            ->where('employable_id', $employee->getKey())
            ->where('status', 'active')
            ->where('remaining_amount', '>', 0)
            ->get();

        $activeInstallments = HrInstallment::query()
            ->where('employable_type', $employee->getMorphClass())
            ->where('employable_id', $employee->getKey())
            ->where('status', 'active')
            ->where('remaining_months', '>', 0)
            ->get();

        $priorCarryover = $this->resolvePriorCarryover($employee, $period);

        $context = new PayrollContext(
            employee: $employee,
            period: $period,
            attendances: $attendances,
            shipments: $shipments,
            adjustments: $adjustments,
            leaves: $leaves,
            compOffEntries: $compOffEntries,
            activeLoans: $activeLoans,
            activeInstallments: $activeInstallments,
            priorNegativeCarryover: $priorCarryover,
            overtimeMultiplier: HrSetting::getFloat('overtime_multiplier', 1.0),
            secondShipmentBonus: HrSetting::getFloat('second_shipment_bonus', 100.0),
            additionalShipmentBonus: HrSetting::getFloat('additional_shipment_bonus', 50.0),
        );

        /** @var PayrollContext $result */
        $result = app(Pipeline::class)
            ->send($context)
            ->through($strategy->stages())
            ->thenReturn();

        return $result->toBreakdown();
    }

    private function resolveStrategy(Employable $employee): PayrollStrategyInterface
    {
        return $employee instanceof Driver
            ? app(DriverPayrollStrategy::class)
            : app(StaffPayrollStrategy::class);
    }

    private function resolvePriorCarryover(Employable $employee, PeriodScope $period): float
    {
        if ($period->type !== PeriodType::MONTH || ! $period->year || ! $period->month) {
            return 0.0;
        }

        $prev = Carbon::create($period->year, $period->month, 1)->subMonth();

        $prevPayroll = HrPayroll::query()
            ->where('employable_type', $employee->getMorphClass())
            ->where('employable_id', $employee->getKey())
            ->where('year', $prev->year)
            ->where('month', $prev->month)
            ->first();

        return $prevPayroll ? (float) $prevPayroll->next_carryover : 0.0;
    }
}
