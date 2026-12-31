<?php

namespace App\Domain\Hr\Payroll\Stages;

use App\Domain\Hr\DTOs\PayrollContext;
use App\Enums\HrEffect;
use Closure;

class CarryoverAndDisbursementStage
{
    public function handle(PayrollContext $context, Closure $next): PayrollContext
    {
        $context->previousCarryover = round(max(0.0, $context->priorNegativeCarryover), 2);
        if ($context->previousCarryover > 0) {
            $context->addLineItem(
                code: 'previous_carryover',
                label: 'Prior Month Negative Carryover',
                effect: HrEffect::NEGATIVE,
                amount: $context->previousCarryover,
            );
        }

        $grossEarnings = $context->baseSalary
            + $context->overtimePay
            + $context->doublePayAmount
            + $context->allowancesTotal
            + $context->tripBonusesTotal
            + $context->positiveAdjustments;

        $totalDeductions = $context->missingDayDeductions
            + $context->negativeAdjustments
            + $context->loanDeduction
            + $context->installmentDeduction
            + $context->previousCarryover;

        $context->netPay = round($grossEarnings - $totalDeductions, 2);

        if ($context->netPay > 0) {
            $context->nextCarryover = 0.0;
            if ($context->employee->usesSplitPayout()) {
                // Drivers: 70% End-of-Month + 30% on the 10th (exact piaster reconciliation)
                $context->firstPayout70 = round($context->netPay * 0.70, 2);
                $context->secondPayout30 = round($context->netPay - $context->firstPayout70, 2);
            } else {
                // Staff: 100% full payout
                $context->firstPayout70 = $context->netPay;
                $context->secondPayout30 = 0.0;
            }
        } else {
            $context->firstPayout70 = 0.0;
            $context->secondPayout30 = 0.0;
            $context->nextCarryover = round(abs($context->netPay), 2);
        }

        return $next($context);
    }
}
