<?php

namespace App\Domain\Hr\DTOs;

use App\Enums\HrEffect;

readonly class PayrollLineItemDTO
{
    public function __construct(
        public string $code,
        public string $label,
        public HrEffect $effect,
        public float $amount,
        public array $meta = [],
    ) {}
}
