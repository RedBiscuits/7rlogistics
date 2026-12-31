<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrCompOffEntry extends Model
{
    protected $fillable = [
        'driver_id',
        'delta',
        'worked_date',
        'consumed_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'delta' => 'integer',
        'worked_date' => 'date',
        'consumed_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::saved(fn (HrCompOffEntry $entry) => self::syncDriverBalance($entry->driver_id));
        static::deleted(fn (HrCompOffEntry $entry) => self::syncDriverBalance($entry->driver_id));
    }

    public static function syncDriverBalance(int $driverId): void
    {
        $balance = (int) static::where('driver_id', $driverId)->sum('delta');
        Driver::whereKey($driverId)->update(['comp_off_balance' => $balance]);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
