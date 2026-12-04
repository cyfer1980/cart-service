<?php

declare(strict_types=1);

namespace app\dto;

use DateTimeImmutable;
use app\services\MoscowTime;

final readonly class CategoryPromotion
{
    public function __construct(
        public int $id,
        public int $categoryId,
        public int $percent,
        public string $startsAt,
        public string $endsAt,
        public bool $isActive,
    ) {
    }

    public function isWithin(DateTimeImmutable $moment): bool
    {
        return MoscowTime::contains($this->startsAt, $this->endsAt, $moment);
    }
}
