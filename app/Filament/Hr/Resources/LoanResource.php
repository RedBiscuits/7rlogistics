<?php

namespace App\Filament\Hr\Resources;

use App\Filament\Hr\Resources\LoanResource\Pages;
use App\Filament\Hr\Support\EmployableField;
use App\Models\Driver;
use App\Models\HrLoan;
use App\Models\StaffMember;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LoanResource extends Resource
{
    protected static ?string $model = HrLoan::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Payroll & Finance';

    protected static ?string $navigationLabel = 'Loans';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            EmployableField::make('Employee (Driver or Staff)')->columnSpanFull(),
            Forms\Components\TextInput::make('amount')->label('Loan Amount (EGP)')->numeric()->minValue(1)->required(),
            Forms\Components\TextInput::make('remaining_amount')->label('Remaining Balance (EGP)')->numeric()->helperText('Defaults to Loan Amount on create.'),
            Forms\Components\TextInput::make('monthly_deduction')->label('Monthly Deduction (EGP)')->numeric()->nullable()->helperText('Leave empty to deduct full remaining on next payroll.'),
            Forms\Components\DatePicker::make('issued_date')->default(now())->required(),
            Forms\Components\Select::make('status')->options(['active' => 'Active', 'paid' => 'Paid', 'cancelled' => 'Cancelled'])->default('active')->required(),
            Forms\Components\Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('employable'))
            ->defaultSort('issued_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('issued_date')->date('Y-m-d')->sortable(),
                Tables\Columns\TextColumn::make('employable_type')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === Driver::class ? 'Driver' : 'Staff'),
                Tables\Columns\TextColumn::make('employable_name')
                    ->label('Employee')
                    ->getStateUsing(fn (HrLoan $record): string => $record->employable?->name ?? '—'),
                Tables\Columns\TextColumn::make('amount')->label('Taken')->money('EGP')->sortable(),
                Tables\Columns\TextColumn::make('remaining_amount')->label('Remaining')->money('EGP')->sortable(),
                Tables\Columns\TextColumn::make('monthly_deduction')->label('Monthly Deduction')->money('EGP')->placeholder('Full'),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $s) => match ($s) {
                    'active' => 'warning',
                    'paid' => 'success',
                    default => 'gray',
                }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('employable_type')->label('Employee Type')->options([
                    Driver::class => 'Drivers',
                    StaffMember::class => 'Staff',
                ]),
                Tables\Filters\SelectFilter::make('status')->options(['active' => 'Active', 'paid' => 'Paid', 'cancelled' => 'Cancelled']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageLoans::route('/'),
        ];
    }
}
