<?php

namespace App\Filament\Client\Resources;

use App\Filament\Client\Resources\DriverResource\Pages;
use App\Models\Driver;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Freight management';

    protected static ?string $navigationLabel = 'Drivers';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->company_id !== null;
    }

    public static function canView(Model $record): bool
    {
        $companyId = auth()->user()?->company_id;
        if (! $companyId || ! $record instanceof Driver) {
            return false;
        }

        return $record->permittedCompanies()->where('companies.id', $companyId)->exists();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Driver Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Driver Name')
                            ->disabled(),

                        Forms\Components\TextInput::make('license_type')
                            ->label('License Type')
                            ->disabled(),

                        Forms\Components\TextInput::make('driving_license_number')
                            ->label('Driving License Number')
                            ->disabled(),

                        Forms\Components\DatePicker::make('driving_license_expire_date')
                            ->label('License Expiry Date')
                            ->disabled(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Driver Attachments & License Documents')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('license_front')
                            ->collection('license_front')
                            ->label('License Front')
                            ->downloadable()
                            ->openable()
                            ->previewable()
                            ->image()
                            ->disabled()
                            ->deletable(false),

                        SpatieMediaLibraryFileUpload::make('license_back')
                            ->collection('license_back')
                            ->label('License Back')
                            ->downloadable()
                            ->openable()
                            ->previewable()
                            ->image()
                            ->disabled()
                            ->deletable(false),

                        SpatieMediaLibraryFileUpload::make('attachments')
                            ->collection('attachments')
                            ->label('Attachments')
                            ->downloadable()
                            ->openable()
                            ->multiple()
                            ->previewable()
                            ->disabled()
                            ->deletable(false)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $companyId = auth()->user()?->company_id;
                $query->whereHas('permittedCompanies', fn (Builder $q) => $q->where('companies.id', $companyId));
            })
            ->columns([
                SpatieMediaLibraryImageColumn::make('avatar')
                    ->label('Photo')
                    ->collection('profile_photo')
                    ->circular()
                    ->size(40),
                Tables\Columns\TextColumn::make('name')
                    ->label('Driver Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('license_type')
                    ->label('License Type')
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('driving_license_number')
                    ->label('License Number')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('driving_license_expire_date')
                    ->label('License Expiry')
                    ->date('Y-m-d')
                    ->sortable()
                    ->placeholder('—'),
                SpatieMediaLibraryImageColumn::make('attachments')
                    ->label('Attachments')
                    ->collection('attachments'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDrivers::route('/'),
            'view' => Pages\ViewDriver::route('/{record}'),
        ];
    }
}
