<?php

declare(strict_types=1);

namespace app\services;

use DateTimeImmutable;

final class FrozenClock implements ClockInterface
{
    public function __construct(private readonly DateTimeImmutable $moment)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->moment;
    }
}
