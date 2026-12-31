<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum HrEffect: string implements HasColor, HasLabel
{
    case POSITIVE = 'positive';
    case NEGATIVE = 'negative';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::POSITIVE => 'Positive (+)',
            self::NEGATIVE => 'Negative (-)',
        };
    }

    public function getColor(): ?string
    {
        return match ($this) {
            self::POSITIVE => 'success',
            self::NEGATIVE => 'danger',
        };
    }
}
