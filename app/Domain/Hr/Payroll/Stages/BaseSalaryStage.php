<?php

namespace App\Domain\Hr\Payroll\Stages;

use App\Domain\Hr\DTOs\PayrollContext;
use App\Enums\HrEffect;
use App\Models\DriverAttendance;
use Closure;

class BaseSalaryStage
{
    public function handle(PayrollContext $context, Closure $next): PayrollContext
    {
        $salary = $context->employee->getMonthlySalary();
        $basis = max(1, $context->employee->getWorkingDaysBasis());

        $context->dailyRate = $salary / $basis;
        $context->hourlyRate = $salary / ($basis * DriverAttendance::STANDARD_SHIFT_HOURS);
        $context->baseSalary = round($salary * $context->period->monthsCount(), 2);

        $context->addLineItem(
            code: 'base_salary',
            label: "Base Salary ({$basis}-day basis)",
            effect: HrEffect::POSITIVE,
            amount: $context->baseSalary,
            meta: ['monthly_salary' => $salary, 'months' => $context->period->monthsCount()],
        );

        return $next($context);
    }
}
