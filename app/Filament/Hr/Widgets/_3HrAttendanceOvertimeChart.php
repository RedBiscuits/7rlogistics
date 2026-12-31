<?php

namespace App\Filament\Hr\Widgets;

use App\Models\DriverAttendance;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class _3HrAttendanceOvertimeChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Driver Working Hours & Overtime Trend';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $year = (int) ($this->filters['year'] ?? now()->year);

        $rows = DriverAttendance::query()
            ->selectRaw('MONTH(date) as m, SUM(COALESCE(hours_worked, 0)) as total_hrs, SUM(GREATEST(COALESCE(hours_worked, 0) - 9, 0)) as ot_hrs')
            ->whereYear('date', $year)
            ->groupByRaw('MONTH(date)')
            ->get()
            ->keyBy('m');

        $labels = [];
        $totalHrs = [];
        $otHrs = [];

        for ($m = 1; $m <= 12; $m++) {
            $labels[] = now()->setMonth($m)->format('M');
            $totalHrs[] = round((float) ($rows[$m]->total_hrs ?? 0), 2);
            $otHrs[] = round((float) ($rows[$m]->ot_hrs ?? 0), 2);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Worked Hours',
                    'data' => $totalHrs,
                    'backgroundColor' => 'rgba(59, 130, 246, 0.65)',
                ],
                [
                    'label' => 'Overtime Hours (>9h)',
                    'data' => $otHrs,
                    'backgroundColor' => 'rgba(245, 158, 11, 0.85)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
