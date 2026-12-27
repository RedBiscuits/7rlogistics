<?php

namespace App\Filament\Hr\RelationManagers;

use App\Actions\Hr\FinalizePayrollMonthAction;
use App\Contracts\Employable;
use App\Enums\HrPayrollStatus;
use App\Models\HrPayroll;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PayrollsRelationManager extends RelationManager
{
    protected static string $relationship = 'hrPayrolls';

    protected static ?string $title = 'Payroll History';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('year', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('period_label')->label('Period'),
                Tables\Columns\TextColumn::make('base_salary')->label('Base')->money('EGP'),
                Tables\Columns\TextColumn::make('overtime_pay')->label('Overtime')->money('EGP'),
                Tables\Columns\TextColumn::make('allowances_total')->label('Allowances')->money('EGP'),
                Tables\Columns\TextColumn::make('trip_bonuses_total')->label('Trip Bonus')->money('EGP'),
                Tables\Columns\TextColumn::make('net_pay')->label('Net Pay')->money('EGP')->weight('bold'),
                Tables\Columns\TextColumn::make('first_payout_70')->label('End of Month (70%/100%)')->money('EGP'),
                Tables\Columns\TextColumn::make('second_payout_30')->label('10th (30%)')->money('EGP'),
                Tables\Columns\TextColumn::make('next_carryover')->label('Neg. Carryover')->money('EGP'),
                Tables\Columns\TextColumn::make('status')->badge(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('generate_month')
                    ->label('Generate / Refresh Month')
                    ->icon('heroicon-o-calculator')
                    ->form([
                        Forms\Components\Select::make('year')
                            ->options(collect(range(now()->year + 1, 2024))->mapWithKeys(fn ($y) => [$y => (string) $y]))
                            ->default(now()->year)
                            ->required(),
                        Forms\Components\Select::make('month')
                            ->options(collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => now()->setMonth($m)->format('F')]))
                            ->default(now()->month)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        /** @var Employable $owner */
                        $owner = $this->getOwnerRecord();
                        $payroll = app(FinalizePayrollMonthAction::class)->generateDraft($owner, (int) $data['year'], (int) $data['month']);

                        Notification::make()
                            ->title("Payroll {$payroll->period_label} generated (Net: EGP " . number_format((float) $payroll->net_pay, 2) . ')')
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('lock')
                    ->label('Lock')
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (HrPayroll $record): bool => $record->status === HrPayrollStatus::DRAFT)
                    ->action(function (HrPayroll $record): void {
                        app(FinalizePayrollMonthAction::class)->lock($record, auth()->id());
                        Notification::make()->title("Payroll {$record->period_label} locked")->success()->send();
                    }),
            ]);
    }
}
