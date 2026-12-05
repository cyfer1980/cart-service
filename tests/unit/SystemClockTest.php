<?php

declare(strict_types=1);

namespace tests\unit;

use app\services\MoscowTime;
use app\services\SystemClock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class SystemClockTest extends TestCase
{
    public function testNowIsCurrentMoscowTime(): void
    {
        $before = new DateTimeImmutable('now', MoscowTime::zone());
        $now = (new SystemClock())->now();
        $after = new DateTimeImmutable('now', MoscowTime::zone());

        $this->assertSame('Europe/Moscow', $now->getTimezone()->getName());
        $this->assertGreaterThanOrEqual($before->getTimestamp() - 1, $now->getTimestamp());
        $this->assertLessThanOrEqual($after->getTimestamp() + 1, $now->getTimestamp());
    }
}
