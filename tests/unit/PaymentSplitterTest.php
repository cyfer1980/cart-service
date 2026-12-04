<?php

declare(strict_types=1);

namespace tests\unit;

use app\services\PaymentSplitter;
use PHPUnit\Framework\TestCase;

final class PaymentSplitterTest extends TestCase
{
    private PaymentSplitter $splitter;

    protected function setUp(): void
    {
        $this->splitter = new PaymentSplitter();
    }

    public function testExactSplitDoesNotMoveRubles(): void
    {
        $this->assertSame([1 => 1800, 2 => 800], $this->splitter->split(2600, [1 => 1800, 2 => 800]));
    }

    public function testEqualHalves(): void
    {
        $this->assertSame([1 => 5, 2 => 5], $this->splitter->split(10, [1 => 1, 2 => 1]));
    }

    public function testTieGivesRemainderToSmallerIdRegardlessOfInsertionOrder(): void
    {
        $this->assertSame([1 => 1, 2 => 0], $this->splitter->split(1, [2 => 1, 1 => 1]));
    }

    public function testLargestRemainderPrefersBiggerFraction(): void
    {
        $this->assertSame([1 => 33, 2 => 67], $this->splitter->split(100, [1 => 1, 2 => 2]));
    }

    public function testIndependentRoundingWouldLoseARuble(): void
    {
        $shares = $this->splitter->split(10, [1 => 1, 2 => 1, 3 => 1]);

        $this->assertSame([1 => 4, 2 => 3, 3 => 3], $shares);
        $this->assertSame(10, array_sum($shares));
    }

    public function testSumIsPreservedForAwkwardWeights(): void
    {
        $cases = [
            [5, [1 => 2, 2 => 3, 3 => 5]],
            [1, [1 => 99, 2 => 1]],
            [999, [1 => 3, 2 => 3]],
            [8, [2 => 1, 1 => 1]],
            [0, [1 => 4, 2 => 7]],
        ];

        foreach ($cases as [$amount, $weights]) {
            $shares = $this->splitter->split($amount, $weights);
            $this->assertSame($amount, array_sum($shares));
            foreach ($shares as $share) {
                $this->assertGreaterThanOrEqual(0, $share);
            }
        }
    }

    public function testZeroWeightsAreIgnored(): void
    {
        $this->assertSame([2 => 10], $this->splitter->split(10, [1 => 0, 2 => 5]));
    }
}
