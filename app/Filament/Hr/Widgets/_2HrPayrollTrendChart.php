<?php

namespace App\Filament\Hr\Widgets;

use App\Models\Driver;
use App\Models\HrPayroll;
use App\Models\StaffMember;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class _2HrPayrollTrendChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Monthly Net Payroll Trend (Drivers vs. Staff)';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $year = (int) ($this->filters['year'] ?? now()->year);

        $rows = HrPayroll::query()
            ->selectRaw('month, employable_type, SUM(net_pay) as total_net')
            ->where('year', $year)
            ->groupBy('month', 'employable_type')
            ->get();

        $labels = [];
        $driverData = [];
        $staffData = [];

        for ($m = 1; $m <= 12; $m++) {
            $labels[] = now()->setMonth($m)->format('M');
            $driverData[] = round((float) ($rows->firstWhere(fn ($r) => (int) $r->month === $m && $r->employable_type === Driver::class)?->total_net ?? 0), 2);
            $staffData[] = round((float) ($rows->firstWhere(fn ($r) => (int) $r->month === $m && $r->employable_type === StaffMember::class)?->total_net ?? 0), 2);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Drivers Net Payroll (EGP)',
                    'data' => $driverData,
                    'borderColor' => '#4f46e5',
                    'backgroundColor' => 'rgba(79, 70, 229, 0.15)',
                ],
                [
                    'label' => 'Staff Net Payroll (EGP)',
                    'data' => $staffData,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
