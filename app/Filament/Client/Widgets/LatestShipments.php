<?php

namespace App\Filament\Client\Widgets;

use App\Filament\Shared\ShipmentTableComponents;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestShipments extends BaseWidget
{
    use HasWidgetShield;

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                auth()->user()->company->shipments()
                    ->with(['user', 'fromArea', 'toArea', 'truck.truckType', 'driver'])
                    ->orderBy('pickup_date', 'desc')
                    ->getQuery()
            )
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('Code')->sortable(),
                Tables\Columns\TextColumn::make('fromArea.name')->label('From Area'),
                Tables\Columns\TextColumn::make('toArea.name')->label('To Area'),
                ShipmentTableComponents::truckColumn(),
                ShipmentTableComponents::driverColumn(),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge(),
                Tables\Columns\TextColumn::make('price')->label('Price')->money('EGP'),
                ShipmentTableComponents::shipmentDateColumn(),
            ]);
    }
}
