<?php

namespace App\Domain\Hr\Payroll\Stages;

use App\Domain\Hr\DTOs\PayrollContext;
use App\Enums\HrAdjustmentCategory;
use App\Enums\HrEffect;
use Closure;

class AdjustmentsStage
{
    public function handle(PayrollContext $context, Closure $next): PayrollContext
    {
        $pos = 0.0;
        $neg = 0.0;

        foreach ($context->adjustments as $adj) {
            if ($adj->category === HrAdjustmentCategory::DOUBLE_PAY) {
                continue;
            }

            $amount = abs((float) $adj->amount);
            if ($amount <= 0) {
                continue;
            }

            $label = $adj->reason?->name ?? ucfirst($adj->category?->value ?? 'Adjustment');

            if ($adj->effect === HrEffect::POSITIVE) {
                $pos += $amount;
                $context->addLineItem('adjustment_pos', $label, HrEffect::POSITIVE, $amount, ['adjustment_id' => $adj->id]);
            } else {
                $neg += $amount;
                $context->addLineItem('adjustment_neg', $label, HrEffect::NEGATIVE, $amount, ['adjustment_id' => $adj->id]);
            }
        }

        $context->positiveAdjustments = round($pos, 2);
        $context->negativeAdjustments = round($neg, 2);

        return $next($context);
    }
}
