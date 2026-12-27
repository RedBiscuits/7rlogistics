<?php

namespace App\Domain\Hr\Payroll\Strategies;

use App\Domain\Hr\Payroll\Stages\AdjustmentsStage;
use App\Domain\Hr\Payroll\Stages\BaseSalaryStage;
use App\Domain\Hr\Payroll\Stages\CarryoverAndDisbursementStage;
use App\Domain\Hr\Payroll\Stages\DoublePayStage;
use App\Domain\Hr\Payroll\Stages\LoansAndInstallmentsStage;

class StaffPayrollStrategy implements PayrollStrategyInterface
{
    public function stages(): array
    {
        return [
            BaseSalaryStage::class,
            DoublePayStage::class,
            AdjustmentsStage::class,
            LoansAndInstallmentsStage::class,
            CarryoverAndDisbursementStage::class,
        ];
    }
}
