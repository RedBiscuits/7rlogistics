<?php

namespace App\Filament\Hr\Resources;

use App\Filament\Hr\Resources\AreaAllowanceResource\Pages;
use App\Models\Area;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AreaAllowanceResource extends Resource
{
    protected static ?string $model = Area::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'Drivers HR';

    protected static ?string $navigationLabel = 'Locations & Allowances';

    protected static ?string $modelLabel = 'Location Allowance';

    protected static ?string $pluralModelLabel = 'Location Allowances';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Location / Area Name')
                ->disabled(),

            Forms\Components\TextInput::make('driver_allowance')
                ->label('Driver Destination Allowance (EGP)')
                ->numeric()
                ->minValue(0)
                ->required()
                ->helperText('Auto-summed into driver payroll for every DELIVERED shipment whose To Area matches this location.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('city'))
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('city.name')->label('City')->searchable()->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('name')->label('Area / Location')->searchable()->sortable(),
                Tables\Columns\TextInputColumn::make('driver_allowance')
                    ->label('Driver Allowance (EGP)')
                    ->type('number')
                    ->rules(['numeric', 'min:0'])
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('city_id')
                    ->label('City')
                    ->relationship('city', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('has_allowance')
                    ->label('Has Allowance > 0')
                    ->query(fn ($q) => $q->where('driver_allowance', '>', 0)),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole(['HR', 'Super Admin']) ?? false;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->hasAnyRole(['HR', 'Super Admin']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAreaAllowances::route('/'),
        ];
    }
}
