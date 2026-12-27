<?php

namespace App\Actions\Shipment;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Support\Facades\DB;

class DuplicateShipmentAction
{
    public function execute(Shipment $source): Shipment
    {
        return DB::transaction(function () use ($source): Shipment {
            $source->loadMissing(['packages', 'stops']);

            /** @var Shipment $copy */
            $copy = $source->replicate([
                'status',
                'driver_id',
                'truck_id',
                'pickup_date',
                'driver_acknowledged_at',
                'driver_on_way_to_collect_at',
                'awaiting_collection_at',
                'start_odometer',
                'end_odometer',
                'total_km',
                'trip_started_at',
                'trip_ended_at',
                'created_at',
                'updated_at',
            ]);

            $now = now();
            $copy->status = ShipmentStatus::PENDING;
            $copy->driver_id = null;
            $copy->truck_id = null;
            $copy->pickup_date = $now;
            $copy->created_at = $now;
            $copy->updated_at = $now;
            $copy->save();

            foreach ($source->packages as $package) {
                $pkgCopy = $package->replicate(['shipment_id', 'created_at', 'updated_at']);
                $pkgCopy->shipment_id = $copy->id;
                $pkgCopy->save();
            }

            foreach ($source->stops as $stop) {
                $stopCopy = $stop->replicate(['shipment_id', 'created_at', 'updated_at']);
                $stopCopy->shipment_id = $copy->id;
                $stopCopy->save();
            }

            return $copy;
        });
    }
}
