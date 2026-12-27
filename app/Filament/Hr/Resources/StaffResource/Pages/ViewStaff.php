<?php

namespace App\Filament\Hr\Resources\StaffResource\Pages;

use App\Domain\Hr\DTOs\PeriodScope;
use App\Domain\Hr\Payroll\PayrollCalculator;
use App\Filament\Hr\Resources\StaffResource;
use App\Models\StaffMember;
use Filament\Actions;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewStaff extends ViewRecord
{
    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\EditAction::make()];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Staff Compensation & Current Month Preview (100% Payout)')
                ->schema([
                    TextEntry::make('name'),
                    TextEntry::make('department')->placeholder('—'),
                    TextEntry::make('job_title')->label('Job Title')->placeholder('—'),
                    TextEntry::make('salary')->label('Monthly Salary')->money('EGP'),
                    TextEntry::make('employment_start_date')->label('Start Date')->date('Y-m-d')->placeholder('—'),
                    TextEntry::make('tenure_label')->label('Tenure'),
                    TextEntry::make('annual_leave_summary')
                        ->label('Annual Leaves Remaining (' . now()->year . ')')
                        ->state(fn (StaffMember $r) => $r->getRemainingLeaveDays() . ' / ' . $r->getAnnualLeaveAllowance() . ' days'),
                    TextEntry::make('loan_summary')
                        ->label('Loans (Remaining / Max)')
                        ->state(fn (StaffMember $r) => 'EGP ' . number_format($r->active_loans_remaining, 2) . ' / EGP ' . number_format($r->getMaxLoanLimit(), 2)),
                    TextEntry::make('live_net_pay')
                        ->label('Est. Net Pay (' . now()->format('F Y') . ')')
                        ->state(function (StaffMember $r): string {
                            $b = app(PayrollCalculator::class)->calculate($r, PeriodScope::forMonth(now()->year, now()->month));

                            return 'EGP ' . number_format($b->netPay, 2);
                        })
                        ->badge()
                        ->color('success'),
                ])
                ->columns(3),
        ]);
    }
}
