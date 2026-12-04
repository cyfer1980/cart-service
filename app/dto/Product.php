<?php

declare(strict_types=1);

namespace app\dto;

final readonly class Product
{
    /**
     * @param list<int> $categoryIds
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $price,
        public array $categoryIds,
        public int $legalEntityId,
        public bool $isActive,
    ) {
    }
}
