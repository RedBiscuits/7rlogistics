<?php

namespace App\Domain\Hr\Payroll\Stages;

use App\Domain\Hr\DTOs\PayrollContext;
use App\Enums\HrEffect;
use Closure;
use Illuminate\Support\Carbon;

class MultiShipmentTripBonusStage
{
    public function handle(PayrollContext $context, Closure $next): PayrollContext
    {
        if ($context->shipments->isEmpty()) {
            return $next($context);
        }

        $shifts = $context->attendances
            ->filter(fn ($a) => $a->check_in_at !== null)
            ->sortBy('check_in_at')
            ->values();

        $shiftBuckets = [];
        $ungrouped = [];

        foreach ($context->shipments as $shipment) {
            $ts = $shipment->pickup_date
                ? Carbon::parse($shipment->pickup_date)
                : ($shipment->created_at ? Carbon::parse($shipment->created_at) : null);

            if (! $ts) {
                continue;
            }

            // 1. Try matching an active shift window (handles overnight 9 PM -> 2 PM shifts seamlessly)
            $matchedShiftId = null;
            foreach ($shifts as $shift) {
                $in = $shift->check_in_at;
                $out = $shift->check_out_at ?? $in->copy()->addHours(24);
                if ($ts->between($in, $out)) {
                    $matchedShiftId = $shift->id ?? spl_object_id($shift);
                    break;
                }
            }

            if ($matchedShiftId !== null) {
                $shiftBuckets[$matchedShiftId][] = $shipment;
            } else {
                $ungrouped[] = ['ts' => $ts, 'shipment' => $shipment];
            }
        }

        // 2. Group remaining shipments by rolling 24-hour window from first shipment pickup
        usort($ungrouped, fn ($a, $b) => $a['ts']->getTimestamp() <=> $b['ts']->getTimestamp());
        $rollingBuckets = [];
        $windowStart = null;
        $currentIdx = -1;

        foreach ($ungrouped as $entry) {
            if ($windowStart === null || $entry['ts']->diffInHours($windowStart, true) >= 24) {
                $windowStart = $entry['ts'];
                $currentIdx++;
                $rollingBuckets[$currentIdx] = [];
            }
            $rollingBuckets[$currentIdx][] = $entry['shipment'];
        }

        $allGroups = array_merge(array_values($shiftBuckets), $rollingBuckets);

        $totalBonus = 0.0;
        $extraTrips = 0;

        foreach ($allGroups as $group) {
            $count = count($group);
            if ($count <= 1) {
                continue;
            }
            // 1st = main (0), 2nd = +100, 3rd+ = +50 each
            $totalBonus += $context->secondShipmentBonus;
            $extraTrips += ($count - 1);
            if ($count > 2) {
                $totalBonus += ($count - 2) * $context->additionalShipmentBonus;
            }
        }

        $context->tripBonusesTotal = round($totalBonus, 2);

        if ($context->tripBonusesTotal > 0) {
            $context->addLineItem(
                code: 'trip_bonuses',
                label: "Multi-Shipment Trip Bonuses ({$extraTrips} extra trips)",
                effect: HrEffect::POSITIVE,
                amount: $context->tripBonusesTotal,
                meta: ['extra_trips' => $extraTrips],
            );
        }

        return $next($context);
    }
}
