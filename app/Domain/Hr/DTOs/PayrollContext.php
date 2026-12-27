<?php

namespace App\Domain\Hr\DTOs;

use App\Contracts\Employable;
use App\Enums\HrEffect;
use Illuminate\Support\Collection;

class PayrollContext
{
    public int $workingDays = 0;

    public int $missingDays = 0;

    public int $ptoDays = 0;

    public float $doublePayDays = 0.0;

    public float $totalHours = 0.0;

    public float $overtimeHours = 0.0;

    public int $deliveredShipmentsCount = 0;

    public float $dailyRate = 0.0;

    public float $hourlyRate = 0.0;

    public float $baseSalary = 0.0;

    public float $overtimePay = 0.0;

    public float $doublePayAmount = 0.0;

    public float $allowancesTotal = 0.0;

    public float $tripBonusesTotal = 0.0;

    public float $positiveAdjustments = 0.0;

    public float $negativeAdjustments = 0.0;

    public float $missingDayDeductions = 0.0;

    public float $loanDeduction = 0.0;

    public float $installmentDeduction = 0.0;

    public float $previousCarryover = 0.0;

    public float $netPay = 0.0;

    public float $nextCarryover = 0.0;

    public float $firstPayout70 = 0.0;

    public float $secondPayout30 = 0.0;

    /** @var PayrollLineItemDTO[] */
    public array $items = [];

    public function __construct(
        public readonly Employable $employee,
        public readonly PeriodScope $period,
        public readonly Collection $attendances,
        public readonly Collection $shipments,
        public readonly Collection $adjustments,
        public readonly Collection $leaves,
        public readonly Collection $compOffEntries,
        public readonly Collection $activeLoans,
        public readonly Collection $activeInstallments,
        public readonly float $priorNegativeCarryover,
        public readonly float $overtimeMultiplier,
        public readonly float $secondShipmentBonus,
        public readonly float $additionalShipmentBonus,
    ) {}

    public function addLineItem(string $code, string $label, HrEffect $effect, float $amount, array $meta = []): void
    {
        if (abs($amount) < 0.005) {
            return;
        }

        $this->items[] = new PayrollLineItemDTO(
            code: $code,
            label: $label,
            effect: $effect,
            amount: round(abs($amount), 2),
            meta: $meta,
        );
    }

    public function toBreakdown(): PayrollBreakdownDTO
    {
        return new PayrollBreakdownDTO(
            periodLabel: $this->period->label,
            workingDays: $this->workingDays,
            missingDays: $this->missingDays,
            ptoDays: $this->ptoDays,
            doublePayDays: round($this->doublePayDays, 2),
            totalHours: round($this->totalHours, 2),
            overtimeHours: round($this->overtimeHours, 2),
            deliveredShipmentsCount: $this->deliveredShipmentsCount,
            hourlyRate: round($this->hourlyRate, 2),
            dailyRate: round($this->dailyRate, 2),
            baseSalary: round($this->baseSalary, 2),
            overtimePay: round($this->overtimePay, 2),
            doublePayAmount: round($this->doublePayAmount, 2),
            allowancesTotal: round($this->allowancesTotal, 2),
            tripBonusesTotal: round($this->tripBonusesTotal, 2),
            positiveAdjustments: round($this->positiveAdjustments, 2),
            negativeAdjustments: round($this->negativeAdjustments, 2),
            missingDayDeductions: round($this->missingDayDeductions, 2),
            loanDeduction: round($this->loanDeduction, 2),
            installmentDeduction: round($this->installmentDeduction, 2),
            previousCarryover: round($this->previousCarryover, 2),
            netPay: round($this->netPay, 2),
            nextCarryover: round($this->nextCarryover, 2),
            firstPayout70: round($this->firstPayout70, 2),
            secondPayout30: round($this->secondPayout30, 2),
            items: $this->items,
        );
    }
}
