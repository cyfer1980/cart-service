<?php

declare(strict_types=1);

namespace app\dto;

final readonly class Category
{
    public function __construct(
        public int $id,
        public string $name,
        public ?int $parentId,
        public bool $isActive,
    ) {
    }
}
