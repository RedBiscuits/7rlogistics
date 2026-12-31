<?php

namespace App\Domain\Hr\Payroll\Strategies;

use App\Domain\Hr\Payroll\Stages\AdjustmentsStage;
use App\Domain\Hr\Payroll\Stages\AttendanceAndMissingDaysStage;
use App\Domain\Hr\Payroll\Stages\BaseSalaryStage;
use App\Domain\Hr\Payroll\Stages\CarryoverAndDisbursementStage;
use App\Domain\Hr\Payroll\Stages\DestinationAllowancesStage;
use App\Domain\Hr\Payroll\Stages\DoublePayStage;
use App\Domain\Hr\Payroll\Stages\LoansAndInstallmentsStage;
use App\Domain\Hr\Payroll\Stages\MultiShipmentTripBonusStage;
use App\Domain\Hr\Payroll\Stages\OvertimeStage;

class DriverPayrollStrategy implements PayrollStrategyInterface
{
    public function stages(): array
    {
        return [
            BaseSalaryStage::class,
            AttendanceAndMissingDaysStage::class,
            OvertimeStage::class,
            DoublePayStage::class,
            DestinationAllowancesStage::class,
            MultiShipmentTripBonusStage::class,
            AdjustmentsStage::class,
            LoansAndInstallmentsStage::class,
            CarryoverAndDisbursementStage::class,
        ];
    }
}
