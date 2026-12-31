<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class HrLoan extends Model
{
    protected $fillable = [
        'employable_type',
        'employable_id',
        'amount',
        'remaining_amount',
        'monthly_deduction',
        'issued_date',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'monthly_deduction' => 'decimal:2',
        'issued_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (HrLoan $loan): void {
            if ($loan->remaining_amount === null) {
                $loan->remaining_amount = $loan->amount;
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
}
