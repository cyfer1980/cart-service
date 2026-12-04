<?php

declare(strict_types=1);

namespace app\services;

use DateTimeImmutable;
use DateTimeZone;

final class MoscowTime
{
    public const ZONE = 'Europe/Moscow';

    public static function zone(): DateTimeZone
    {
        return new DateTimeZone(self::ZONE);
    }

    public static function day(DateTimeImmutable $moment): string
    {
        return $moment->setTimezone(self::zone())->format('Y-m-d');
    }

    public static function contains(string $startsAt, string $endsAt, DateTimeImmutable $moment): bool
    {
        $day = self::day($moment);

        return $day >= $startsAt && $day <= $endsAt;
    }
}
