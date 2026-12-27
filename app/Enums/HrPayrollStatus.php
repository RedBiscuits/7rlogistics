<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum HrPayrollStatus: string implements HasColor, HasLabel
{
    case DRAFT = 'draft';
    case LOCKED = 'locked';
    case PAID = 'paid';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::DRAFT => 'Draft (Preview)',
            self::LOCKED => 'Locked',
            self::PAID => 'Paid',
        };
    }

    public function getColor(): ?string
    {
        return match ($this) {
            self::DRAFT => 'warning',
            self::LOCKED => 'info',
            self::PAID => 'success',
        };
    }
}
