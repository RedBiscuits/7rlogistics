<?php

namespace App\Domain\Hr\Payroll\Stages;

use App\Domain\Hr\DTOs\PayrollContext;
use App\Enums\HrEffect;
use Closure;

class LoansAndInstallmentsStage
{
    public function handle(PayrollContext $context, Closure $next): PayrollContext
    {
        $loanTotal = 0.0;
        foreach ($context->activeLoans as $loan) {
            $remaining = (float) $loan->remaining_amount;
            if ($remaining <= 0) {
                continue;
            }
            $deduct = $loan->monthly_deduction !== null && (float) $loan->monthly_deduction > 0
                ? min($remaining, (float) $loan->monthly_deduction)
                : $remaining;
            $loanTotal += $deduct;
        }

        $context->loanDeduction = round($loanTotal, 2);
        if ($context->loanDeduction > 0) {
            $context->addLineItem('loan_deduction', 'Loan Deduction', HrEffect::NEGATIVE, $context->loanDeduction);
        }

        $instTotal = 0.0;
        foreach ($context->activeInstallments as $inst) {
            if ((int) $inst->remaining_months <= 0) {
                continue;
            }
            if ($context->period->end && $inst->start_month && $inst->start_month->greaterThan($context->period->end)) {
                continue;
            }
            $instTotal += (float) $inst->per_month_deduction;
        }

        $context->installmentDeduction = round($instTotal, 2);
        if ($context->installmentDeduction > 0) {
            $context->addLineItem('installment_deduction', 'Installments Deduction', HrEffect::NEGATIVE, $context->installmentDeduction);
        }

        return $next($context);
    }
}
