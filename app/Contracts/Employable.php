<?php

namespace App\Contracts;

use Illuminate\Support\Carbon;

interface Employable
{
    public function getKey();

    public function getMorphClass();

    public function getEmployeeName(): string;

    public function getMonthlySalary(): float;

    public function getWorkingDaysBasis(): int;

    public function getMaxLoanLimit(): float;

    public function getAnnualLeaveAllowance(): int;

    public function usesSplitPayout(): bool;

    public function getEmploymentStartDate(): ?Carbon;

    public function getEmploymentEndDate(): ?Carbon;

    public function getEmployableLabel(): string;
}
