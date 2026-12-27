<?php

namespace App\Models;

use App\Enums\HrAdjustmentCategory;
use App\Enums\HrEffect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrReason extends Model
{
    protected $fillable = [
        'name',
        'effect',
        'category',
        'default_value',
        'is_active',
    ];

    protected $casts = [
        'effect' => HrEffect::class,
        'category' => HrAdjustmentCategory::class,
        'default_value' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function adjustments(): HasMany
    {
        return $this->hasMany(HrAdjustment::class, 'hr_reason_id');
    }
}
