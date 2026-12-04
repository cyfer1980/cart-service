<?php

declare(strict_types=1);

namespace app\dto;

final readonly class DeliveryMethod
{
    public function __construct(
        public string $code,
        public int $price,
        public ?int $freeFrom,
    ) {
    }
}
