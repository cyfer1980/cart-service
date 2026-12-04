<?php

declare(strict_types=1);

namespace app\dto;

final readonly class CartInput
{
    /**
     * @param list<CartLineInput> $items
     */
    public function __construct(
        public bool $registered,
        public array $items,
        public ?string $promoCode,
        public string $delivery,
    ) {
    }
}
