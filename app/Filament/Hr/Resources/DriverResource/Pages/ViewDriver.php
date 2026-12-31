<?php

namespace App\Filament\Hr\Resources\DriverResource\Pages;

use App\Domain\Hr\DTOs\PayrollBreakdownDTO;
use App\Domain\Hr\Payroll\PayrollCalculator;
use App\Enums\PeriodType;
use App\Filament\Hr\Resources\DriverResource;
use App\Filament\Hr\Support\EmployableField;
use App\Models\Driver;
use Filament\Actions;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewDriver extends ViewRecord
{
    protected static string $resource = DriverResource::class;

    public string $periodType = PeriodType::MONTH->value;

    public int $periodYear;

    public int $periodMonth;

    public int $periodQuarter;

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public function mount(int|string $record): void
    {
        $this->periodYear = now()->year;
        $this->periodMonth = now()->month;
        $this->periodQuarter = (int) ceil(now()->month / 3);
        parent::mount($record);
    }

    public function getPayrollBreakdown(): PayrollBreakdownDTO
    {
        /** @var Driver $driver */
        $driver = $this->getRecord();
        $scope = EmployableField::resolvePeriodFromFilters([
            'period_type' => $this->periodType,
            'year' => $this->periodYear,
            'month' => $this->periodMonth,
            'quarter' => $this->periodQuarter,
            'from_date' => $this->fromDate,
            'to_date' => $this->toDate,
        ]);

        return app(PayrollCalculator::class)->calculate($driver, $scope);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            ViewEntry::make('period_analytics')
                ->view('filament.hr.driver-analytics-summary')
                ->viewData(fn () => [
                    'driver' => $this->getRecord(),
                    'breakdown' => $this->getPayrollBreakdown(),
                ])
                ->columnSpanFull(),

            Section::make('Employment & Profile Details')
                ->schema([
                    TextEntry::make('name')->label('Driver Name'),
                    TextEntry::make('code')->label('Code'),
                    TextEntry::make('salary')->label('Monthly Salary')->money('EGP'),
                    TextEntry::make('employment_start_date')->label('Start Date')->date('Y-m-d')->placeholder('Not set'),
                    TextEntry::make('employment_end_date')->label('End Date')->date('Y-m-d')->placeholder('Active'),
                    TextEntry::make('tenure_label')->label('Tenure'),
                    TextEntry::make('license_type')->label('License Type')->badge(),
                    TextEntry::make('driving_license_expire_date')->label('License Expiry')->date('Y-m-d')->placeholder('—'),
                    TextEntry::make('comp_off_balance')->label('Comp-Off Balance')->badge()->color('warning'),
                ])
                ->columns(3)
                ->collapsible(),
        ]);
    }
}
