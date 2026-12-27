<?php

namespace Tests\Feature;

use App\Actions\Shipment\DuplicateShipmentAction;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Module2ShipmentFeaturesTest extends TestCase
{
    public function test_duplicate_shipment_resets_dates_status_driver_and_odometer(): void
    {
        DB::beginTransaction();
        try {
            $source = Shipment::with(['packages', 'stops'])->first();
            $this->assertNotNull($source);

            $source->update([
                'start_odometer' => 10000,
                'end_odometer' => 10250.5,
            ]);
            $source->refresh();
            $this->assertEquals(250.5, (float) $source->total_km);

            $copy = app(DuplicateShipmentAction::class)->execute($source);

            $this->assertNotEquals($source->id, $copy->id);
            $this->assertEquals(ShipmentStatus::PENDING, $copy->status);
            $this->assertNull($copy->driver_id);
            $this->assertNull($copy->truck_id);
            $this->assertNull($copy->start_odometer);
            $this->assertNull($copy->end_odometer);
            $this->assertNull($copy->total_km);
            $this->assertEquals($source->company_id, $copy->company_id);
            $this->assertEquals($source->from_area, $copy->from_area);
            $this->assertEquals($source->to_area, $copy->to_area);
            $this->assertEquals($source->packages->count(), $copy->packages()->count());
            $this->assertEquals($source->stops->count(), $copy->stops()->count());
            $this->assertTrue($copy->pickup_date->isToday());
        } finally {
            DB::rollBack();
        }
    }
}
