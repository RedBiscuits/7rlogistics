<?php

namespace App\Observers;

use App\Models\DriverAttendance;
use Illuminate\Support\Carbon;

class DriverAttendanceObserver
{
    public function creating(DriverAttendance $attendance): void
    {
        $this->normalizeAttendance($attendance, isCreating: true);
    }

    public function updating(DriverAttendance $attendance): void
    {
        $this->normalizeAttendance($attendance, isCreating: false);
    }

    private function normalizeAttendance(DriverAttendance $attendance, bool $isCreating): void
    {
        $tz = DriverAttendance::OPERATIONAL_TIMEZONE;

        if ($attendance->check_in_at && ! $attendance->date) {
            $attendance->date = Carbon::parse($attendance->check_in_at)->setTimezone($tz)->toDateString();
        }

        if ($isCreating && ! $attendance->shift_number && $attendance->driver_id && $attendance->date) {
            $dateStr = $attendance->date instanceof Carbon
                ? $attendance->date->toDateString()
                : (string) $attendance->date;
            $attendance->shift_number = DriverAttendance::nextShiftNumber((int) $attendance->driver_id, $dateStr);
        }

        if ($isCreating && ! $attendance->source) {
            $attendance->source = 'mobile';
        }

        if ($attendance->check_in_at && $attendance->check_out_at) {
            $hours = $attendance->calculateHours();
            $attendance->hours_worked = $hours !== null ? min($hours, 999.99) : null;
            $attendance->is_flagged_long_shift = $hours !== null && $hours > DriverAttendance::LONG_SHIFT_THRESHOLD_HOURS;
        }
    }
}
