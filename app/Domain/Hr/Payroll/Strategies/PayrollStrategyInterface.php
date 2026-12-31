<?php

namespace App\Domain\Hr\Payroll\Strategies;

interface PayrollStrategyInterface
{
    /**
     * Ordered list of Payroll Stage class names.
     *
     * @return array<int, class-string>
     */
    public function stages(): array;
}
