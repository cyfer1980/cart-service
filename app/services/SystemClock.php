<?php

declare(strict_types=1);

namespace app\services;

use DateTimeImmutable;

final class SystemClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', MoscowTime::zone());
    }
}
