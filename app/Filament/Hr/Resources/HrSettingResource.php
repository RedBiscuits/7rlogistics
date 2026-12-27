<?php

namespace App\Filament\Hr\Resources;

use App\Filament\Hr\Resources\HrSettingResource\Pages;
use App\Models\HrSetting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HrSettingResource extends Resource
{
    protected static ?string $model = HrSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'HR Configuration';

    protected static ?string $navigationLabel = 'Payroll Rules & Settings';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('key')->disabled(),
            Forms\Components\TextInput::make('value')->required()->maxLength(255),
            Forms\Components\Textarea::make('description')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('key')->badge()->color('primary'),
                Tables\Columns\TextColumn::make('value')->weight('bold'),
                Tables\Columns\TextColumn::make('description')->wrap(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->after(fn () => HrSetting::clearRuntimeCache()),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageHrSettings::route('/'),
        ];
    }
}
