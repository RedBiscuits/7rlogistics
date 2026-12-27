<?php

namespace App\Models;

use App\Enums\HrAdjustmentCategory;
use App\Enums\HrEffect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class HrAdjustment extends Model
{
    protected $fillable = [
        'employable_type',
        'employable_id',
        'hr_reason_id',
        'effect',
        'category',
        'amount',
        'days_count',
        'effective_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'effect' => HrEffect::class,
        'category' => HrAdjustmentCategory::class,
        'amount' => 'decimal:2',
        'days_count' => 'decimal:2',
        'effective_date' => 'date',
    ];

    public function employable(): MorphTo
    {
        return $this->morphTo();
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(HrReason::class, 'hr_reason_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
