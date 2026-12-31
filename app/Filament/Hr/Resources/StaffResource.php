<?php

namespace App\Filament\Hr\Resources;

use App\Filament\Hr\RelationManagers\AdjustmentsRelationManager;
use App\Filament\Hr\RelationManagers\InstallmentsRelationManager;
use App\Filament\Hr\RelationManagers\LeavesRelationManager;
use App\Filament\Hr\RelationManagers\LoansRelationManager;
use App\Filament\Hr\RelationManagers\PayrollsRelationManager;
use App\Filament\Hr\Resources\StaffResource\Pages;
use App\Models\StaffMember;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class StaffResource extends Resource
{
    protected static ?string $model = StaffMember::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Staff HR';

    protected static ?string $navigationLabel = 'Staff Members';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Staff Profile')
                ->schema([
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('code')->unique(ignoreRecord: true)->maxLength(64),
                    Forms\Components\Select::make('user_id')
                        ->label('Linked Portal Account (Optional)')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Forms\Components\TextInput::make('department')->maxLength(120),
                    Forms\Components\TextInput::make('job_title')->maxLength(120),
                    Forms\Components\Select::make('contract_type')
                        ->options([
                            'Full-Time' => 'Full-Time',
                            'Part-Time' => 'Part-Time',
                            'Contract' => 'Contract',
                        ])
                        ->default('Full-Time')
                        ->required(),
                    Forms\Components\TextInput::make('phone')->tel()->maxLength(64),
                    Forms\Components\TextInput::make('email')->email()->maxLength(255),
                    Forms\Components\Toggle::make('is_active')->default(true),
                ])
                ->columns(3),

            Forms\Components\Section::make('Compensation & Annual Leaves (100% Monthly Payout)')
                ->schema([
                    Forms\Components\TextInput::make('salary')
                        ->label('Monthly Salary (EGP)')
                        ->numeric()
                        ->default(0)
                        ->required()
                        ->helperText('30-day salaried basis. 100% month-end payout (no 70/30 split).'),
                    Forms\Components\DatePicker::make('employment_start_date')->label('Start Date'),
                    Forms\Components\DatePicker::make('employment_end_date')->label('End Date (Optional)'),
                    Forms\Components\TextInput::make('max_loan_limit')->label('Max Loan Limit (EGP)')->numeric()->default(0),
                    Forms\Components\TextInput::make('annual_leave_allowance')->label('Annual Leave Balance (Days)')->numeric()->integer()->default(21),
                    Forms\Components\Textarea::make('notes')->rows(2)->columnSpanFull(),
                ])
                ->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->searchable()->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('department')->searchable()->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('job_title')->label('Job Title')->searchable()->placeholder('—'),
                Tables\Columns\TextColumn::make('salary')->money('EGP')->sortable(),
                Tables\Columns\TextColumn::make('employment_start_date')->label('Start Date')->date('Y-m-d')->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('tenure_label')->label('Tenure'),
                Tables\Columns\TextColumn::make('remaining_leaves')
                    ->label('Annual Leave Left')
                    ->getStateUsing(fn (StaffMember $r) => $r->getRemainingLeaveDays() . ' / ' . $r->getAnnualLeaveAllowance() . ' d'),
                Tables\Columns\IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Active'),
                Tables\Filters\SelectFilter::make('contract_type')->options([
                    'Full-Time' => 'Full-Time',
                    'Part-Time' => 'Part-Time',
                    'Contract' => 'Contract',
                ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Details & Payroll'),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AdjustmentsRelationManager::class,
            LeavesRelationManager::class,
            LoansRelationManager::class,
            InstallmentsRelationManager::class,
            PayrollsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStaff::route('/'),
            'create' => Pages\CreateStaff::route('/create'),
            'view' => Pages\ViewStaff::route('/{record}'),
            'edit' => Pages\EditStaff::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }
}
