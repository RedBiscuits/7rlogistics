<?php

namespace App\Models;

use App\Enums\HrLeaveType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class HrLeave extends Model
{
    protected $fillable = [
        'employable_type',
        'employable_id',
        'type',
        'start_date',
        'end_date',
        'days_count',
        'cause',
        'status',
        'approved_by',
    ];

    protected $casts = [
        'type' => HrLeaveType::class,
        'start_date' => 'date',
        'end_date' => 'date',
        'days_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (HrLeave $leave): void {
            if ($leave->start_date && $leave->end_date) {
                $leave->days_count = max(1, (int) $leave->start_date->diffInDays($leave->end_date) + 1);
            }
        });
    }

    public function employable(): MorphTo
    {
        return $this->morphTo();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
