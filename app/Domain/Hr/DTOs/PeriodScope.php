<?php

namespace App\Domain\Hr\DTOs;

use App\Enums\PeriodType;
use App\Models\DriverAttendance;
use Illuminate\Support\Carbon;

readonly class PeriodScope
{
    public function __construct(
        public PeriodType $type,
        public ?Carbon $start,
        public ?Carbon $end,
        public string $label,
        public ?int $year = null,
        public ?int $month = null,
        public ?int $quarter = null,
    ) {}

    public static function forMonth(int $year, int $month): self
    {
        $tz = DriverAttendance::OPERATIONAL_TIMEZONE;
        $start = Carbon::create($year, $month, 1, 0, 0, 0, $tz)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return new self(
            type: PeriodType::MONTH,
            start: $start,
            end: $end,
            label: $start->format('F Y'),
            year: $year,
            month: $month,
        );
    }

    public static function forQuarter(int $year, int $quarter): self
    {
        $tz = DriverAttendance::OPERATIONAL_TIMEZONE;
        $q = max(1, min(4, $quarter));
        $startMonth = (($q - 1) * 3) + 1;
        $start = Carbon::create($year, $startMonth, 1, 0, 0, 0, $tz)->startOfMonth();
        $end = $start->copy()->addMonths(2)->endOfMonth();

        return new self(
            type: PeriodType::QUARTER,
            start: $start,
            end: $end,
            label: "Q{$q} {$year}",
            year: $year,
            quarter: $q,
        );
    }

    public static function forYear(int $year): self
    {
        $tz = DriverAttendance::OPERATIONAL_TIMEZONE;
        $start = Carbon::create($year, 1, 1, 0, 0, 0, $tz)->startOfYear();
        $end = $start->copy()->endOfYear();

        return new self(
            type: PeriodType::YEAR,
            start: $start,
            end: $end,
            label: (string) $year,
            year: $year,
        );
    }

    public static function allTime(): self
    {
        return new self(
            type: PeriodType::ALL_TIME,
            start: null,
            end: null,
            label: 'All Time',
        );
    }

    public static function custom(string $from, string $to): self
    {
        $tz = DriverAttendance::OPERATIONAL_TIMEZONE;
        $start = Carbon::parse($from, $tz)->startOfDay();
        $end = Carbon::parse($to, $tz)->endOfDay();

        return new self(
            type: PeriodType::CUSTOM,
            start: $start,
            end: $end,
            label: $start->format('Y-m-d') . ' → ' . $end->format('Y-m-d'),
        );
    }

    public function monthsCount(): int
    {
        return match ($this->type) {
            PeriodType::MONTH => 1,
            PeriodType::QUARTER => 3,
            PeriodType::YEAR => 12,
            PeriodType::CUSTOM => $this->start && $this->end
                ? max(1, (int) $this->start->diffInMonths($this->end) + 1)
                : 1,
            PeriodType::ALL_TIME => 1,
        };
    }
}
