<?php

declare(strict_types=1);

namespace tests\unit;

use app\services\FrozenClock;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class FrozenClockTest extends TestCase
{
    public function testNowReturnsTheFrozenMoment(): void
    {
        $moment = new DateTimeImmutable('2026-06-15 12:00:00', new DateTimeZone('UTC'));
        $clock = new FrozenClock($moment);

        $this->assertSame($moment, $clock->now());
        $this->assertSame($moment, $clock->now());
    }
}
