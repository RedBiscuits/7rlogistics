<?php

namespace App\Domain\Hr\Payroll\Stages;

use App\Domain\Hr\DTOs\PayrollContext;
use App\Enums\HrAdjustmentCategory;
use App\Enums\HrEffect;
use Closure;

class DoublePayStage
{
    public function handle(PayrollContext $context, Closure $next): PayrollContext
    {
        $doubleAdjustments = $context->adjustments->filter(
            fn ($adj) => $adj->category === HrAdjustmentCategory::DOUBLE_PAY
        );

        $totalDays = 0.0;
        $totalAmount = 0.0;

        foreach ($doubleAdjustments as $adj) {
            $days = $adj->days_count !== null && (float) $adj->days_count > 0
                ? (float) $adj->days_count
                : 1.0;
            $totalDays += $days;

            // Standard HR rule: 1 double-paid day adds +1x Daily Rate (or explicit override amount if > 0)
            $amount = (float) $adj->amount > 0
                ? (float) $adj->amount
                : round($days * $context->dailyRate, 2);
            $totalAmount += $amount;
        }

        $context->doublePayDays = round($totalDays, 2);
        $context->doublePayAmount = round($totalAmount, 2);

        if ($context->doublePayAmount > 0) {
            $context->addLineItem(
                code: 'double_pay',
                label: "Double-Paid Days ({$context->doublePayDays} days)",
                effect: HrEffect::POSITIVE,
                amount: $context->doublePayAmount,
                meta: ['days' => $context->doublePayDays, 'daily_rate' => round($context->dailyRate, 2)],
            );
        }

        return $next($context);
    }
}
