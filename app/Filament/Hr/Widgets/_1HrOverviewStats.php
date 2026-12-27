<?php

namespace App\Filament\Hr\Widgets;

use App\Enums\HrPayrollStatus;
use App\Filament\Hr\Support\EmployableField;
use App\Models\Driver;
use App\Models\DriverAttendance;
use App\Models\HrInstallment;
use App\Models\HrLoan;
use App\Models\HrPayroll;
use App\Models\StaffMember;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class _1HrOverviewStats extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $period = EmployableField::resolvePeriodFromFilters($this->filters);

        $driversCount = Driver::count();
        $staffCount = StaffMember::where('is_active', true)->count();

        $payrollQuery = HrPayroll::query();
        if ($period->start && $period->end) {
            $startYm = ($period->start->year * 100) + $period->start->month;
            $endYm = ($period->end->year * 100) + $period->end->month;
            $payrollQuery->whereRaw('(year * 100 + month) BETWEEN ? AND ?', [$startYm, $endYm]);
        }

        $totalNetPayroll = (float) (clone $payrollQuery)->sum('net_pay');
        $totalOvertimePay = (float) (clone $payrollQuery)->sum('overtime_pay');
        $totalAllowances = (float) (clone $payrollQuery)->sum('allowances_total')
            + (float) (clone $payrollQuery)->sum('trip_bonuses_total');
        $pendingPayrolls = (clone $payrollQuery)->where('status', '!=', HrPayrollStatus::PAID)->count();

        $activeLoansRemaining = (float) HrLoan::where('status', 'active')->sum('remaining_amount');
        $activeInstallmentsMonthly = (float) HrInstallment::where('status', 'active')
            ->where('remaining_months', '>', 0)
            ->sum('per_month_deduction');

        $attQuery = DriverAttendance::query();
        if ($period->start && $period->end) {
            $attQuery->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()]);
        }
        $shiftsCount = (clone $attQuery)->count();
        $flaggedShifts = (clone $attQuery)->where(function ($q) {
            $q->where('is_flagged_long_shift', true)
                ->orWhere(fn ($open) => $open->whereNull('check_out_at')->where('check_in_at', '<=', now()->subHours(16)));
        })->count();

        $expiringLicenses = Driver::whereNotNull('driving_license_expire_date')
            ->whereDate('driving_license_expire_date', '<=', now()->addDays(30))
            ->count();

        return [
            Stat::make('Active Workforce', ($driversCount + $staffCount))
                ->description("{$driversCount} Drivers · {$staffCount} Staff")
                ->icon('heroicon-o-users')
                ->color('primary'),

            Stat::make("Payroll Net ({$period->label})", 'EGP ' . number_format($totalNetPayroll, 2))
                ->description("{$pendingPayrolls} unpaid / draft payroll records")
                ->icon('heroicon-o-banknotes')
                ->color('success'),

            Stat::make('OT + Allowances & Bonuses', 'EGP ' . number_format($totalOvertimePay + $totalAllowances, 2))
                ->description('OT: ' . number_format($totalOvertimePay, 0) . ' · Allow/Trip: ' . number_format($totalAllowances, 0))
                ->icon('heroicon-o-sparkles')
                ->color('info'),

            Stat::make('Active Loans & Installments', 'EGP ' . number_format($activeLoansRemaining, 2))
                ->description('Monthly installments: EGP ' . number_format($activeInstallmentsMonthly, 2))
                ->icon('heroicon-o-credit-card')
                ->color('warning'),

            Stat::make("Attendance Shifts ({$period->label})", $shiftsCount)
                ->description($flaggedShifts > 0 ? "{$flaggedShifts} flagged (>16h) for HR review" : 'No >16h review alerts')
                ->icon('heroicon-o-clock')
                ->color($flaggedShifts > 0 ? 'danger' : 'success'),

            Stat::make('Expiring Licenses (≤30d)', $expiringLicenses)
                ->description('Drivers needing license renewal')
                ->icon('heroicon-o-exclamation-triangle')
                ->color($expiringLicenses > 0 ? 'danger' : 'success'),
        ];
    }
}
