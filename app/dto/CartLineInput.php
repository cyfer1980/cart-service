<?php

declare(strict_types=1);

namespace app\dto;

final readonly class CartLineInput
{
    public function __construct(
        public int $productId,
        public int $quantity,
    ) {
    }
}
