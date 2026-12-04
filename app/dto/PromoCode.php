<?php

declare(strict_types=1);

namespace app\dto;

use DateTimeImmutable;
use app\services\MoscowTime;

final readonly class PromoCode
{
    public function __construct(
        public string $code,
        public int $percent,
        public string $startsAt,
        public string $endsAt,
        public ?int $minAmount,
        public bool $isActive,
    ) {
    }

    public static function normalize(string $code): string
    {
        return mb_strtolower(trim($code), 'UTF-8');
    }

    public function isWithin(DateTimeImmutable $moment): bool
    {
        return MoscowTime::contains($this->startsAt, $this->endsAt, $moment);
    }
}
