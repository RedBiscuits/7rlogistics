<?php

namespace App\Filament\Hr\Resources;

use App\Actions\Hr\FinalizePayrollMonthAction;
use App\Enums\HrPayrollStatus;
use App\Filament\Hr\Resources\PayrollResource\Pages;
use App\Models\Driver;
use App\Models\HrPayroll;
use App\Models\StaffMember;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PayrollResource extends Resource
{
    protected static ?string $model = HrPayroll::class;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationGroup = 'Payroll & Finance';

    protected static ?string $navigationLabel = 'Monthly Payrolls';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('employable'))
            ->defaultSort('year', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('period_label')->label('Period')->sortable(['year', 'month']),
                Tables\Columns\TextColumn::make('employable_type')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === Driver::class ? 'Driver (70/30)' : 'Staff (100%)')
                    ->color(fn (string $state) => $state === Driver::class ? 'info' : 'primary'),
                Tables\Columns\TextColumn::make('employable_name')
                    ->label('Employee')
                    ->getStateUsing(fn (HrPayroll $record): string => $record->employable?->name ?? '—'),
                Tables\Columns\TextColumn::make('working_days')->label('Work d')->toggleable(),
                Tables\Columns\TextColumn::make('missing_days')->label('Miss d')->toggleable(),
                Tables\Columns\TextColumn::make('overtime_pay')->label('OT Pay')->money('EGP')->toggleable(),
                Tables\Columns\TextColumn::make('allowances_total')->label('Allowances')->money('EGP')->toggleable(),
                Tables\Columns\TextColumn::make('trip_bonuses_total')->label('Trip Bonus')->money('EGP')->toggleable(),
                Tables\Columns\TextColumn::make('net_pay')->label('Net Pay')->money('EGP')->weight('bold')->sortable(),
                Tables\Columns\TextColumn::make('first_payout_70')->label('End-Month (70%/100%)')->money('EGP'),
                Tables\Columns\TextColumn::make('second_payout_30')->label('10th Payout (30%)')->money('EGP'),
                Tables\Columns\TextColumn::make('next_carryover')->label('Neg. Rollover')->money('EGP')->toggleable(),
                Tables\Columns\TextColumn::make('status')->badge(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('employable_type')->label('Employee Type')->options([
                    Driver::class => 'Drivers',
                    StaffMember::class => 'Staff',
                ]),
                Tables\Filters\SelectFilter::make('year')
                    ->options(collect(range(now()->year + 1, 2024))->mapWithKeys(fn ($y) => [$y => (string) $y])),
                Tables\Filters\SelectFilter::make('month')
                    ->options(collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => now()->setMonth($m)->format('F')])),
                Tables\Filters\SelectFilter::make('status')->options(HrPayrollStatus::class),
            ])
            ->headerActions([
                Tables\Actions\Action::make('run_monthly_payroll')
                    ->label('Generate / Refresh Monthly Payroll')
                    ->icon('heroicon-o-play')
                    ->form([
                        Forms\Components\Select::make('year')
                            ->options(collect(range(now()->year + 1, 2024))->mapWithKeys(fn ($y) => [$y => (string) $y]))
                            ->default(now()->year)
                            ->required(),
                        Forms\Components\Select::make('month')
                            ->options(collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => now()->setMonth($m)->format('F')]))
                            ->default(now()->month)
                            ->required(),
                        Forms\Components\Select::make('scope')
                            ->options([
                                'all' => 'All Drivers & Staff',
                                'drivers' => 'Drivers Only',
                                'staff' => 'Staff Only',
                            ])
                            ->default('all')
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $finalizer = app(FinalizePayrollMonthAction::class);
                        $year = (int) $data['year'];
                        $month = (int) $data['month'];
                        $count = 0;

                        if (in_array($data['scope'], ['all', 'drivers'], true)) {
                            Driver::where('salary', '>', 0)->chunk(100, function ($drivers) use ($finalizer, $year, $month, &$count) {
                                foreach ($drivers as $driver) {
                                    $finalizer->generateDraft($driver, $year, $month);
                                    $count++;
                                }
                            });
                        }

                        if (in_array($data['scope'], ['all', 'staff'], true)) {
                            StaffMember::where('is_active', true)->where('salary', '>', 0)->chunk(100, function ($staffList) use ($finalizer, $year, $month, &$count) {
                                foreach ($staffList as $staff) {
                                    $finalizer->generateDraft($staff, $year, $month);
                                    $count++;
                                }
                            });
                        }

                        Notification::make()
                            ->title("Generated / refreshed {$count} payroll drafts for " . sprintf('%04d-%02d', $year, $month))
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
                    ->visible(fn (HrPayroll $r): bool => $r->status === HrPayrollStatus::DRAFT)
                    ->action(function (HrPayroll $r): void {
                        app(FinalizePayrollMonthAction::class)->lock($r, auth()->id());
                        Notification::make()->title("Locked payroll #{$r->id}")->success()->send();
                    }),
                Tables\Actions\Action::make('mark_first_paid')
                    ->label('Mark End-Month Paid')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (HrPayroll $r): bool => $r->status === HrPayrollStatus::LOCKED && $r->first_payout_paid_at === null)
                    ->action(function (HrPayroll $r): void {
                        $r->first_payout_paid_at = now();
                        if ((float) $r->second_payout_30 <= 0 || $r->second_payout_paid_at !== null) {
                            $r->status = HrPayrollStatus::PAID;
                        }
                        $r->save();
                        Notification::make()->title('End-of-month payout marked paid')->success()->send();
                    }),
                Tables\Actions\Action::make('mark_second_paid')
                    ->label('Mark 10th (30%) Paid')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (HrPayroll $r): bool => $r->status === HrPayrollStatus::LOCKED && (float) $r->second_payout_30 > 0 && $r->second_payout_paid_at === null)
                    ->action(function (HrPayroll $r): void {
                        $r->second_payout_paid_at = now();
                        if ($r->first_payout_paid_at !== null) {
                            $r->status = HrPayrollStatus::PAID;
                        }
                        $r->save();
                        Notification::make()->title('10th-of-month 30% payout marked paid')->success()->send();
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePayrolls::route('/'),
        ];
    }
}
