<?php

namespace App\Filament\Client\Widgets;

use App\Filament\Client\Resources\ShipmentResource;
use App\Models\Shipment;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Support\Colors\Color;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class _1ShipmentsOverview extends BaseWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Shipments', Shipment::where('company_id', auth()->user()->company_id)->count())
                ->description('Total Number of Shipments')
                ->icon('heroicon-o-inbox-stack')
                ->chart([7, 2, 10, 3, 15, 4, 17])
                ->url(ShipmentResource::getUrl('index'))
                ->color(Color::Emerald),

            Stat::make('Pending Shipments', Shipment::where('status', 0)->where('company_id', auth()->user()->company_id)->count())
                ->description('Shipments submitted by users')
                ->icon('heroicon-o-clock')
                ->chart([7, 2, 10, 3, 15, 4, 17])
                ->url(ShipmentResource::getUrl('index', ['tableFilters' => ['status' => ['values' => [0]]]]))
                ->color('PENDING'),

            Stat::make('Approved Shipments', Shipment::where('status', 6)->where('company_id', auth()->user()->company_id)->count())
                ->description('Shipments accepted by personnel')
                ->icon('heroicon-o-arrow-down-circle')
                ->chart([7, 2, 10, 3, 15, 4, 17])
                ->url(ShipmentResource::getUrl('index', ['tableFilters' => ['status' => ['values' => [6]]]]))
                ->color('success'),

        ];
    }
}
