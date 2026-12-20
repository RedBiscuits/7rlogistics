<?php

namespace App\Models;

use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PinnedShipment extends Model
{
    protected $fillable = [
        'scope_key',
        'shipment_id',
    ];

    /**
     * Per-request cache of pinned shipment IDs keyed by scope_key.
     *
     * @var array<string, int|null>
     */
    protected static array $pinnedCache = [];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public static function scopeKeyForPanel(string $panel, ?int $companyId = null): string
    {
        if ($panel === 'client' && $companyId !== null) {
            return "client:company:{$companyId}";
        }

        return $panel;
    }

    public static function pinnedShipmentId(string $scopeKey): ?int
    {
        if (! array_key_exists($scopeKey, self::$pinnedCache)) {
            $id = static::where('scope_key', $scopeKey)->value('shipment_id');
            self::$pinnedCache[$scopeKey] = $id !== null ? (int) $id : null;
        }

        return self::$pinnedCache[$scopeKey];
    }

    public static function isPinned(string $scopeKey, int $shipmentId): bool
    {
        return static::pinnedShipmentId($scopeKey) === $shipmentId;
    }

    /**
     * Toggle pin for a shipment within a table scope (strictly 1 pinned shipment per scope).
     * Returns true if the shipment is now pinned, false if it was unpinned.
     */
    public static function togglePin(string $scopeKey, int $shipmentId): bool
    {
        $existing = static::where('scope_key', $scopeKey)->first();

        if ($existing && (int) $existing->shipment_id === $shipmentId) {
            $existing->delete();
            self::$pinnedCache[$scopeKey] = null;

            return false;
        }

        static::updateOrCreate(
            ['scope_key' => $scopeKey],
            ['shipment_id' => $shipmentId]
        );
        self::$pinnedCache[$scopeKey] = $shipmentId;

        return true;
    }

    public static function applyPinOrdering(Builder $query, string $scopeKey): Builder
    {
        $pinnedId = static::pinnedShipmentId($scopeKey);

        if ($pinnedId !== null) {
            $query->orderByRaw('(CASE WHEN shipments.id = ? THEN 0 ELSE 1 END) ASC', [$pinnedId]);
        }

        return $query;
    }

    public static function makeTableAction(callable $scopeKeyResolver): Action
    {
        return Action::make('toggle_pin')
            ->label(fn (Shipment $record): string => static::isPinned($scopeKeyResolver(), (int) $record->id) ? 'Unpin' : 'Pin')
            ->icon(fn (Shipment $record): string => static::isPinned($scopeKeyResolver(), (int) $record->id) ? 'heroicon-s-bookmark' : 'heroicon-o-bookmark')
            ->color(fn (Shipment $record): string => static::isPinned($scopeKeyResolver(), (int) $record->id) ? 'warning' : 'gray')
            ->action(function (Shipment $record) use ($scopeKeyResolver): void {
                $scopeKey = $scopeKeyResolver();
                $pinned = static::togglePin($scopeKey, (int) $record->id);

                Notification::make()
                    ->title($pinned ? "Shipment #{$record->id} pinned to top" : "Shipment #{$record->id} unpinned")
                    ->success()
                    ->send();
            });
    }
}
