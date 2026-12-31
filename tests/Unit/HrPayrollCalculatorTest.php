<?php

namespace Tests\Unit;

use App\Actions\Hr\FinalizePayrollMonthAction;
use App\Domain\Hr\DTOs\PeriodScope;
use App\Domain\Hr\Payroll\PayrollCalculator;
use App\Enums\HrAdjustmentCategory;
use App\Enums\HrEffect;
use App\Enums\HrLeaveType;
use App\Enums\ShipmentStatus;
use App\Models\Area;
use App\Models\Driver;
use App\Models\DriverAttendance;
use App\Models\HrAdjustment;
use App\Models\HrCompOffEntry;
use App\Models\HrInstallment;
use App\Models\HrLeave;
use App\Models\HrLoan;
use App\Models\HrPayroll;
use App\Models\Shipment;
use App\Models\StaffMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HrPayrollCalculatorTest extends TestCase
{
    public function test_driver_full_payroll_overtime_allowances_trip_bonus_and_70_30_split(): void
    {
        DB::beginTransaction();
        try {
            // Salary = 23,400 => Daily = 900 (23400/26), Hourly = 100 (23400/234)
            $driver = Driver::create([
                'name' => 'Payroll Test Driver',
                'code' => 'DRV-TEST-' . uniqid(),
                'salary' => 23400,
                'employment_start_date' => '2025-01-01',
                'max_loan_limit' => 5000,
                'annual_pto_allowance' => 21,
            ]);

            $area = Area::first();
            $this->assertNotNull($area);
            $area->update(['driver_allowance' => 150]);

            // Create 26 non-Friday working days in November 2026 (past month)
            // Nov 2026 has 30 days, Fridays are Nov 6, 13, 20, 27 => 26 non-Friday working days!
            // Log 24 worked days (1 of which is an overnight 9 PM -> 2 PM = 17h => 8h OT) + 1 PTO + 1 Comp-Off = 26 covered => 0 missing days!
            $workedCount = 0;
            $overnightShiftDate = null;
            $ptoDate = null;
            $compOffDate = null;

            for ($day = 1; $day <= 30; $day++) {
                $d = Carbon::create(2026, 11, $day, 0, 0, 0, 'Africa/Cairo');
                if ($d->isFriday()) {
                    continue;
                }
                if ($workedCount < 24) {
                    if ($workedCount === 0) {
                        $overnightShiftDate = $d->toDateString();
                        DriverAttendance::create([
                            'driver_id' => $driver->id,
                            'date' => $d->toDateString(),
                            'check_in_at' => $d->copy()->setTime(21, 0),
                            'check_out_at' => $d->copy()->addDay()->setTime(14, 0),
                            'source' => 'mobile',
                        ]);
                    } else {
                        DriverAttendance::create([
                            'driver_id' => $driver->id,
                            'date' => $d->toDateString(),
                            'check_in_at' => $d->copy()->setTime(9, 0),
                            'check_out_at' => $d->copy()->setTime(18, 0),
                            'source' => 'manual_default_9h',
                        ]);
                    }
                    $workedCount++;
                } elseif (! $ptoDate) {
                    $ptoDate = $d->toDateString();
                    HrLeave::create([
                        'employable_type' => $driver->getMorphClass(),
                        'employable_id' => $driver->id,
                        'type' => HrLeaveType::PTO,
                        'start_date' => $ptoDate,
                        'end_date' => $ptoDate,
                        'days_count' => 1,
                        'status' => 'approved',
                    ]);
                } elseif (! $compOffDate) {
                    $compOffDate = $d->toDateString();
                    HrCompOffEntry::create([
                        'driver_id' => $driver->id,
                        'delta' => -1,
                        'consumed_date' => $compOffDate,
                        'notes' => 'Moved Friday off from October',
                    ]);
                }
            }

            // 3 Delivered shipments inside the overnight shift (21:00 Nov 1 -> 14:00 Nov 2):
            // 1st = 0, 2nd = +100, 3rd = +50 => Trip Bonus = 150
            // Destination allowance = 3 * 150 = 450
            $baseShipment = Shipment::first();
            $this->assertNotNull($baseShipment);
            foreach ([22, 23, 25] as $offsetHours) {
                $pickup = Carbon::parse($overnightShiftDate . ' 00:00:00', 'Africa/Cairo')->addHours($offsetHours);
                $s = $baseShipment->replicate();
                $s->driver_id = $driver->id;
                $s->to_area = $area->id;
                $s->status = ShipmentStatus::DELIVERED;
                $s->pickup_date = $pickup;
                $s->save();
            }

            // 1 Double-Paid Day (+900), 1 Bonus (+500), 1 Deduction (-200)
            HrAdjustment::create([
                'employable_type' => $driver->getMorphClass(),
                'employable_id' => $driver->id,
                'effect' => HrEffect::POSITIVE,
                'category' => HrAdjustmentCategory::DOUBLE_PAY,
                'amount' => 0,
                'days_count' => 1,
                'effective_date' => '2026-11-15',
            ]);
            HrAdjustment::create([
                'employable_type' => $driver->getMorphClass(),
                'employable_id' => $driver->id,
                'effect' => HrEffect::POSITIVE,
                'category' => HrAdjustmentCategory::BONUS,
                'amount' => 500,
                'effective_date' => '2026-11-16',
            ]);
            HrAdjustment::create([
                'employable_type' => $driver->getMorphClass(),
                'employable_id' => $driver->id,
                'effect' => HrEffect::NEGATIVE,
                'category' => HrAdjustmentCategory::DEDUCTION,
                'amount' => 200,
                'effective_date' => '2026-11-17',
            ]);

            // Loan (deduct 1000) & Installment (500/month for 4 months)
            $loan = HrLoan::create([
                'employable_type' => $driver->getMorphClass(),
                'employable_id' => $driver->id,
                'amount' => 3000,
                'remaining_amount' => 3000,
                'monthly_deduction' => 1000,
                'issued_date' => '2026-11-01',
                'status' => 'active',
            ]);
            $inst = HrInstallment::create([
                'employable_type' => $driver->getMorphClass(),
                'employable_id' => $driver->id,
                'title' => 'Traffic Fine Plan',
                'total_amount' => 2000,
                'total_months' => 4,
                'per_month_deduction' => 500,
                'remaining_months' => 4,
                'start_month' => '2026-11-01',
                'status' => 'active',
            ]);

            $calc = app(PayrollCalculator::class);
            $res = $calc->calculate($driver, PeriodScope::forMonth(2026, 11));

            $this->assertEquals(24, $res->workingDays);
            $this->assertEquals(1, $res->ptoDays);
            $this->assertEquals(0, $res->missingDays);
            $this->assertEquals(8.0, $res->overtimeHours);
            $this->assertEquals(100.0, $res->hourlyRate);
            $this->assertEquals(800.0, $res->overtimePay);
            $this->assertEquals(900.0, $res->doublePayAmount);
            $this->assertEquals(450.0, $res->allowancesTotal);
            $this->assertEquals(150.0, $res->tripBonusesTotal);
            $this->assertEquals(500.0, $res->positiveAdjustments);
            $this->assertEquals(200.0, $res->negativeAdjustments);
            $this->assertEquals(1000.0, $res->loanDeduction);
            $this->assertEquals(500.0, $res->installmentDeduction);

            // Net = 23400 + 800 + 900 + 450 + 150 + 500 - 200 - 1000 - 500 = 24,500
            $this->assertEquals(24500.0, $res->netPay);
            $this->assertEquals(0.0, $res->nextCarryover);
            $this->assertEquals(17150.0, $res->firstPayout70);
            $this->assertEquals(7350.0, $res->secondPayout30);

            // Verify Lock atomically decrements loan & installment
            $finalizer = app(FinalizePayrollMonthAction::class);
            $draft = $finalizer->generateDraft($driver, 2026, 11);
            $locked = $finalizer->lock($draft);
            $this->assertEquals('locked', $locked->status->value);
            $this->assertEquals(2000.0, (float) $loan->fresh()->remaining_amount);
            $this->assertEquals(3, (int) $inst->fresh()->remaining_months);
        } finally {
            DB::rollBack();
        }
    }

    public function test_negative_payroll_carries_over_to_next_month_and_staff_gets_100_percent(): void
    {
        DB::beginTransaction();
        try {
            $staff = StaffMember::create([
                'name' => 'Staff Test',
                'code' => 'STF-' . uniqid(),
                'department' => 'Finance',
                'job_title' => 'Accountant',
                'salary' => 10000,
                'employment_start_date' => '2025-01-01',
                'max_loan_limit' => 15000,
            ]);

            // Huge deduction in Oct 2026 => Net = -2000 => 0 payout, next_carryover = 2000
            HrAdjustment::create([
                'employable_type' => $staff->getMorphClass(),
                'employable_id' => $staff->id,
                'effect' => HrEffect::NEGATIVE,
                'category' => HrAdjustmentCategory::DEDUCTION,
                'amount' => 12000,
                'effective_date' => '2026-10-15',
            ]);

            $finalizer = app(FinalizePayrollMonthAction::class);
            $oct = $finalizer->generateDraft($staff, 2026, 10);
            $this->assertEquals(-2000.0, (float) $oct->net_pay);
            $this->assertEquals(0.0, (float) $oct->first_payout_70);
            $this->assertEquals(0.0, (float) $oct->second_payout_30);
            $this->assertEquals(2000.0, (float) $oct->next_carryover);

            // Nov 2026 automatically deducts 2000 carryover => Net = 8000, Staff gets 100% (8000 / 0)
            $nov = app(PayrollCalculator::class)->calculate($staff, PeriodScope::forMonth(2026, 11));
            $this->assertEquals(2000.0, $nov->previousCarryover);
            $this->assertEquals(8000.0, $nov->netPay);
            $this->assertEquals(8000.0, $nov->firstPayout70);
            $this->assertEquals(0.0, $nov->secondPayout30);
        } finally {
            DB::rollBack();
        }
    }
}
