<?php

namespace App\Actions\Attendance;

use App\Models\DriverAttendance;
use Illuminate\Support\Carbon;

class RecordManualAttendanceAction
{
    /**
     * Record manual HR attendance with explicit timestamps OR a 1-click default 9h day.
     */
    public function execute(
        int $driverId,
        string $mode,
        ?string $date = null,
        ?string $checkInAt = null,
        ?string $checkOutAt = null,
        ?int $attendanceLocationId = null,
        ?string $notes = null,
        ?int $recordedBy = null,
    ): DriverAttendance {
        $tz = DriverAttendance::OPERATIONAL_TIMEZONE;

        if ($mode === 'default_9h') {
            $day = Carbon::parse($date ?? now($tz)->toDateString(), $tz)->toDateString();
            $in = Carbon::parse("{$day} 09:00:00", $tz);
            $out = Carbon::parse("{$day} 18:00:00", $tz);

            return DriverAttendance::create([
                'driver_id' => $driverId,
                'attendance_location_id' => $attendanceLocationId,
                'date' => $day,
                'check_in_at' => $in,
                'check_out_at' => $out,
                'hours_worked' => DriverAttendance::STANDARD_SHIFT_HOURS,
                'source' => 'manual_default_9h',
                'recorded_by' => $recordedBy,
                'notes' => $notes,
            ]);
        }

        $in = Carbon::parse($checkInAt, $tz);
        $out = $checkOutAt ? Carbon::parse($checkOutAt, $tz) : null;
        $day = $date ? Carbon::parse($date, $tz)->toDateString() : $in->toDateString();

        return DriverAttendance::create([
            'driver_id' => $driverId,
            'attendance_location_id' => $attendanceLocationId,
            'date' => $day,
            'check_in_at' => $in,
            'check_out_at' => $out,
            'source' => 'manual_hr',
            'recorded_by' => $recordedBy,
            'notes' => $notes,
        ]);
    }
}
