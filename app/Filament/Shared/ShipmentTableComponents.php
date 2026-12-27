<?php

namespace App\Filament\Shared;

use App\Actions\Shipment\DuplicateShipmentAction;
use App\Enums\ShipmentStatus;
use App\Models\PinnedShipment;
use App\Models\Shipment;
use App\Models\TruckType;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;

class ShipmentTableComponents
{
    /**
     * Format Truck Type alongside exact assigned Truck name & plate number.
     */
    public static function formatTruckDisplay(Shipment $record): string
    {
        $truck = $record->truck;
        if (! $truck) {
            return $record->requested_truck ?: '—';
        }

        $typeName = $truck->truckType?->name ?? $record->requested_truck;
        $truckName = $truck->name;
        $plate = $truck->plate_number;

        $parts = [];
        if ($typeName) {
            $parts[] = $typeName;
        }
        if ($truckName && strcasecmp(trim($truckName), trim((string) $typeName)) !== 0) {
            $parts[] = $truckName;
        }

        $label = implode(' — ', $parts);
        if ($plate) {
            $label = $label ? "{$label} ({$plate})" : $plate;
        }

        return $label ?: '—';
    }

    public static function truckColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('truck_display')
            ->label('Truck & Plate')
            ->getStateUsing(fn (Shipment $record): string => self::formatTruckDisplay($record))
            ->searchable(query: function (Builder $query, string $search): Builder {
                return $query->where(function (Builder $q) use ($search) {
                    $q->where('requested_truck', 'like', "%{$search}%")
                        ->orWhereHas('truck', function (Builder $tq) use ($search) {
                            $tq->where('name', 'like', "%{$search}%")
                                ->orWhere('plate_number', 'like', "%{$search}%")
                                ->orWhereHas('truckType', fn (Builder $tt) => $tt->where('name', 'like', "%{$search}%"));
                        });
                });
            });
    }

    public static function driverColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('driver.name')
            ->label('Driver')
            ->placeholder('Unassigned')
            ->searchable()
            ->sortable();
    }

    public static function shipmentDateColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('pickup_date')
            ->label('Shipment Date')
            ->dateTime('Y-m-d H:i A')
            ->sortable();
    }

    public static function awbColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('awb')
            ->label('AWB / B/L')
            ->searchable()
            ->toggleable(isToggledHiddenByDefault: true);
    }

    public static function receiverColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('receiver_name')
            ->label('Receiver')
            ->searchable()
            ->toggleable(isToggledHiddenByDefault: true);
    }

    /**
     * Comprehensive, index-backed filter suite reusable across Client, Operations, and Admin panels.
     */
    public static function filters(callable $scopeKeyResolver, bool $includeCompany = true): array
    {
        $filters = [
            Tables\Filters\SelectFilter::make('status')
                ->label('Status')
                ->options(ShipmentStatus::class)
                ->multiple(),

            Tables\Filters\Filter::make('shipment_date')
                ->label('Shipment Date')
                ->form([
                    DatePicker::make('from_date')->label('From Date'),
                    DatePicker::make('to_date')->label('To Date'),
                ])
                ->query(function (Builder $query, array $data): Builder {
                    return $query
                        ->when(
                            $data['from_date'] ?? null,
                            fn (Builder $q, $date): Builder => $q->whereDate('pickup_date', '>=', $date),
                        )
                        ->when(
                            $data['to_date'] ?? null,
                            fn (Builder $q, $date): Builder => $q->whereDate('pickup_date', '<=', $date),
                        );
                }),

            Tables\Filters\SelectFilter::make('from_area')
                ->label('From Area')
                ->relationship('fromArea', 'name')
                ->searchable()
                ->preload(),

            Tables\Filters\SelectFilter::make('to_area')
                ->label('To Area')
                ->relationship('toArea', 'name')
                ->searchable()
                ->preload(),

            Tables\Filters\SelectFilter::make('truck_type')
                ->label('Truck Type')
                ->options(fn (): array => TruckType::pluck('name', 'id')->toArray())
                ->searchable()
                ->query(function (Builder $query, array $data): Builder {
                    $typeId = $data['value'] ?? null;
                    if (! $typeId) {
                        return $query;
                    }
                    $typeName = TruckType::whereKey($typeId)->value('name');

                    return $query->where(function (Builder $q) use ($typeId, $typeName) {
                        $q->whereHas('truck', fn (Builder $tq) => $tq->where('truck_type_id', $typeId));
                        if ($typeName) {
                            $q->orWhere('requested_truck', $typeName);
                        }
                    });
                }),

            Tables\Filters\SelectFilter::make('truck_id')
                ->label('Truck Plate')
                ->relationship('truck', 'plate_number')
                ->searchable()
                ->preload(),

            Tables\Filters\SelectFilter::make('driver_id')
                ->label('Driver')
                ->relationship('driver', 'name')
                ->searchable()
                ->preload(),
        ];

        if ($includeCompany) {
            $filters[] = Tables\Filters\SelectFilter::make('company_id')
                ->label('Company')
                ->relationship('company', 'name')
                ->searchable()
                ->preload();
        }

        $filters[] = Tables\Filters\Filter::make('price_range')
            ->label('Price Range (EGP)')
            ->form([
                \Filament\Forms\Components\TextInput::make('min_price')->label('Min Price')->numeric(),
                \Filament\Forms\Components\TextInput::make('max_price')->label('Max Price')->numeric(),
            ])
            ->query(function (Builder $query, array $data): Builder {
                return $query
                    ->when($data['min_price'] ?? null, fn (Builder $q, $v) => $q->where('price', '>=', $v))
                    ->when($data['max_price'] ?? null, fn (Builder $q, $v) => $q->where('price', '<=', $v));
            });

        $filters[] = Tables\Filters\Filter::make('pinned_only')
            ->label('Pinned Only')
            ->query(function (Builder $query) use ($scopeKeyResolver): Builder {
                $pinnedId = PinnedShipment::pinnedShipmentId($scopeKeyResolver());

                return $pinnedId !== null
                    ? $query->where('shipments.id', $pinnedId)
                    : $query->whereRaw('1 = 0');
            });

        return $filters;
    }

    public static function duplicateAction(string $resourceClass, string $redirectPage = 'edit'): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('duplicate')
            ->label('Duplicate')
            ->icon('heroicon-o-document-duplicate')
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Duplicate Shipment')
            ->modalDescription('Copies shipment details, stops, and packages with dates reset to now and status set to Pending.')
            ->action(function (Shipment $record) use ($resourceClass, $redirectPage) {
                $copy = app(DuplicateShipmentAction::class)->execute($record);

                Notification::make()
                    ->title("Shipment #{$record->id} duplicated as #{$copy->id}")
                    ->success()
                    ->send();

                return redirect($resourceClass::getUrl($redirectPage, ['record' => $copy]));
            });
    }
}
