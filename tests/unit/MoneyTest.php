<?php

declare(strict_types=1);

namespace tests\unit;

use app\services\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    #[DataProvider('percentCases')]
    public function testApplyPercentRoundsHalfUp(int $amount, int $percent, int $expected): void
    {
        $this->assertSame($expected, Money::applyPercent($amount, $percent));
    }

    /**
     * @return list<array{0: int, 1: int, 2: int}>
     */
    public static function percentCases(): array
    {
        return [
            [0, 10, 0],
            [10, 0, 10],
            [10, 100, 0],
            [10, 15, 9],
            [10, 5, 10],
            [1, 50, 1],
            [3, 50, 2],
            [15, 50, 8],
            [30, 15, 26],
            [333, 10, 300],
            [6980, 10, 6282],
            [6282, 5, 5968],
            [5968, 10, 5371],
        ];
    }

    public function testRejectsPercentOutOfRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::applyPercent(100, 101);
    }

    public function testRejectsNegativePercent(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::applyPercent(100, -1);
    }

    public function testRejectsNegativeAmount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::applyPercent(-1, 10);
    }
}
