<?php

namespace App\Filament\Hr\Pages;

use App\Enums\PeriodType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationGroup = 'HR Overview';

    protected static ?string $title = 'HR System Dashboard';

    public function filtersForm(Form $form): Form
    {
        $years = [];
        for ($y = now()->year + 1; $y >= 2024; $y--) {
            $years[$y] = (string) $y;
        }

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = now()->setMonth($m)->format('F');
        }

        return $form
            ->schema([
                Section::make()
                    ->schema([
                        Select::make('period_type')
                            ->label('Period Scope')
                            ->options(PeriodType::options())
                            ->default(PeriodType::MONTH->value)
                            ->live(),

                        Select::make('year')
                            ->label('Year')
                            ->options($years)
                            ->default(now()->year)
                            ->visible(fn (Get $get): bool => in_array($get('period_type'), [
                                PeriodType::MONTH->value,
                                PeriodType::QUARTER->value,
                                PeriodType::YEAR->value,
                                null,
                            ], true)),

                        Select::make('month')
                            ->label('Month')
                            ->options($months)
                            ->default(now()->month)
                            ->visible(fn (Get $get): bool => in_array($get('period_type'), [PeriodType::MONTH->value, null], true)),

                        Select::make('quarter')
                            ->label('Quarter')
                            ->options([1 => 'Q1 (Jan–Mar)', 2 => 'Q2 (Apr–Jun)', 3 => 'Q3 (Jul–Sep)', 4 => 'Q4 (Oct–Dec)'])
                            ->default((int) ceil(now()->month / 3))
                            ->visible(fn (Get $get): bool => $get('period_type') === PeriodType::QUARTER->value),

                        DatePicker::make('from_date')
                            ->label('From')
                            ->visible(fn (Get $get): bool => $get('period_type') === PeriodType::CUSTOM->value),

                        DatePicker::make('to_date')
                            ->label('To')
                            ->visible(fn (Get $get): bool => $get('period_type') === PeriodType::CUSTOM->value),
                    ])
                    ->columns(4),
            ]);
    }
}
