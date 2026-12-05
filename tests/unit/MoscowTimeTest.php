<?php

declare(strict_types=1);

namespace tests\unit;

use app\services\MoscowTime;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class MoscowTimeTest extends TestCase
{
    public function testDayFollowsMoscowCalendar(): void
    {
        $stillPrevious = new DateTimeImmutable('2026-06-14 20:59:59', new DateTimeZone('UTC'));
        $alreadyNext = new DateTimeImmutable('2026-06-14 21:00:00', new DateTimeZone('UTC'));
        $moscowEvening = new DateTimeImmutable('2026-06-15 23:30:00', MoscowTime::zone());

        $this->assertSame('Europe/Moscow', MoscowTime::zone()->getName());
        $this->assertSame('2026-06-14', MoscowTime::day($stillPrevious));
        $this->assertSame('2026-06-15', MoscowTime::day($alreadyNext));
        $this->assertSame('2026-06-15', MoscowTime::day($moscowEvening));
    }

    public function testPeriodContainsInclusiveMoscowDays(): void
    {
        $start = new DateTimeImmutable('2026-06-15 00:00:00', MoscowTime::zone());
        $end = new DateTimeImmutable('2026-06-15 23:59:59', MoscowTime::zone());
        $before = new DateTimeImmutable('2026-06-14 23:59:59', MoscowTime::zone());
        $after = new DateTimeImmutable('2026-06-16 00:00:00', MoscowTime::zone());
        $utcThatIsAlreadyMoscowNextDay = new DateTimeImmutable('2026-06-15 21:00:00', new DateTimeZone('UTC'));

        $this->assertTrue(MoscowTime::contains('2026-06-15', '2026-06-15', $start));
        $this->assertTrue(MoscowTime::contains('2026-06-15', '2026-06-15', $end));
        $this->assertFalse(MoscowTime::contains('2026-06-15', '2026-06-15', $before));
        $this->assertFalse(MoscowTime::contains('2026-06-15', '2026-06-15', $after));
        $this->assertFalse(MoscowTime::contains('2026-06-15', '2026-06-15', $utcThatIsAlreadyMoscowNextDay));
    }
}
