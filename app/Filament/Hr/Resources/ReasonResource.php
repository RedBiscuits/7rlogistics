<?php

namespace App\Filament\Hr\Resources;

use App\Enums\HrAdjustmentCategory;
use App\Enums\HrEffect;
use App\Filament\Hr\Resources\ReasonResource\Pages;
use App\Models\HrReason;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReasonResource extends Resource
{
    protected static ?string $model = HrReason::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'HR Configuration';

    protected static ?string $navigationLabel = 'Adjustment Reasons';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required()->maxLength(255),
            Forms\Components\Select::make('effect')->options(HrEffect::class)->required(),
            Forms\Components\Select::make('category')->options(HrAdjustmentCategory::class)->required(),
            Forms\Components\TextInput::make('default_value')->label('Default Value (EGP)')->numeric()->default(0)->required(),
            Forms\Components\Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('category')->badge()->sortable(),
                Tables\Columns\TextColumn::make('effect')->badge()->sortable(),
                Tables\Columns\TextColumn::make('default_value')->label('Default Value')->money('EGP')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('effect')->options(HrEffect::class),
                Tables\Filters\SelectFilter::make('category')->options(HrAdjustmentCategory::class),
                Tables\Filters\TernaryFilter::make('is_active')->label('Active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageReasons::route('/'),
        ];
    }
}
