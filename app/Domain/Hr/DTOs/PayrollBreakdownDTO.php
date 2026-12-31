<?php

namespace App\Domain\Hr\DTOs;

readonly class PayrollBreakdownDTO
{
    /**
     * @param  PayrollLineItemDTO[]  $items
     */
    public function __construct(
        public string $periodLabel,
        public int $workingDays,
        public int $missingDays,
        public int $ptoDays,
        public float $doublePayDays,
        public float $totalHours,
        public float $overtimeHours,
        public int $deliveredShipmentsCount,
        public float $hourlyRate,
        public float $dailyRate,
        public float $baseSalary,
        public float $overtimePay,
        public float $doublePayAmount,
        public float $allowancesTotal,
        public float $tripBonusesTotal,
        public float $positiveAdjustments,
        public float $negativeAdjustments,
        public float $missingDayDeductions,
        public float $loanDeduction,
        public float $installmentDeduction,
        public float $previousCarryover,
        public float $netPay,
        public float $nextCarryover,
        public float $firstPayout70,
        public float $secondPayout30,
        public array $items,
    ) {}
}
