<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum HrAdjustmentCategory: string implements HasColor, HasLabel
{
    case BONUS = 'bonus';
    case DEDUCTION = 'deduction';
    case DOUBLE_PAY = 'double_pay';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::BONUS => 'Bonus',
            self::DEDUCTION => 'Deduction',
            self::DOUBLE_PAY => 'Double Pay Day',
        };
    }

    public function getColor(): ?string
    {
        return match ($this) {
            self::BONUS => 'success',
            self::DEDUCTION => 'danger',
            self::DOUBLE_PAY => 'info',
        };
    }
}
