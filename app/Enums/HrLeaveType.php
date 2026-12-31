<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum HrLeaveType: string implements HasColor, HasLabel
{
    case PTO = 'pto';
    case ANNUAL = 'annual';
    case COMP_OFF = 'comp_off';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::PTO => 'PTO / Vacation',
            self::ANNUAL => 'Annual Leave',
            self::COMP_OFF => 'Comp-Off (Moved Day Off)',
        };
    }

    public function getColor(): ?string
    {
        return match ($this) {
            self::PTO => 'info',
            self::ANNUAL => 'success',
            self::COMP_OFF => 'warning',
        };
    }
}
