<?php

namespace App\Enums;

enum PeriodType: string
{
    case MONTH = 'month';
    case QUARTER = 'quarter';
    case YEAR = 'year';
    case ALL_TIME = 'all_time';
    case CUSTOM = 'custom';

    public static function options(): array
    {
        return [
            self::MONTH->value => 'Month',
            self::QUARTER->value => 'Quarter',
            self::YEAR->value => 'Year',
            self::ALL_TIME->value => 'Not Specified (All-Time)',
            self::CUSTOM->value => 'Custom Range',
        ];
    }
}
