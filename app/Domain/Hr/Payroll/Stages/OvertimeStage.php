<?php

namespace App\Domain\Hr\Payroll\Stages;

use App\Domain\Hr\DTOs\PayrollContext;
use App\Enums\HrEffect;
use Closure;

class OvertimeStage
{
    public function handle(PayrollContext $context, Closure $next): PayrollContext
    {
        $overtimeHours = 0.0;
        foreach ($context->attendances as $attendance) {
            $overtimeHours += $attendance->overtimeHours();
        }

        $context->overtimeHours = round($overtimeHours, 2);
        $context->overtimePay = round(
            $context->overtimeHours * $context->hourlyRate * $context->overtimeMultiplier,
            2
        );

        if ($context->overtimePay > 0) {
            $context->addLineItem(
                code: 'overtime',
                label: "Overtime ({$context->overtimeHours} hrs @ " . round($context->hourlyRate * $context->overtimeMultiplier, 2) . '/hr)',
                effect: HrEffect::POSITIVE,
                amount: $context->overtimePay,
                meta: [
                    'overtime_hours' => $context->overtimeHours,
                    'hourly_rate' => round($context->hourlyRate, 2),
                    'multiplier' => $context->overtimeMultiplier,
                ],
            );
        }

        return $next($context);
    }
}
