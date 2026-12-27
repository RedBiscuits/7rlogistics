@php
    /** @var \App\Models\Driver $driver */
    /** @var \App\Domain\Hr\DTOs\PayrollBreakdownDTO $breakdown */
    $years = range(now()->year + 1, 2024);
    $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => now()->setMonth($m)->format('F')]);
@endphp

<div class="space-y-4">
    {{-- Period Selector --}}
    <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 shadow-sm">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Period Scope</label>
                <select wire:model.live="periodType" class="fi-select-input rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                    @foreach (\App\Enums\PeriodType::options() as $val => $lbl)
                        <option value="{{ $val }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            @if (in_array($this->periodType, ['month', 'quarter', 'year']))
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Year</label>
                    <select wire:model.live="periodYear" class="fi-select-input rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                        @foreach ($years as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($this->periodType === 'month')
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Month</label>
                    <select wire:model.live="periodMonth" class="fi-select-input rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                        @foreach ($months as $m => $mName)
                            <option value="{{ $m }}">{{ $mName }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($this->periodType === 'quarter')
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Quarter</label>
                    <select wire:model.live="periodQuarter" class="fi-select-input rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                        <option value="1">Q1</option>
                        <option value="2">Q2</option>
                        <option value="3">Q3</option>
                        <option value="4">Q4</option>
                    </select>
                </div>
            @endif

            @if ($this->periodType === 'custom')
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">From</label>
                    <input type="date" wire:model.live="fromDate" class="fi-input rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">To</label>
                    <input type="date" wire:model.live="toDate" class="fi-input rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm" />
                </div>
            @endif

            <div class="ms-auto text-right">
                <span class="text-xs text-gray-500 dark:text-gray-400">Active Period</span>
                <div class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">{{ $breakdown->periodLabel }}</div>
            </div>
        </div>
    </div>

    {{-- Top KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs text-gray-500">Working / Missing / PTO</div>
            <div class="text-lg font-bold mt-1">{{ $breakdown->workingDays }}d / {{ $breakdown->missingDays }}d / {{ $breakdown->ptoDays }}d</div>
            <div class="text-xs text-gray-500">Double Days: {{ $breakdown->doublePayDays }}</div>
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs text-gray-500">Total Hours / Overtime</div>
            <div class="text-lg font-bold mt-1">{{ number_format($breakdown->totalHours, 2) }}h / {{ number_format($breakdown->overtimeHours, 2) }}h</div>
            <div class="text-xs text-gray-500">Rate: EGP {{ number_format($breakdown->hourlyRate, 2) }}/hr</div>
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs text-gray-500">Delivered Shipments</div>
            <div class="text-lg font-bold mt-1">{{ $breakdown->deliveredShipmentsCount }}</div>
            <div class="text-xs text-gray-500">Allow: EGP {{ number_format($breakdown->allowancesTotal, 2) }} · Bonus: EGP {{ number_format($breakdown->tripBonusesTotal, 2) }}</div>
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs text-gray-500">Net Payroll</div>
            <div class="text-lg font-bold mt-1 {{ $breakdown->netPay < 0 ? 'text-danger-600' : 'text-success-600' }}">
                EGP {{ number_format($breakdown->netPay, 2) }}
            </div>
            <div class="text-xs text-gray-500">70%: {{ number_format($breakdown->firstPayout70, 2) }} · 30%: {{ number_format($breakdown->secondPayout30, 2) }}</div>
        </div>
    </div>

    {{-- Loans, PTO & Full Breakdown --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 space-y-1 text-sm">
            <div class="font-semibold mb-2">Earnings Breakdown</div>
            <div class="flex justify-between"><span>Base Salary (26d)</span><span>EGP {{ number_format($breakdown->baseSalary, 2) }}</span></div>
            <div class="flex justify-between"><span>Overtime Pay</span><span>EGP {{ number_format($breakdown->overtimePay, 2) }}</span></div>
            <div class="flex justify-between"><span>Double-Paid Days</span><span>EGP {{ number_format($breakdown->doublePayAmount, 2) }}</span></div>
            <div class="flex justify-between"><span>Destination Allowances</span><span>EGP {{ number_format($breakdown->allowancesTotal, 2) }}</span></div>
            <div class="flex justify-between"><span>Trip Bonuses</span><span>EGP {{ number_format($breakdown->tripBonusesTotal, 2) }}</span></div>
            <div class="flex justify-between"><span>Positive Adjustments</span><span>EGP {{ number_format($breakdown->positiveAdjustments, 2) }}</span></div>
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 space-y-1 text-sm">
            <div class="font-semibold mb-2">Deductions & Carryover</div>
            <div class="flex justify-between"><span>Missing Days</span><span class="text-danger-600">-EGP {{ number_format($breakdown->missingDayDeductions, 2) }}</span></div>
            <div class="flex justify-between"><span>Negative Adjustments</span><span class="text-danger-600">-EGP {{ number_format($breakdown->negativeAdjustments, 2) }}</span></div>
            <div class="flex justify-between"><span>Loan Deduction</span><span class="text-danger-600">-EGP {{ number_format($breakdown->loanDeduction, 2) }}</span></div>
            <div class="flex justify-between"><span>Installments</span><span class="text-danger-600">-EGP {{ number_format($breakdown->installmentDeduction, 2) }}</span></div>
            <div class="flex justify-between"><span>Prior Neg. Carryover</span><span class="text-danger-600">-EGP {{ number_format($breakdown->previousCarryover, 2) }}</span></div>
            <div class="flex justify-between font-semibold border-t pt-1 mt-1"><span>Next Neg. Carryover</span><span>EGP {{ number_format($breakdown->nextCarryover, 2) }}</span></div>
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 space-y-1 text-sm">
            <div class="font-semibold mb-2">Loans & Bulk PTO Status</div>
            <div class="flex justify-between"><span>Max Loan Limit</span><span>EGP {{ number_format($driver->getMaxLoanLimit(), 2) }}</span></div>
            <div class="flex justify-between"><span>Active Loans Taken</span><span>EGP {{ number_format($driver->active_loans_taken, 2) }}</span></div>
            <div class="flex justify-between"><span>Loans Remaining</span><span>EGP {{ number_format($driver->active_loans_remaining, 2) }}</span></div>
            <div class="flex justify-between"><span>Loan Capacity Left</span><span class="text-success-600">EGP {{ number_format($driver->remaining_loan_capacity, 2) }}</span></div>
            <div class="flex justify-between border-t pt-1 mt-1"><span>Annual PTO Taken ({{ now()->year }})</span><span>{{ $driver->getUsedLeaveDays() }} / {{ $driver->getAnnualLeaveAllowance() }} days</span></div>
            <div class="flex justify-between font-semibold"><span>PTO Remaining</span><span class="text-indigo-600">{{ $driver->getRemainingLeaveDays() }} days</span></div>
        </div>
    </div>
</div>
