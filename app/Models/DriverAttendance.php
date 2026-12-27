<?php

namespace App\Models;

use App\Models\Traits\RecordsModelChangeNotifications;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverAttendance extends Model
{
    use HasFactory, RecordsModelChangeNotifications;

    public const OPERATIONAL_TIMEZONE = 'Africa/Cairo';

    public const STANDARD_SHIFT_HOURS = 9.0;

    public const LONG_SHIFT_THRESHOLD_HOURS = 16.0;

    protected $fillable = [
        'driver_id',
        'attendance_location_id',
        'check_in_at',
        'check_in_latitude',
        'check_in_longitude',
        'check_out_at',
        'check_out_latitude',
        'check_out_longitude',
        'hours_worked',
        'date',
        'shift_number',
        'source',
        'is_flagged_long_shift',
        'recorded_by',
        'notes',
    ];

    protected $casts = [
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'check_in_latitude' => 'decimal:8',
        'check_in_longitude' => 'decimal:8',
        'check_out_latitude' => 'decimal:8',
        'check_out_longitude' => 'decimal:8',
        'hours_worked' => 'decimal:2',
        'date' => 'date',
        'is_flagged_long_shift' => 'boolean',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(AttendanceLocation::class, 'attendance_location_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeForDriver(Builder $query, int $driverId): Builder
    {
        return $query->where('driver_id', $driverId);
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('date', $date);
    }

    public function scopeForMonth(Builder $query, int $year, int $month): Builder
    {
        return $query->whereYear('date', $year)
            ->whereMonth('date', $month);
    }

    public function scopeCheckedIn(Builder $query): Builder
    {
        return $query->whereNull('check_out_at');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereNotNull('check_out_at');
    }

    public static function nextShiftNumber(int $driverId, string $date): int
    {
        $max = static::where('driver_id', $driverId)
            ->whereDate('date', $date)
            ->max('shift_number');

        return ($max ?? 0) + 1;
    }

    public static function hasActiveShift(int $driverId): bool
    {
        return static::where('driver_id', $driverId)
            ->whereNull('check_out_at')
            ->exists();
    }

    /**
     * Calculate hours worked from check-in and check-out times (handles overnight shifts cleanly).
     */
    public function calculateHours(): ?float
    {
        if (! $this->check_in_at || ! $this->check_out_at) {
            return null;
        }

        if ($this->check_out_at->lessThan($this->check_in_at)) {
            return 0.0;
        }

        $minutes = $this->check_in_at->diffInMinutes($this->check_out_at);

        return round($minutes / 60, 2);
    }

    /**
     * Whether this shift requires HR review (exceeded 16h open or completed).
     */
    public function needsHrReview(): bool
    {
        if ($this->is_flagged_long_shift) {
            return true;
        }

        if ($this->check_in_at && ! $this->check_out_at) {
            $elapsedHours = $this->check_in_at->diffInMinutes(now()) / 60;

            return $elapsedHours > self::LONG_SHIFT_THRESHOLD_HOURS;
        }

        return $this->hours_worked !== null && (float) $this->hours_worked > self::LONG_SHIFT_THRESHOLD_HOURS;
    }

    /**
     * Overtime hours strictly over the 9h standard shift.
     */
    public function overtimeHours(): float
    {
        $hours = $this->hours_worked;
        if ($hours === null || $hours <= self::STANDARD_SHIFT_HOURS) {
            return 0.0;
        }

        return round($hours - self::STANDARD_SHIFT_HOURS, 2);
    }

    /**
     * Get hours worked (calculated if not set).
     */
    public function getHoursWorkedAttribute($value): ?float
    {
        if ($value !== null) {
            return (float) $value;
        }

        return $this->calculateHours();
    }
}
