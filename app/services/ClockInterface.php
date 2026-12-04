<?php

declare(strict_types=1);

namespace app\services;

use DateTimeImmutable;

interface ClockInterface
{
    public function now(): DateTimeImmutable;
}
