<?php

declare(strict_types=1);

namespace app\dto;

final readonly class DeliveryQuote
{
    public function __construct(
        public string $type,
        public int $originalPrice,
        public int $finalPrice,
        public bool $freeDelivery,
    ) {
    }

    /**
     * @return array<string, bool|int|string>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'original_price' => $this->originalPrice,
            'final_price' => $this->finalPrice,
            'free_delivery' => $this->freeDelivery,
        ];
    }
}
