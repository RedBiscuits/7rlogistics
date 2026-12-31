<?php

namespace App\Filament\Hr\Resources;

use App\Enums\LicenseType;
use App\Filament\Hr\RelationManagers\AdjustmentsRelationManager;
use App\Filament\Hr\RelationManagers\AttendancesRelationManager;
use App\Filament\Hr\RelationManagers\CompOffEntriesRelationManager;
use App\Filament\Hr\RelationManagers\InstallmentsRelationManager;
use App\Filament\Hr\RelationManagers\LeavesRelationManager;
use App\Filament\Hr\RelationManagers\LoansRelationManager;
use App\Filament\Hr\RelationManagers\PayrollsRelationManager;
use App\Filament\Hr\Resources\DriverResource\Pages;
use App\Models\Driver;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Drivers HR';

    protected static ?string $navigationLabel = 'Drivers';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Employment & Compensation (26-Day Basis)')
                ->schema([
                    TextInput::make('salary')
                        ->label('Monthly Base Salary (EGP)')
                        ->numeric()
                        ->default(0)
                        ->required()
                        ->helperText('Evaluated against 26 working days (Friday off). Hourly OT rate = Salary / 234.'),

                    DatePicker::make('employment_start_date')
                        ->label('Employment Start Date'),

                    DatePicker::make('employment_end_date')
                        ->label('Employment End Date (Optional)'),

                    TextInput::make('max_loan_limit')
                        ->label('Max Loan Limit (EGP)')
                        ->numeric()
                        ->default(0),

                    TextInput::make('annual_pto_allowance')
                        ->label('Annual PTO Allowance (Days)')
                        ->numeric()
                        ->integer()
                        ->default(21),

                    TextInput::make('comp_off_balance')
                        ->label('Comp-Off Balance (Moved Days Off)')
                        ->numeric()
                        ->integer()
                        ->disabled()
                        ->dehydrated(false),
                ])
                ->columns(3),

            Forms\Components\Section::make('Driver Profile & Licenses')
                ->schema([
                    TextInput::make('name')->required()->minLength(3)->maxLength(255),
                    TextInput::make('code')->required()->maxLength(255),
                    TextInput::make('id_number')->maxLength(255),
                    DatePicker::make('id_expire_date'),
                    TextInput::make('driving_license_number')->maxLength(255),
                    DatePicker::make('driving_license_expire_date'),
                    Select::make('license_type')
                        ->label('License Type')
                        ->options(LicenseType::options())
                        ->searchable()
                        ->nullable(),
                    TextInput::make('car_type')->maxLength(255),
                    TextInput::make('car_license')->maxLength(255),
                    DatePicker::make('car_license_expire_date'),
                    TextInput::make('location')->maxLength(255),
                    TextInput::make('city')->maxLength(255),
                    TextInput::make('contact_number')->tel()->maxLength(255),
                    TextInput::make('contact_number_2')->tel()->maxLength(255),
                    TextInput::make('contact_number_3')->tel()->maxLength(255),
                    SpatieMediaLibraryFileUpload::make('profile_photo')
                        ->collection('profile_photo')
                        ->label('Avatar / Profile Photo')
                        ->image()
                        ->downloadable()
                        ->openable()
                        ->previewable(),
                    SpatieMediaLibraryFileUpload::make('attachments')
                        ->collection('attachments')
                        ->label('Attachments')
                        ->multiple()
                        ->maxFiles(5)
                        ->downloadable()
                        ->openable()
                        ->columnSpanFull(),
                ])
                ->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('avatar')
                    ->label('Avatar')
                    ->collection('profile_photo')
                    ->circular()
                    ->size(40),
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('salary')->label('Salary')->money('EGP')->sortable(),
                TextColumn::make('employment_start_date')->label('Start Date')->date('Y-m-d')->sortable()->placeholder('—'),
                TextColumn::make('tenure_label')->label('Tenure'),
                TextColumn::make('license_type')->label('License')->badge()->color('info')->sortable()->placeholder('—'),
                TextColumn::make('driving_license_expire_date')->label('License Exp.')->date('Y-m-d')->sortable()->placeholder('—'),
                TextColumn::make('comp_off_balance')->label('Comp-Off')->badge()->color('warning')->sortable(),
                TextColumn::make('city')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('contact_number')->searchable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('license_type')
                    ->label('License Type')
                    ->options(LicenseType::options()),
                Tables\Filters\SelectFilter::make('employment_status')
                    ->label('Employment Status')
                    ->options([
                        'active' => 'Active',
                        'ended' => 'Ended',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'active' => $query->where(fn (Builder $q) => $q->whereNull('employment_end_date')->orWhereDate('employment_end_date', '>=', now())),
                            'ended' => $query->whereNotNull('employment_end_date')->whereDate('employment_end_date', '<', now()),
                            default => $query,
                        };
                    }),
                Tables\Filters\Filter::make('license_expiring_soon')
                    ->label('License Expiring (≤30d)')
                    ->query(fn (Builder $q) => $q->whereNotNull('driving_license_expire_date')->whereDate('driving_license_expire_date', '<=', now()->addDays(30))),
                Tables\Filters\Filter::make('has_salary')
                    ->label('Has Salary Set')
                    ->query(fn (Builder $q) => $q->where('salary', '>', 0)),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Analytics & Payroll'),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AttendancesRelationManager::class,
            AdjustmentsRelationManager::class,
            LeavesRelationManager::class,
            CompOffEntriesRelationManager::class,
            LoansRelationManager::class,
            InstallmentsRelationManager::class,
            PayrollsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDrivers::route('/'),
            'create' => Pages\CreateDriver::route('/create'),
            'view' => Pages\ViewDriver::route('/{record}'),
            'edit' => Pages\EditDriver::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }
}
