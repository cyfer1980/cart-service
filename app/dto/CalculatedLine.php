<?php

declare(strict_types=1);

namespace app\dto;

final readonly class CalculatedLine
{
    /**
     * @param list<AppliedDiscount> $discounts
     */
    public function __construct(
        public int $productId,
        public string $name,
        public int $quantity,
        public int $unitPrice,
        public int $originalTotal,
        public array $discounts,
        public int $finalTotal,
        public int $legalEntityId,
        public bool $categoryPromotionApplied,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'unit_price' => $this->unitPrice,
            'original_total' => $this->originalTotal,
            'discounts' => array_map(
                static fn (AppliedDiscount $discount): array => $discount->toArray(),
                $this->discounts,
            ),
            'final_total' => $this->finalTotal,
        ];
    }
}
