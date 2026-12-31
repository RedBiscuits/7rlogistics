<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class HrInstallment extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'employable_type',
        'employable_id',
        'title',
        'total_amount',
        'total_months',
        'per_month_deduction',
        'remaining_months',
        'start_month',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'total_months' => 'integer',
        'per_month_deduction' => 'decimal:2',
        'remaining_months' => 'integer',
        'start_month' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (HrInstallment $installment): void {
            if ($installment->remaining_months === null) {
                $installment->remaining_months = $installment->total_months;
            }
            if (! $installment->total_amount && $installment->total_months && $installment->per_month_deduction) {
                $installment->total_amount = round($installment->total_months * (float) $installment->per_month_deduction, 2);
            }
        });
    }

    public function employable(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments');
    }
}
