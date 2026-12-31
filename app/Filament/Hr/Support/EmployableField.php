<?php

namespace App\Filament\Hr\Support;

use App\Domain\Hr\DTOs\PeriodScope;
use App\Enums\PeriodType;
use App\Models\Driver;
use App\Models\StaffMember;
use Filament\Forms\Components\MorphToSelect;

class EmployableField
{
    public static function make(string $label = 'Employee'): MorphToSelect
    {
        return MorphToSelect::make('employable')
            ->label($label)
            ->types([
                MorphToSelect\Type::make(Driver::class)
                    ->titleAttribute('name')
                    ->label('Driver'),
                MorphToSelect\Type::make(StaffMember::class)
                    ->titleAttribute('name')
                    ->label('Staff Member'),
            ])
            ->searchable()
            ->preload()
            ->required();
    }

    public static function resolvePeriodFromFilters(?array $filters): PeriodScope
    {
        $type = $filters['period_type'] ?? PeriodType::MONTH->value;
        $year = (int) ($filters['year'] ?? now()->year);
        $month = (int) ($filters['month'] ?? now()->month);
        $quarter = (int) ($filters['quarter'] ?? ceil(now()->month / 3));

        return match ($type) {
            PeriodType::QUARTER->value => PeriodScope::forQuarter($year, $quarter),
            PeriodType::YEAR->value => PeriodScope::forYear($year),
            PeriodType::ALL_TIME->value => PeriodScope::allTime(),
            PeriodType::CUSTOM->value => ($filters['from_date'] ?? null) && ($filters['to_date'] ?? null)
                ? PeriodScope::custom($filters['from_date'], $filters['to_date'])
                : PeriodScope::forMonth($year, $month),
            default => PeriodScope::forMonth($year, $month),
        };
    }
}
