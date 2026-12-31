<?php

namespace App\Domain\Hr\Payroll\Stages;

use App\Domain\Hr\DTOs\PayrollContext;
use App\Enums\HrEffect;
use Closure;

class DestinationAllowancesStage
{
    public function handle(PayrollContext $context, Closure $next): PayrollContext
    {
        $context->deliveredShipmentsCount = $context->shipments->count();

        $totalAllowance = 0.0;
        foreach ($context->shipments as $shipment) {
            $totalAllowance += (float) ($shipment->toArea?->driver_allowance ?? 0);
        }

        $context->allowancesTotal = round($totalAllowance, 2);

        if ($context->allowancesTotal > 0) {
            $context->addLineItem(
                code: 'destination_allowances',
                label: "Destination Allowances ({$context->deliveredShipmentsCount} delivered shipments)",
                effect: HrEffect::POSITIVE,
                amount: $context->allowancesTotal,
            );
        }

        return $next($context);
    }
}
