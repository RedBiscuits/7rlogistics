<?php

namespace App\Models;

use App\Enums\HrEffect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrPayrollItem extends Model
{
    protected $fillable = [
        'hr_payroll_id',
        'code',
        'label',
        'effect',
        'amount',
        'meta',
    ];

    protected $casts = [
        'effect' => HrEffect::class,
        'amount' => 'decimal:2',
        'meta' => 'array',
    ];

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(HrPayroll::class, 'hr_payroll_id');
    }
}
