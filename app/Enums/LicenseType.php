<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LicenseType: string implements HasColor, HasLabel
{
    case FIRST = 'درجة أولي';
    case SECOND = 'درجة تانية';
    case THIRD = 'درجة ثالثة';
    case PRIVATE = 'ملاكي';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::FIRST => 'درجة أولي',
            self::SECOND => 'درجة تانية',
            self::THIRD => 'درجة ثالثة',
            self::PRIVATE => 'ملاكي (Private)',
        };
    }

    public function getColor(): ?string
    {
        return match ($this) {
            self::FIRST => 'success',
            self::SECOND => 'info',
            self::THIRD => 'warning',
            self::PRIVATE => 'primary',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->getLabel();
        }

        return $out;
    }
}
