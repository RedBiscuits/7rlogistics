<?php

namespace Tests\Unit;

use App\Models\DriverAttendance;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DriverAttendanceTest extends TestCase
{
    public function test_overnight_shift_9pm_to_2pm_calculates_17_hours_and_flags_review(): void
    {
        $att = new DriverAttendance([
            'check_in_at' => Carbon::parse('2026-12-20 21:00:00', 'Africa/Cairo'),
            'check_out_at' => Carbon::parse('2026-12-21 14:00:00', 'Africa/Cairo'),
        ]);

        $this->assertEquals(17.0, $att->calculateHours());
        $this->assertEquals(8.0, $att->overtimeHours());
        $this->assertTrue($att->needsHrReview());
    }

    public function test_standard_9h_shift_has_zero_overtime_and_no_review_flag(): void
    {
        $att = new DriverAttendance([
            'check_in_at' => Carbon::parse('2026-12-20 08:00:00', 'Africa/Cairo'),
            'check_out_at' => Carbon::parse('2026-12-20 17:00:00', 'Africa/Cairo'),
            'hours_worked' => 9.0,
        ]);

        $this->assertEquals(9.0, $att->calculateHours());
        $this->assertEquals(0.0, $att->overtimeHours());
        $this->assertFalse($att->needsHrReview());
    }

    public function test_open_shift_over_16_hours_is_flagged_for_review(): void
    {
        $att = new DriverAttendance([
            'check_in_at' => now()->subHours(18),
            'check_out_at' => null,
        ]);

        $this->assertNull($att->calculateHours());
        $this->assertTrue($att->needsHrReview());
    }
}
